<?php

namespace App\Http\Controllers;

use App\Models\PvClienteCatalogo;
use App\Models\ProgEmbarque;
use App\Models\ProgEmbarqueCantidad;
use App\Models\ProgEmbarqueColumna;
use App\Models\ProgEmbarqueFila;
use App\Models\ProgProducto;
use App\Models\ProgProductoTipo;
use App\Services\AutinApiClient;
use App\Traits\MenuTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ProgramacionEmbarquesController extends Controller
{
    use MenuTrait;

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $programas = ProgEmbarque::query()
            ->orderByDesc('anio')
            ->orderByDesc('mes')
            ->orderByDesc('id')
            ->get();

        $programaId = (int) $request->input('programa_id', 0);
        $programa = $programaId > 0
            ? $programas->firstWhere('id', $programaId)
            : $programas->first();

        $columnas = collect();
        $grupos = [];
        $filas = collect();
        $cantidadesMap = [];
        $totalesPorColumna = [];

        if ($programa) {
            $columnas = $programa->columnas()->with(['producto', 'tipo'])->get();

            // Agrupar columnas consecutivas por producto para encabezado doble
            foreach ($columnas as $col) {
                $pid = (int) $col->producto_id;
                $pNombre = $col->producto->nombre ?? 'Producto';
                $lastIdx = count($grupos) - 1;
                if ($lastIdx >= 0 && $grupos[$lastIdx]['producto_id'] === $pid) {
                    $grupos[$lastIdx]['columnas'][] = $col;
                } else {
                    $grupos[] = [
                        'producto_id' => $pid,
                        'nombre' => $pNombre,
                        'columnas' => [$col],
                    ];
                }
                $totalesPorColumna[$col->id] = 0.0;
            }

            $filas = $programa->filas()->with('cantidades')->get();
            foreach ($filas as $fila) {
                foreach ($fila->cantidades as $cant) {
                    $cantidadesMap[$fila->id][$cant->columna_id] = $cant->cantidad;
                    if (isset($totalesPorColumna[$cant->columna_id]) && $cant->cantidad !== null) {
                        $totalesPorColumna[$cant->columna_id] += (float) $cant->cantidad;
                    }
                }
            }
        }

        $empresas = Schema::hasTable('tbl_pv_cliente_catalogo')
            ? DB::table('tbl_pv_cliente_catalogo')
                ->select('empresa')
                ->distinct()
                ->orderBy('empresa')
                ->pluck('empresa')
            : collect(['austin', 'imsa', 'pitic', 'sydney']);

        $productos = ProgProducto::query()
            ->where('activo', true)
            ->orderBy('orden')
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'sap_item_code', 'sap_item_name']);

        return view('programacion_embarques.index', [
            'varpantallas' => $this->Traermenuenc(),
            'varsubmenus' => $this->Traermenudet(),
            'programas' => $programas,
            'programa' => $programa,
            'columnas' => $columnas,
            'grupos' => $grupos,
            'filas' => $filas,
            'cantidadesMap' => $cantidadesMap,
            'totalesPorColumna' => $totalesPorColumna,
            'empresas' => $empresas,
            'productos' => $productos,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:160',
            'mes' => 'nullable|integer|min:1|max:12',
            'anio' => 'nullable|integer|min:2020|max:2100',
            'columnas' => 'nullable|array',
            'columnas.*.producto_id' => 'required|integer|exists:tbl_prog_productos,id',
            'columnas.*.producto_tipo_id' => 'nullable|integer|exists:tbl_prog_producto_tipos,id',
            'filas' => 'nullable|array',
            'filas.*.empresa' => 'nullable|string|max:40',
            'filas.*.cliente_codigo' => 'nullable|string|max:40',
            'filas.*.cliente_nombre' => 'required|string|max:180',
            'filas.*.referencia' => 'nullable|string|max:160',
            'filas.*.fecha_embarque' => 'nullable|date',
            'filas.*.paga_flete_custodia' => 'nullable|string|max:100',
            'filas.*.comentarios' => 'nullable|string|max:1000',
            'filas.*.cantidades' => 'nullable|array',
        ], [
            'nombre.required' => 'Escribe un nombre para la tabla de programación.',
        ]);

        $programa = DB::transaction(function () use ($data) {
            $prog = ProgEmbarque::query()->create([
                'nombre' => trim($data['nombre']),
                'mes' => $data['mes'] ?? now()->month,
                'anio' => $data['anio'] ?? now()->year,
                'tipo_hoja' => 'EXPLOSIVO',
                'usuario_id' => auth()->id(),
            ]);

            $orden = 1;
            $vistos = [];
            $colIdsByIdx = [];
            foreach ($data['columnas'] ?? [] as $idx => $col) {
                $pid = (int) $col['producto_id'];
                $tid = ! empty($col['producto_tipo_id']) ? (int) $col['producto_tipo_id'] : null;
                $key = $pid.':'.($tid ?? 0);
                if (isset($vistos[$key])) {
                    $colIdsByIdx[$idx] = $vistos[$key];
                    continue;
                }
                $createdCol = ProgEmbarqueColumna::query()->create([
                    'programa_id' => $prog->id,
                    'producto_id' => $pid,
                    'producto_tipo_id' => $tid,
                    'orden' => $orden++,
                ]);
                $vistos[$key] = $createdCol->id;
                $colIdsByIdx[$idx] = $createdCol->id;
            }

            $ordenFila = 1;
            foreach ($data['filas'] ?? [] as $f) {
                $fila = ProgEmbarqueFila::query()->create([
                    'programa_id' => $prog->id,
                    'empresa' => ! empty($f['empresa']) ? trim((string) $f['empresa']) : null,
                    'cliente_codigo' => ! empty($f['cliente_codigo']) ? trim((string) $f['cliente_codigo']) : null,
                    'cliente_nombre' => trim((string) $f['cliente_nombre']),
                    'referencia' => ! empty($f['referencia']) ? trim((string) $f['referencia']) : null,
                    'fecha_embarque' => ! empty($f['fecha_embarque']) ? $f['fecha_embarque'] : null,
                    'paga_flete_custodia' => ! empty($f['paga_flete_custodia']) ? trim((string) $f['paga_flete_custodia']) : null,
                    'comentarios' => ! empty($f['comentarios']) ? trim((string) $f['comentarios']) : null,
                    'orden' => $ordenFila++,
                ]);

                foreach ($f['cantidades'] ?? [] as $colIdx => $cant) {
                    if ($cant === null || $cant === '' || ! is_numeric($cant)) {
                        continue;
                    }
                    if (! isset($colIdsByIdx[$colIdx])) {
                        continue;
                    }
                    ProgEmbarqueCantidad::query()->create([
                        'fila_id' => $fila->id,
                        'columna_id' => $colIdsByIdx[$colIdx],
                        'cantidad' => (float) $cant,
                    ]);
                }
            }

            return $prog;
        });

        return redirect()
            ->route('programacion-embarques.index', ['programa_id' => $programa->id])
            ->with('success', 'Tabla creada y guardada en base de datos.');
    }

    public function clientesPorEmpresa(Request $request): JsonResponse
    {
        $empresa = strtolower(trim((string) $request->input('empresa', '')));
        if ($empresa === '' || ! Schema::hasTable('tbl_pv_cliente_catalogo')) {
            return response()->json([]);
        }

        $clientes = DB::table('tbl_pv_cliente_catalogo')
            ->where('empresa', $empresa)
            ->orderBy('nombre')
            ->get(['codigo', 'nombre'])
            ->map(fn ($c) => [
                'codigo' => (string) $c->codigo,
                'nombre' => trim((string) ($c->nombre ?: $c->codigo)),
            ])
            ->values();

        return response()->json($clientes);
    }

    /**
     * Alta manual de cliente cuando no está ni en local ni en SAP.
     * Si ya existe un cliente con ese nombre en la empresa, lo regresa en vez de duplicarlo.
     */
    public function crearClienteManual(Request $request): JsonResponse
    {
        $data = $request->validate([
            'empresa' => 'required|string|max:40',
            'nombre' => 'required|string|min:2|max:180',
        ], [
            'nombre.min' => 'Escribe al menos 2 caracteres.',
        ]);

        $empresa = strtolower(trim($data['empresa']));
        $nombre = mb_strtoupper(trim(preg_replace('/\s+/u', ' ', $data['nombre'])));

        if (! Schema::hasTable('tbl_pv_cliente_catalogo')) {
            return response()->json(['ok' => false, 'message' => 'Falta el catálogo de clientes.'], 422);
        }

        $existente = PvClienteCatalogo::query()
            ->where('empresa', $empresa)
            ->whereRaw('UPPER(nombre) = ?', [$nombre])
            ->first();

        if ($existente) {
            return response()->json([
                'ok' => true,
                'existia' => true,
                'cliente' => ['codigo' => $existente->codigo, 'nombre' => $existente->nombre],
            ]);
        }

        do {
            $codigo = 'MAN-'.strtoupper(Str::random(6));
        } while (PvClienteCatalogo::query()->where('empresa', $empresa)->where('codigo', $codigo)->exists());

        $cli = PvClienteCatalogo::query()->create([
            'empresa' => $empresa,
            'codigo' => $codigo,
            'nombre' => $nombre,
            'anio' => (int) now()->year,
            'origen' => 'manual',
            'synced_at' => now(),
        ]);

        return response()->json([
            'ok' => true,
            'existia' => false,
            'cliente' => ['codigo' => $cli->codigo, 'nombre' => $cli->nombre],
        ]);
    }

    /**
     * Busca clientes en SAP (CardCode / CardName) cuando no están en el catálogo local.
     * Solo se llama desde el buscador si no hubo coincidencias locales. Guarda lo encontrado.
     */
    public function buscarClientesSap(Request $request): JsonResponse
    {
        $empresa = strtolower(trim((string) $request->input('empresa', '')));
        $q = trim((string) $request->input('q', ''));

        if ($empresa === '' || mb_strlen($q) < 2) {
            return response()->json(['ok' => true, 'clientes' => [], 'mensaje' => null]);
        }

        $year = (int) now()->year;
        $cacheKey = 'pe.cli.sap.'.$empresa.'.'.md5(mb_strtoupper($q));
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return response()->json($cached);
        }

        $api = app(AutinApiClient::class);
        $empresasFiltro = [strtoupper($empresa)];
        if ($empresa === 'imsa') {
            $empresasFiltro[] = 'BACHIMBA';
        }
        $pareceCodigo = (bool) preg_match('/^[A-Za-z0-9._\-]{2,40}$/', $q);

        $map = [];
        $ok = false;
        $mensaje = null;

        // Año actual primero; si SAP no devuelve nada, prueba el anterior (solo si hace falta).
        foreach ([$year, $year - 1] as $y) {
            foreach ($empresasFiltro as $ef) {
                $intentos = [];
                if ($pareceCodigo) {
                    $intentos[] = ['CardCode' => $q];
                }
                $intentos[] = ['CardName' => $q];

                foreach ($intentos as $extra) {
                    $res = $api->ventas(array_merge([
                        'year' => $y,
                        'Empresa' => $ef,
                        'per_page' => 80,
                        'page' => 1,
                    ], $extra));

                    if (empty($res['ok'])) {
                        if (! $ok) {
                            $mensaje = $res['message'] ?? 'Sin conexión a SAP';
                        }
                        continue;
                    }
                    $ok = true;
                    $body = is_array($res['body'] ?? null) ? $res['body'] : [];
                    $rows = is_array($body['data'] ?? null) ? $body['data'] : [];
                    foreach ($rows as $row) {
                        if (! is_array($row)) {
                            continue;
                        }
                        $card = trim((string) ($row['CardCode'] ?? $row['Cardcode'] ?? ''));
                        if ($card === '') {
                            continue;
                        }
                        $name = trim((string) ($row['CardName'] ?? $row['Cardname'] ?? ''));
                        $key = strtoupper($card);
                        if (! isset($map[$key]) || ($map[$key]['nombre'] === $map[$key]['codigo'] && $name !== '')) {
                            $map[$key] = [
                                'codigo' => $card,
                                'nombre' => $name !== '' ? $name : $card,
                                'empresa' => $empresa,
                                'origen' => 'sap',
                            ];
                        }
                    }
                }
            }

            if ($map !== []) {
                break;
            }
        }

        $clientes = array_values($map);

        if ($clientes !== [] && Schema::hasTable('tbl_pv_cliente_catalogo')) {
            $now = now();
            foreach ($clientes as $c) {
                PvClienteCatalogo::query()->updateOrCreate(
                    ['empresa' => $empresa, 'codigo' => $c['codigo']],
                    [
                        'nombre' => $c['nombre'],
                        'anio' => $year,
                        'origen' => 'sap_busca',
                        'synced_at' => $now,
                    ]
                );
            }
        }

        $payload = [
            'ok' => $ok,
            'clientes' => array_map(fn ($c) => ['codigo' => $c['codigo'], 'nombre' => $c['nombre']], $clientes),
            'mensaje' => $ok
                ? ($clientes ? null : 'SAP tampoco encontró “'.$q.'”')
                : $mensaje,
        ];

        if ($ok) {
            Cache::put($cacheKey, $payload, 600);
        }

        return response()->json($payload);
    }

    public function tiposPorProducto(Request $request): JsonResponse
    {
        $productoId = (int) $request->input('producto_id', 0);
        if ($productoId <= 0) {
            return response()->json([]);
        }

        $tipos = ProgProductoTipo::query()
            ->where('producto_id', $productoId)
            ->where('activo', true)
            ->orderBy('orden')
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'sap_item_code', 'sap_item_name']);

        return response()->json($tipos);
    }

    public function agregarColumna(Request $request, int $id): JsonResponse
    {
        $programa = ProgEmbarque::query()->findOrFail($id);

        $data = $request->validate([
            'producto_id' => 'required|integer|exists:tbl_prog_productos,id',
            'producto_tipo_id' => 'nullable|integer|exists:tbl_prog_producto_tipos,id',
            'agregar_todos_tipos' => 'nullable|boolean',
        ]);

        $pid = (int) $data['producto_id'];
        $maxOrden = (int) $programa->columnas()->max('orden');
        $agregadas = 0;

        if (! empty($data['agregar_todos_tipos'])) {
            $tipos = ProgProductoTipo::query()
                ->where('producto_id', $pid)
                ->where('activo', true)
                ->orderBy('orden')
                ->pluck('id');

            if ($tipos->isEmpty()) {
                $ya = $programa->columnas()->where('producto_id', $pid)->whereNull('producto_tipo_id')->exists();
                if (! $ya) {
                    ProgEmbarqueColumna::query()->create([
                        'programa_id' => $programa->id,
                        'producto_id' => $pid,
                        'producto_tipo_id' => null,
                        'orden' => ++$maxOrden,
                    ]);
                    $agregadas++;
                }
            } else {
                foreach ($tipos as $tid) {
                    $ya = $programa->columnas()->where('producto_id', $pid)->where('producto_tipo_id', $tid)->exists();
                    if (! $ya) {
                        ProgEmbarqueColumna::query()->create([
                            'programa_id' => $programa->id,
                            'producto_id' => $pid,
                            'producto_tipo_id' => (int) $tid,
                            'orden' => ++$maxOrden,
                        ]);
                        $agregadas++;
                    }
                }
            }
        } else {
            $tid = ! empty($data['producto_tipo_id']) ? (int) $data['producto_tipo_id'] : null;
            $ya = $programa->columnas()
                ->where('producto_id', $pid)
                ->when($tid === null, fn ($q) => $q->whereNull('producto_tipo_id'), fn ($q) => $q->where('producto_tipo_id', $tid))
                ->exists();

            if ($ya) {
                return response()->json(['ok' => false, 'message' => 'Esa columna ya existe en la tabla.'], 422);
            }

            ProgEmbarqueColumna::query()->create([
                'programa_id' => $programa->id,
                'producto_id' => $pid,
                'producto_tipo_id' => $tid,
                'orden' => ++$maxOrden,
            ]);
            $agregadas = 1;
        }

        return response()->json([
            'ok' => true,
            'agregadas' => $agregadas,
            'estado' => $this->estadoTablaJson($programa),
        ]);
    }

    public function eliminarColumna(int $id, int $columnaId): JsonResponse
    {
        $programa = ProgEmbarque::query()->findOrFail($id);
        $col = ProgEmbarqueColumna::query()
            ->where('programa_id', $id)
            ->where('id', $columnaId)
            ->firstOrFail();
        $col->delete();

        return response()->json([
            'ok' => true,
            'estado' => $this->estadoTablaJson($programa),
        ]);
    }

    public function agregarFila(Request $request, int $id)
    {
        $programa = ProgEmbarque::query()->findOrFail($id);

        $data = $request->validate([
            'empresa' => 'nullable|string|max:40',
            'cliente_codigo' => 'nullable|string|max:40',
            'cliente_nombre' => 'required|string|max:180',
            'referencia' => 'nullable|string|max:160',
            'fecha_embarque' => 'nullable|date',
            'paga_flete_custodia' => 'nullable|string|max:100',
            'comentarios' => 'nullable|string|max:1000',
        ], [
            'cliente_nombre.required' => 'Selecciona un cliente.',
        ]);

        $maxOrden = (int) $programa->filas()->max('orden');

        ProgEmbarqueFila::query()->create([
            'programa_id' => $programa->id,
            'empresa' => $data['empresa'] ?: null,
            'cliente_codigo' => $data['cliente_codigo'] ?: null,
            'cliente_nombre' => trim($data['cliente_nombre']),
            'referencia' => $data['referencia'] ? trim($data['referencia']) : null,
            'fecha_embarque' => $data['fecha_embarque'] ?: null,
            'paga_flete_custodia' => $data['paga_flete_custodia'] ? trim($data['paga_flete_custodia']) : null,
            'comentarios' => $data['comentarios'] ? trim($data['comentarios']) : null,
            'orden' => $maxOrden + 1,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'estado' => $this->estadoTablaJson($programa),
            ]);
        }

        return redirect()
            ->route('programacion-embarques.index', ['programa_id' => $programa->id])
            ->with('success', 'Embarque agregado.');
    }

    public function eliminarFila(int $id, int $filaId): JsonResponse
    {
        $programa = ProgEmbarque::query()->findOrFail($id);
        $fila = ProgEmbarqueFila::query()
            ->where('programa_id', $id)
            ->where('id', $filaId)
            ->firstOrFail();
        $fila->delete();

        return response()->json([
            'ok' => true,
            'estado' => $this->estadoTablaJson($programa),
        ]);
    }

    public function guardarCantidad(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'fila_id' => 'required|integer',
            'columna_id' => 'required|integer',
            'cantidad' => 'nullable|numeric',
        ]);

        $fila = ProgEmbarqueFila::query()
            ->where('programa_id', $id)
            ->where('id', $data['fila_id'])
            ->firstOrFail();

        $col = ProgEmbarqueColumna::query()
            ->where('programa_id', $id)
            ->where('id', $data['columna_id'])
            ->firstOrFail();

        if ($data['cantidad'] === null || $data['cantidad'] === '') {
            ProgEmbarqueCantidad::query()
                ->where('fila_id', $fila->id)
                ->where('columna_id', $col->id)
                ->delete();
        } else {
            ProgEmbarqueCantidad::query()->updateOrCreate(
                ['fila_id' => $fila->id, 'columna_id' => $col->id],
                ['cantidad' => (float) $data['cantidad']]
            );
        }

        $totalCol = (float) ProgEmbarqueCantidad::query()
            ->where('columna_id', $col->id)
            ->sum('cantidad');

        return response()->json([
            'ok' => true,
            'columna_id' => $col->id,
            'total_columna' => $totalCol,
        ]);
    }

    public function crearProducto(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:120',
            'sap_item_code' => 'nullable|string|max:80',
            'sap_item_name' => 'nullable|string|max:220',
        ]);
        $nombre = mb_strtoupper(trim($data['nombre']));
        $prod = ProgProducto::query()->firstOrCreate(
            ['nombre' => $nombre],
            [
                'sap_item_code' => ! empty($data['sap_item_code']) ? trim($data['sap_item_code']) : null,
                'sap_item_name' => ! empty($data['sap_item_name']) ? trim($data['sap_item_name']) : null,
                'orden' => ((int) ProgProducto::query()->max('orden')) + 1,
                'activo' => true,
            ]
        );

        return response()->json(['ok' => true, 'producto' => $prod]);
    }

    public function crearTipo(Request $request): JsonResponse
    {
        $data = $request->validate([
            'producto_id' => 'required|integer|exists:tbl_prog_productos,id',
            'nombre' => 'required|string|max:120',
            'sap_item_code' => 'nullable|string|max:80',
            'sap_item_name' => 'nullable|string|max:220',
        ]);
        $nombre = trim($data['nombre']);
        $tipo = ProgProductoTipo::query()->firstOrCreate(
            ['producto_id' => (int) $data['producto_id'], 'nombre' => $nombre],
            [
                'sap_item_code' => ! empty($data['sap_item_code']) ? trim($data['sap_item_code']) : null,
                'sap_item_name' => ! empty($data['sap_item_name']) ? trim($data['sap_item_name']) : null,
                'orden' => ((int) ProgProductoTipo::query()->where('producto_id', $data['producto_id'])->max('orden')) + 1,
                'activo' => true,
            ]
        );

        return response()->json(['ok' => true, 'tipo' => $tipo]);
    }

    public function catalogoJson(): JsonResponse
    {
        $productos = ProgProducto::query()
            ->with(['tipos' => fn ($q) => $q->where('activo', true)->orderBy('orden')->orderBy('nombre')])
            ->where('activo', true)
            ->orderBy('orden')
            ->orderBy('nombre')
            ->get();

        return response()->json($productos);
    }

    public function actualizarProductoSap(Request $request, int $id): JsonResponse
    {
        $prod = ProgProducto::query()->findOrFail($id);
        $data = $request->validate([
            'sap_item_code' => 'nullable|string|max:80',
            'sap_item_name' => 'nullable|string|max:220',
        ]);
        $prod->update([
            'sap_item_code' => isset($data['sap_item_code']) && trim($data['sap_item_code']) !== '' ? trim($data['sap_item_code']) : null,
            'sap_item_name' => isset($data['sap_item_name']) && trim($data['sap_item_name']) !== '' ? trim($data['sap_item_name']) : null,
        ]);

        return response()->json(['ok' => true, 'producto' => $prod]);
    }

    public function actualizarTipoSap(Request $request, int $id): JsonResponse
    {
        $tipo = ProgProductoTipo::query()->findOrFail($id);
        $data = $request->validate([
            'sap_item_code' => 'nullable|string|max:80',
            'sap_item_name' => 'nullable|string|max:220',
        ]);
        $tipo->update([
            'sap_item_code' => isset($data['sap_item_code']) && trim($data['sap_item_code']) !== '' ? trim($data['sap_item_code']) : null,
            'sap_item_name' => isset($data['sap_item_name']) && trim($data['sap_item_name']) !== '' ? trim($data['sap_item_name']) : null,
        ]);

        return response()->json(['ok' => true, 'tipo' => $tipo]);
    }

    /**
     * Busca artículos SAP (código y nombre) en el catálogo local de SAP y, si no encuentra, en la API SAP.
     */
    public function buscarArticulosSap(Request $request): JsonResponse
    {
        $q = trim((string) $request->input('q', ''));
        $forzarSap = $request->boolean('sap');

        if (mb_strlen($q) < 2) {
            return response()->json(['items' => [], 'fuente' => 'local']);
        }

        $map = [];
        if (Schema::hasTable('tbl_pv_producto_cliente_catalogo')) {
            $term = '%'.$q.'%';
            $rows = DB::table('tbl_pv_producto_cliente_catalogo')
                ->select('codigo', 'nombre', DB::raw("MIN(CASE WHEN empresa = 'austin' THEN 0 ELSE 1 END) AS prio"))
                ->where(function ($w) use ($term) {
                    $w->where('codigo', 'like', $term)->orWhere('nombre', 'like', $term);
                })
                ->groupBy('codigo', 'nombre')
                ->orderBy('prio')
                ->orderBy('nombre')
                ->limit(40)
                ->get();

            foreach ($rows as $r) {
                $key = strtoupper(trim((string) $r->codigo));
                if ($key === '' || isset($map[$key])) {
                    continue;
                }
                $map[$key] = [
                    'codigo' => trim((string) $r->codigo),
                    'nombre' => trim((string) ($r->nombre ?: $r->codigo)),
                    'origen' => 'local',
                ];
            }
        }

        if ($forzarSap || count($map) < 5) {
            try {
                $api = app(AutinApiClient::class);
                $year = (int) now()->year;
                foreach ([$year, $year - 1] as $y) {
                    $res = $api->ventas([
                        'year' => $y,
                        'Empresa' => 'AUSTIN',
                        'Dscription' => $q,
                        'per_page' => 50,
                        'page' => 1,
                    ]);
                    if (! empty($res['ok'])) {
                        $rows = is_array($res['body']['data'] ?? null) ? $res['body']['data'] : [];
                        foreach ($rows as $row) {
                            $code = trim((string) ($row['ItemCode'] ?? $row['Itemcode'] ?? ''));
                            if ($code === '') {
                                continue;
                            }
                            $name = trim((string) ($row['Dscription'] ?? $row['ItemName'] ?? $code));
                            $key = strtoupper($code);
                            if (! isset($map[$key])) {
                                $map[$key] = ['codigo' => $code, 'nombre' => $name, 'origen' => 'sap'];
                            }
                        }
                        if ($rows !== []) {
                            break;
                        }
                    }
                }
            } catch (\Throwable $e) {
                // sin conexión SAP: devuelve los locales
            }
        }

        return response()->json([
            'items' => array_values(array_slice($map, 0, 40)),
        ]);
    }

    private function estadoTablaJson(ProgEmbarque $programa): array
    {
        $columnas = $programa->columnas()->with(['producto', 'tipo'])->get();
        $grupos = [];
        $totales = [];
        $colsArr = [];

        foreach ($columnas as $col) {
            $pid = (int) $col->producto_id;
            $pNombre = $col->producto->nombre ?? 'Producto';
            $tNombre = $col->tipo->nombre ?? 'General';
            $colsArr[] = [
                'id' => $col->id,
                'producto_id' => $pid,
                'producto' => $pNombre,
                'tipo' => $tNombre,
                'sap_item_code' => $col->tipo->sap_item_code ?? $col->producto->sap_item_code ?? null,
            ];
            $lastIdx = count($grupos) - 1;
            if ($lastIdx >= 0 && $grupos[$lastIdx]['producto_id'] === $pid) {
                $grupos[$lastIdx]['colspan']++;
            } else {
                $grupos[] = [
                    'producto_id' => $pid,
                    'nombre' => $pNombre,
                    'colspan' => 1,
                ];
            }
            $totales[$col->id] = 0.0;
        }

        $filasArr = [];
        $filas = $programa->filas()->with('cantidades')->get();
        foreach ($filas as $f) {
            $cants = [];
            foreach ($f->cantidades as $c) {
                $cants[$c->columna_id] = $c->cantidad;
                if (isset($totales[$c->columna_id]) && $c->cantidad !== null) {
                    $totales[$c->columna_id] += (float) $c->cantidad;
                }
            }
            $filasArr[] = [
                'id' => $f->id,
                'empresa' => strtoupper($f->empresa ?: '—'),
                'cliente_nombre' => $f->cliente_nombre,
                'referencia' => $f->referencia ?: '—',
                'fecha' => optional($f->fecha_embarque)->format('d/m/Y') ?: '—',
                'paga_flete_custodia' => $f->paga_flete_custodia ?: '—',
                'comentarios' => $f->comentarios ?: '—',
                'cantidades' => $cants,
            ];
        }

        return [
            'columnas' => $colsArr,
            'grupos' => $grupos,
            'filas' => $filasArr,
            'totales' => $totales,
        ];
    }
}
