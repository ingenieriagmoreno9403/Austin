<?php

namespace App\Http\Controllers;

use App\Models\Vagon;
use App\Models\VagonImportacion;
use App\Services\VagonImportService;
use App\Support\VagonColumnas;
use App\Traits\MenuTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class VagonController extends Controller
{
    use MenuTrait;

    public function __construct(protected VagonImportService $importService)
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        if (! Schema::hasTable('tbl_vagones')) {
            return view('vagones.index', [
                'varpantallas' => $this->Traermenuenc(),
                'varsubmenus' => $this->Traermenudet(),
                'vagones' => collect(),
                'resumen' => [],
                'totales' => [],
                'filtros' => [],
                'estaciones' => collect(),
                'tipos' => collect(),
                'estatus' => collect(),
                'importaciones' => collect(),
                'tablaLista' => false,
                'columnasVista' => VagonColumnas::visibles(),
                'columnasTodas' => VagonColumnas::todas(),
            ]);
        }

        $ultimaImpId = VagonImportacion::query()->max('id');
        $alcance = trim((string) $request->input('alcance', $ultimaImpId ? 'ultima' : 'todos'));
        if (! in_array($alcance, ['ultima', 'todos'], true)) {
            $alcance = 'ultima';
        }

        $filtros = [
            'equipo' => trim((string) $request->input('equipo', '')),
            'estacion' => trim((string) $request->input('estacion', '')),
            'tipo_embarque' => trim((string) $request->input('tipo_embarque', '')),
            'estatus_viaje' => trim((string) $request->input('estatus_viaje', '')),
            'q' => trim((string) $request->input('q', '')),
            'alcance' => $alcance,
        ];

        $q = Vagon::query();
        if ($alcance === 'ultima' && $ultimaImpId) {
            $q->where('ultima_importacion_id', $ultimaImpId);
        }
        if ($filtros['equipo'] !== '') {
            $q->where('equipo', 'like', '%'.$filtros['equipo'].'%');
        }
        if ($filtros['estacion'] !== '') {
            $q->where('estacion', $filtros['estacion']);
        }
        if ($filtros['tipo_embarque'] !== '') {
            $q->where('tipo_embarque', $filtros['tipo_embarque']);
        }
        if ($filtros['estatus_viaje'] !== '') {
            $q->where('estatus_viaje', $filtros['estatus_viaje']);
        }
        if ($filtros['q'] !== '') {
            $term = '%'.$filtros['q'].'%';
            $q->where(function ($w) use ($term) {
                $w->where('equipo', 'like', $term)
                    ->orWhere('estacion', 'like', $term)
                    ->orWhere('estacion_origen', 'like', $term)
                    ->orWhere('estacion_destino', 'like', $term)
                    ->orWhere('remitente', 'like', $term)
                    ->orWhere('consignatario', 'like', $term)
                    ->orWhere('producto', 'like', $term)
                    ->orWhere('numero_guia', 'like', $term);
            });
        }

        // Totales solo de las columnas numéricas visibles marcadas como "total"
        $columnasVista = VagonColumnas::visibles();
        $clavesTotal = [];
        foreach ($columnasVista as $c) {
            if ($c['total']) {
                $clavesTotal[] = $c['clave'];
            }
        }
        $totales = [];
        if ($clavesTotal) {
            $sel = implode(', ', array_map(fn ($k) => "COALESCE(SUM({$k}),0) AS {$k}", $clavesTotal));
            $row = (clone $q)->selectRaw($sel)->first();
            foreach ($clavesTotal as $k) {
                $totales[$k] = (float) ($row->{$k} ?? 0);
            }
        }

        $vagones = $q->orderByRaw("CASE
                WHEN tipo_embarque = 'En Transito' THEN 1
                WHEN tipo_embarque = 'En Otro FFCC' THEN 2
                WHEN tipo_embarque = 'En Industria' THEN 3
                WHEN tipo_embarque = 'Remitidos' THEN 4
                ELSE 5 END")
            ->orderByDesc('fecha_ultimo_movimiento')
            ->orderBy('equipo')
            ->paginate(50)
            ->withQueryString();

        $base = Vagon::query();
        if ($alcance === 'ultima' && $ultimaImpId) {
            $base->where('ultima_importacion_id', $ultimaImpId);
        }
        $resumen = [
            'total' => (clone $base)->count(),
            'en_transito' => (clone $base)->where('tipo_embarque', 'En Transito')->count(),
            'en_otro_ffcc' => (clone $base)->where('tipo_embarque', 'En Otro FFCC')->count(),
            'en_industria' => (clone $base)->where('tipo_embarque', 'En Industria')->count(),
            'remitidos' => (clone $base)->where('tipo_embarque', 'Remitidos')->count(),
            'actualizados_hoy' => (clone $base)->whereDate('ultima_actualizacion_at', now()->toDateString())->count(),
        ];

        return view('vagones.index', [
            'varpantallas' => $this->Traermenuenc(),
            'varsubmenus' => $this->Traermenudet(),
            'vagones' => $vagones,
            'resumen' => $resumen,
            'totales' => $totales,
            'filtros' => $filtros,
            'estaciones' => Vagon::query()->whereNotNull('estacion')->where('estacion', '!=', '')->distinct()->orderBy('estacion')->pluck('estacion'),
            'tipos' => Vagon::query()->whereNotNull('tipo_embarque')->where('tipo_embarque', '!=', '')->distinct()->orderBy('tipo_embarque')->pluck('tipo_embarque'),
            'estatus' => Vagon::query()->whereNotNull('estatus_viaje')->where('estatus_viaje', '!=', '')->distinct()->orderBy('estatus_viaje')->pluck('estatus_viaje'),
            'importaciones' => VagonImportacion::query()->with('usuario:id,name')->orderByDesc('id')->limit(8)->get(),
            'tablaLista' => true,
            'columnasVista' => $columnasVista,
            'columnasTodas' => VagonColumnas::todas(),
        ]);
    }

    public function importar(Request $request)
    {
        $request->validate([
            'archivo' => 'required|file|mimes:csv,txt,xlsx,xls|max:20480',
        ], [
            'archivo.required' => 'Selecciona el archivo Ferromex a importar.',
            'archivo.mimes' => 'Solo se permiten CSV o Excel.',
        ]);

        if (! Schema::hasTable('tbl_vagones')) {
            return back()->with('warning', 'Falta ejecutar la migración de vagones.');
        }

        try {
            $result = $this->importService->importarDesdeArchivo(
                $request->file('archivo'),
                (int) auth()->id()
            );
        } catch (\Throwable $e) {
            return back()->with('warning', 'No se pudo importar: '.$e->getMessage());
        }

        $msg = sprintf(
            'Importación lista. Leídas: %d · Nuevos: %d · Actualizados: %d · Sin cambio: %d · Errores: %d',
            $result['filas_leidas'],
            $result['insertados'],
            $result['actualizados'],
            $result['sin_cambio'],
            $result['errores']
        );

        return redirect()
            ->route('vagones.index')
            ->with('success', $msg);
    }

    /**
     * Guarda la configuración del catálogo de columnas (visible, editable, orden, nombre).
     */
    public function guardarColumnas(Request $request)
    {
        $cfg = (array) $request->input('cfg', []);
        $defs = VagonColumnas::definiciones();

        DB::transaction(function () use ($cfg, $defs) {
            foreach ($defs as $clave => $d) {
                $row = is_array($cfg[$clave] ?? null) ? $cfg[$clave] : [];
                $visible = ! empty($row['visible']);
                $editable = ! empty($row['editable']);
                $orden = isset($row['orden']) && is_numeric($row['orden']) ? (int) $row['orden'] : 0;

                $etiqueta = trim((string) ($row['etiqueta'] ?? ''));
                $etiqueta = ($etiqueta === '' || $etiqueta === $d['etiqueta'])
                    ? null
                    : mb_substr($etiqueta, 0, 80);

                DB::table(VagonColumnas::TABLA)->updateOrInsert(
                    ['clave' => $clave],
                    [
                        'etiqueta' => $etiqueta,
                        'visible' => $visible ? 1 : 0,
                        'editable' => $editable ? 1 : 0,
                        'orden' => max(0, $orden),
                        'updated_at' => now(),
                    ]
                );
            }
        });

        return redirect()
            ->route('vagones.index', $request->only(['alcance', 'equipo', 'estacion', 'tipo_embarque', 'estatus_viaje', 'q']))
            ->with('success', 'Columnas actualizadas.');
    }

    /**
     * Edición manual de una celda (solo columnas marcadas como editables).
     */
    public function editarCelda(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'campo' => 'required|string|max:60',
            'valor' => 'nullable|string|max:255',
        ]);

        $campo = $data['campo'];
        $def = VagonColumnas::definicion($campo);
        if (! $def || ! VagonColumnas::esEditable($campo)) {
            return response()->json([
                'ok' => false,
                'message' => 'Esta columna no es editable. Actívala en "Configurar columnas".',
            ], 422);
        }

        try {
            $valor = VagonColumnas::castear($def['tipo'], $data['valor'] ?? null);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        $vagon = Vagon::query()->findOrFail($id);
        $vagon->{$campo} = $valor;
        $vagon->campos_manuales = collect($vagon->campos_manuales ?? [])
            ->push($campo)
            ->unique()
            ->values()
            ->all();
        $vagon->ultima_actualizacion_at = now();
        $vagon->save();

        return response()->json([
            'ok' => true,
            'texto' => VagonColumnas::formatear($def['tipo'], $valor),
            'valor_input' => VagonColumnas::valorParaInput($def['tipo'], $valor),
            'clase' => VagonColumnas::claseBadge($campo, $valor),
        ]);
    }
}
