<?php

namespace App\Http\Controllers;

use App\Models\ProgEmbarque;
use App\Models\ProgProdCantidad;
use App\Models\ProgProdColumna;
use App\Models\ProgProdFila;
use App\Models\ProgProdPrograma;
use App\Models\ProgProducto;
use App\Models\ProgProductoTipo;
use App\Support\ProgProdPlantilla;
use App\Traits\MenuTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProgramaProduccionController extends Controller
{
    use MenuTrait;

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $programas = ProgProdPrograma::query()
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
        $familias = [];

        if ($programa) {
            $columnas = $programa->columnas()->with(['producto', 'tipo'])->get();
            foreach ($columnas as $col) {
                $pid = (int) $col->producto_id;
                $last = count($grupos) - 1;
                if ($last >= 0 && $grupos[$last]['producto_id'] === $pid) {
                    $grupos[$last]['span']++;
                } else {
                    $grupos[] = [
                        'producto_id' => $pid,
                        'nombre' => $col->producto->nombre ?? 'Producto',
                        'sap' => $col->producto->sap_item_code ?? '',
                        'span' => 1,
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

            foreach ($columnas as $col) {
                $fam = ProgProdPlantilla::familia($col->producto->nombre ?? '', $col->tipo->nombre ?? '');
                $familias[$fam] = ($familias[$fam] ?? 0) + ($totalesPorColumna[$col->id] ?? 0);
            }
        }

        $productos = ProgProducto::query()
            ->where('activo', true)
            ->orderBy('orden')
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'sap_item_code']);

        return view('programa_produccion.index', [
            'varpantallas' => $this->Traermenuenc(),
            'varsubmenus' => $this->Traermenudet(),
            'programas' => $programas,
            'programa' => $programa,
            'columnas' => $columnas,
            'grupos' => $grupos,
            'filas' => $filas,
            'cantidadesMap' => $cantidadesMap,
            'totalesPorColumna' => $totalesPorColumna,
            'familias' => $familias,
            'productos' => $productos,
            'embarques' => ProgEmbarque::query()->orderByDesc('anio')->orderByDesc('mes')->orderByDesc('id')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:160',
            'mes' => 'nullable|integer|min:1|max:12',
            'anio' => 'nullable|integer|min:2020|max:2100',
            'embarque_id' => 'required|integer|exists:tbl_prog_embarques,id',
        ], [
            'embarque_id.required' => 'Elige el programa de embarques del que se copian clientes y productos.',
        ]);

        $origen = ProgEmbarque::query()->findOrFail((int) $data['embarque_id']);

        $programa = DB::transaction(function () use ($data, $origen) {
            $prog = ProgProdPrograma::query()->create([
                'nombre' => trim($data['nombre']),
                'mes' => $data['mes'] ?: $origen->mes,
                'anio' => $data['anio'] ?: $origen->anio,
                'usuario_id' => auth()->id(),
                'embarque_origen_id' => $origen->id,
            ]);
            $this->copiarClientesYProductos($prog, $origen);

            return $prog;
        });

        return redirect()
            ->route('programa-produccion.index', ['programa_id' => $programa->id])
            ->with('success', 'Programa creado con los clientes y productos de embarques. Las cantidades quedan vacías para que producción las llene.');
    }

    public function copiarEmbarque(Request $request, int $id)
    {
        $programa = ProgProdPrograma::query()->findOrFail($id);
        $data = $request->validate([
            'embarque_id' => 'required|integer|exists:tbl_prog_embarques,id',
        ]);
        $origen = ProgEmbarque::query()->findOrFail((int) $data['embarque_id']);

        [$columnas, $filas] = DB::transaction(function () use ($programa, $origen) {
            return $this->copiarClientesYProductos($programa, $origen);
        });

        $msg = ($columnas + $filas) > 0
            ? "Se agregaron {$filas} cliente(s) y {$columnas} producto(s) desde embarques. Lo que producción ya capturó no se borró."
            : 'Esa tabla de embarques ya estaba copiada. No se duplicaron clientes ni productos.';

        return redirect()
            ->route('programa-produccion.index', ['programa_id' => $programa->id])
            ->with('success', $msg);
    }

    /**
     * Copia columnas (productos/tipos) y filas (clientes) sin cantidades.
     *
     * @return array{0:int,1:int}
     */
    private function copiarClientesYProductos(ProgProdPrograma $destino, ProgEmbarque $origen): array
    {
        $columnasNuevas = 0;
        $filasNuevas = 0;
        $ordenCol = (int) $destino->columnas()->max('orden');

        foreach ($origen->columnas()->orderBy('orden')->orderBy('id')->get() as $col) {
            $ya = $destino->columnas()
                ->where('producto_id', $col->producto_id)
                ->when(
                    $col->producto_tipo_id,
                    fn ($q) => $q->where('producto_tipo_id', $col->producto_tipo_id),
                    fn ($q) => $q->whereNull('producto_tipo_id')
                )
                ->exists();
            if ($ya) {
                continue;
            }
            $destino->columnas()->create([
                'producto_id' => $col->producto_id,
                'producto_tipo_id' => $col->producto_tipo_id,
                'orden' => ++$ordenCol,
            ]);
            $columnasNuevas++;
        }

        $ordenFila = (int) $destino->filas()->max('orden');
        foreach ($origen->filas()->orderBy('orden')->orderBy('id')->get() as $fila) {
            $ya = $destino->filas()->where('embarque_fila_id', $fila->id)->exists();
            if ($ya) {
                continue;
            }
            $destino->filas()->create([
                'embarque_fila_id' => $fila->id,
                'empresa' => $fila->empresa,
                'cliente_codigo' => $fila->cliente_codigo,
                'cliente_nombre' => $fila->cliente_nombre,
                'fecha_embarque' => $fila->fecha_embarque,
                'referencia' => $fila->referencia,
                'paga_flete_custodia' => $fila->paga_flete_custodia,
                'comentarios' => $fila->comentarios,
                'orden' => ++$ordenFila,
            ]);
            $filasNuevas++;
        }

        $destino->embarque_origen_id = $origen->id;
        $destino->save();

        return [$columnasNuevas, $filasNuevas];
    }

    public function agregarColumna(Request $request, int $id)
    {
        $programa = ProgProdPrograma::query()->findOrFail($id);
        $data = $request->validate([
            'producto_id' => 'required|integer|exists:tbl_prog_productos,id',
            'producto_tipo_id' => 'nullable|integer|exists:tbl_prog_producto_tipos,id',
        ]);

        $pid = (int) $data['producto_id'];
        $tid = ! empty($data['producto_tipo_id']) ? (int) $data['producto_tipo_id'] : null;
        if ($tid) {
            $tipoOk = ProgProductoTipo::query()->where('id', $tid)->where('producto_id', $pid)->exists();
            if (! $tipoOk) {
                return back()->with('warning', 'Ese tipo no pertenece al producto.');
            }
        }

        $ya = $programa->columnas()
            ->where('producto_id', $pid)
            ->when($tid === null, fn ($q) => $q->whereNull('producto_tipo_id'), fn ($q) => $q->where('producto_tipo_id', $tid))
            ->exists();
        if ($ya) {
            return back()->with('warning', 'Esa columna ya está en el programa.');
        }

        $programa->columnas()->create([
            'producto_id' => $pid,
            'producto_tipo_id' => $tid,
            'orden' => ((int) $programa->columnas()->max('orden')) + 1,
        ]);

        return redirect()
            ->route('programa-produccion.index', ['programa_id' => $programa->id])
            ->with('success', 'Columna agregada.');
    }

    public function eliminarColumna(int $id, int $columnaId)
    {
        ProgProdColumna::query()->where('programa_id', $id)->where('id', $columnaId)->firstOrFail()->delete();

        return redirect()
            ->route('programa-produccion.index', ['programa_id' => $id])
            ->with('success', 'Columna quitada.');
    }

    public function agregarFila(Request $request, int $id)
    {
        $programa = ProgProdPrograma::query()->findOrFail($id);
        $data = $this->validarFila($request, true);

        $programa->filas()->create([
            'empresa' => $this->texto($data['empresa'] ?? null, 40),
            'cliente_codigo' => $this->texto($data['cliente_codigo'] ?? null, 40),
            'cliente_nombre' => trim($data['cliente_nombre']),
            'fecha_embarque' => $data['fecha_embarque'] ?: null,
            'referencia' => $this->texto($data['referencia'] ?? null, 160),
            'paga_flete_custodia' => $this->texto($data['paga_flete_custodia'] ?? null, 100),
            'comentarios' => $this->texto($data['comentarios'] ?? null, 2000),
            'orden' => ((int) $programa->filas()->max('orden')) + 1,
        ]);

        return redirect()
            ->route('programa-produccion.index', ['programa_id' => $programa->id])
            ->with('success', 'Línea de producción agregada.');
    }

    public function actualizarFila(Request $request, int $id, int $filaId): JsonResponse
    {
        $fila = ProgProdFila::query()->where('programa_id', $id)->where('id', $filaId)->firstOrFail();
        $data = $this->validarFila($request, true);

        $fila->update([
            'empresa' => $this->texto($data['empresa'] ?? null, 40),
            'cliente_nombre' => trim($data['cliente_nombre']),
            'fecha_embarque' => $data['fecha_embarque'] ?: null,
            'referencia' => $this->texto($data['referencia'] ?? null, 160),
            'paga_flete_custodia' => $this->texto($data['paga_flete_custodia'] ?? null, 100),
            'comentarios' => $this->texto($data['comentarios'] ?? null, 2000),
        ]);

        return response()->json(['ok' => true]);
    }

    public function eliminarFila(int $id, int $filaId)
    {
        ProgProdFila::query()->where('programa_id', $id)->where('id', $filaId)->firstOrFail()->delete();

        return redirect()
            ->route('programa-produccion.index', ['programa_id' => $id])
            ->with('success', 'Línea eliminada.');
    }

    public function guardarCantidad(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'fila_id' => 'required|integer',
            'columna_id' => 'required|integer',
            'cantidad' => 'nullable|numeric',
        ]);

        $fila = ProgProdFila::query()->where('programa_id', $id)->where('id', $data['fila_id'])->firstOrFail();
        $col = ProgProdColumna::query()->where('programa_id', $id)->where('id', $data['columna_id'])->firstOrFail();

        if ($data['cantidad'] === null || $data['cantidad'] === '') {
            ProgProdCantidad::query()->where('fila_id', $fila->id)->where('columna_id', $col->id)->delete();
        } else {
            ProgProdCantidad::query()->updateOrCreate(
                ['fila_id' => $fila->id, 'columna_id' => $col->id],
                ['cantidad' => (float) $data['cantidad']]
            );
        }

        $totalCol = (float) ProgProdCantidad::query()->where('columna_id', $col->id)->sum('cantidad');
        $col->load(['producto', 'tipo']);
        $familia = ProgProdPlantilla::familia($col->producto->nombre ?? '', $col->tipo->nombre ?? '');

        $totalFamilia = 0.0;
        $colsFam = ProgProdColumna::query()->with(['producto', 'tipo'])->where('programa_id', $id)->get();
        foreach ($colsFam as $c) {
            if (ProgProdPlantilla::familia($c->producto->nombre ?? '', $c->tipo->nombre ?? '') !== $familia) {
                continue;
            }
            $totalFamilia += (float) ProgProdCantidad::query()->where('columna_id', $c->id)->sum('cantidad');
        }

        return response()->json([
            'ok' => true,
            'columna_id' => $col->id,
            'total_columna' => $totalCol,
            'familia' => $familia,
            'total_familia' => $totalFamilia,
        ]);
    }

    private function validarFila(Request $request, bool $clienteRequerido): array
    {
        return $request->validate([
            'empresa' => 'nullable|string|max:40',
            'cliente_codigo' => 'nullable|string|max:40',
            'cliente_nombre' => ($clienteRequerido ? 'required' : 'nullable').'|string|max:180',
            'fecha_embarque' => 'nullable|date',
            'referencia' => 'nullable|string|max:160',
            'paga_flete_custodia' => 'nullable|string|max:100',
            'comentarios' => 'nullable|string|max:2000',
        ], [
            'cliente_nombre.required' => 'Escribe el cliente.',
        ]);
    }

    private function texto($valor, int $max): ?string
    {
        $txt = trim((string) $valor);
        if ($txt === '') {
            return null;
        }

        return mb_substr($txt, 0, $max);
    }
}
