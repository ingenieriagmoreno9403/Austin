<?php

namespace App\Http\Controllers;

use App\Support\AbastecimientoAnld;
use App\Support\AbastecimientoAnsol;
use App\Support\ResumenDiarioAbastecimiento;
use App\Support\VentasFcstProduccion;
use App\Traits\MenuTrait;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportesAbastecimientoController extends Controller
{
    use MenuTrait;

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        return view('reportes_abastecimiento.index', [
            'varpantallas' => $this->Traermenuenc(),
            'varsubmenus' => $this->Traermenudet(),
            'reportes' => $this->catalogo(),
        ]);
    }

    public function resumenDiario(Request $request)
    {
        $reporte = $this->armarResumen($request);

        return view('reportes_abastecimiento.resumen_diario', [
            'varpantallas' => $this->Traermenuenc(),
            'varsubmenus' => $this->Traermenudet(),
            'reporte' => $reporte,
            'columnas' => ResumenDiarioAbastecimiento::COLUMNAS,
        ]);
    }

    public function exportarResumenDiario(Request $request): StreamedResponse
    {
        $reporte = $this->armarResumen($request);
        $nombre = 'resumen-diario-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($reporte) {
            $salida = fopen('php://output', 'w');
            fwrite($salida, "\xEF\xBB\xBF");
            fputcsv($salida, [
                'Fecha',
                'SMD SM01-01 (sacos)',
                'Empacado (cajas)',
                'Austinite AUSCA-001 (sacos)',
                'Bulk (kg)',
                'ANLD (ton)',
                'Clientes',
            ]);

            foreach ($reporte['dias'] as $dia) {
                fputcsv($salida, [
                    $dia['fecha'] === 'sin-fecha' ? 'Sin fecha' : $dia['fecha'],
                    $this->numero($dia['smd']),
                    $this->numero($dia['empacado']),
                    $this->numero($dia['austinite']),
                    $this->numero($dia['bulk']),
                    $this->numero($dia['anld']),
                    $dia['clientes'],
                ]);
            }

            fputcsv($salida, [
                'Total',
                $this->numero($reporte['totales']['smd']),
                $this->numero($reporte['totales']['empacado']),
                $this->numero($reporte['totales']['austinite']),
                $this->numero($reporte['totales']['bulk']),
                $this->numero($reporte['totales']['anld']),
                $reporte['filas'],
            ]);

            fclose($salida);
        }, $nombre, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function ventasFcst(Request $request)
    {
        if (! VentasFcstProduccion::disponible()) {
            return redirect()
                ->route('reportes.abastecimiento.index')
                ->with('warning', 'Faltan las tablas de Ventas-FCST-Producción.');
        }

        return view('reportes_abastecimiento.ventas_fcst', [
            'varpantallas' => $this->Traermenuenc(),
            'varsubmenus' => $this->Traermenudet(),
            'reporte' => $this->armarFcst($request),
        ]);
    }

    public function guardarVentasFcst(Request $request)
    {
        if (! VentasFcstProduccion::disponible()) {
            return redirect()
                ->route('reportes.abastecimiento.index')
                ->with('warning', 'Faltan las tablas de Ventas-FCST-Producción.');
        }

        VentasFcstProduccion::guardar($request->all());

        return redirect()
            ->route('reportes.abastecimiento.fcst', $request->only(['fuente', 'programa_id', 'desde', 'hasta']))
            ->with('success', 'Plan de producción guardado.');
    }

    public function exportarVentasFcst(Request $request): StreamedResponse
    {
        $reporte = $this->armarFcst($request);
        $nombre = 'ventas-fcst-produccion-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($reporte) {
            $salida = fopen('php://output', 'w');
            fwrite($salida, "\xEF\xBB\xBF");
            fputcsv($salida, [
                'Linea',
                'Fecha',
                'Notas',
                'Mes',
                'Activado',
                'Capacidad',
                'Turnos',
                'Produccion diaria',
                'FCST de venta',
                'Programa de venta',
                'Inventario al fin del dia',
                'Recomendacion',
            ]);

            foreach ($reporte['bloques'] as $bloque) {
                foreach ($bloque['filas'] as $fila) {
                    fputcsv($salida, [
                        $bloque['linea']['nombre'],
                        $fila['fecha'],
                        $fila['notas'],
                        $fila['mes'],
                        $fila['activado'] ? 'Si' : 'No',
                        $this->numero((float) $fila['capacidad']),
                        $fila['turnos'],
                        $this->numero((float) $fila['produccion']),
                        $this->numero((float) $fila['fcst']),
                        $this->numero((float) $fila['venta']),
                        $fila['inventario'] === null ? '' : $this->numero((float) $fila['inventario']),
                        $fila['recomendacion'],
                    ]);
                }
            }

            fclose($salida);
        }, $nombre, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function ansol(Request $request)
    {
        if (! AbastecimientoAnsol::disponible()) {
            return redirect()
                ->route('reportes.abastecimiento.index')
                ->with('warning', 'Faltan las tablas de Abastecimiento de ANSOL.');
        }

        return view('reportes_abastecimiento.ansol', [
            'varpantallas' => $this->Traermenuenc(),
            'varsubmenus' => $this->Traermenudet(),
            'reporte' => $this->armarAnsol($request),
        ]);
    }

    public function guardarAnsol(Request $request)
    {
        if (! AbastecimientoAnsol::disponible()) {
            return redirect()
                ->route('reportes.abastecimiento.index')
                ->with('warning', 'Faltan las tablas de Abastecimiento de ANSOL.');
        }

        $datos = $request->validate([
            'fecha_inicio' => 'nullable|date',
            'inventario_planta' => 'nullable|numeric',
            'factor_smd' => 'nullable|numeric|min:0',
            'factor_empacado' => 'nullable|numeric|min:0',
            'factor_bulk' => 'nullable|numeric|min:0',
            'bodega' => 'nullable|numeric',
            'tanques' => 'nullable|numeric',
            'fcst_diario' => 'nullable|numeric|min:0',
        ]);

        AbastecimientoAnsol::guardar($datos);

        return redirect()
            ->route('reportes.abastecimiento.ansol', $request->only(['programa_id', 'desde', 'hasta']))
            ->with('success', 'Parámetros de ANSOL guardados. El balance ya está recalculado.');
    }

    public function exportarAnsol(Request $request): StreamedResponse
    {
        $reporte = $this->armarAnsol($request);
        $nombre = 'abastecimiento-ansol-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($reporte) {
            $salida = fopen('php://output', 'w');
            fwrite($salida, "\xEF\xBB\xBF");
            fputcsv($salida, [
                'Fecha',
                'Mes',
                'Inventario total',
                'Inventario en transito',
                'Inventario en planta',
                'Produccion SMD',
                'Demanda SMD',
                'Produccion PHE',
                'Demanda empacado',
                'Produccion bulk',
                'Demanda bulk',
                'Consumo diario',
                'Llegadas',
                'Proveedores',
                'FCST diario',
                'Exactitud',
                'Bodega',
                'Tanques',
                'Carros',
                'Planta al cierre',
            ]);

            foreach ($reporte['filas'] as $fila) {
                $proveedores = [];
                foreach ($fila['proveedores'] as $proveedor => $tons) {
                    $proveedores[] = $proveedor . ' ' . $this->numero((float) $tons);
                }
                fputcsv($salida, [
                    $fila['fecha'],
                    $fila['mes'],
                    $this->numero((float) $fila['total']),
                    $this->numero((float) $fila['transito']),
                    $this->numero((float) $fila['planta']),
                    $this->numero((float) $fila['produccion_smd']),
                    $this->numero((float) $fila['demanda_smd']),
                    $this->numero((float) $fila['produccion_phe']),
                    $this->numero((float) $fila['demanda_empacado']),
                    $this->numero((float) $fila['produccion_bulk']),
                    $this->numero((float) $fila['demanda_bulk']),
                    $this->numero((float) $fila['consumo']),
                    $this->numero((float) $fila['llegadas']),
                    implode(' | ', $proveedores),
                    $this->numero((float) $fila['fcst']),
                    $fila['accuracy'] === null ? '' : $this->numero((float) $fila['accuracy']),
                    $this->numero((float) $fila['bodega']),
                    $this->numero((float) $fila['tanques']),
                    $this->numero((float) $fila['carros']),
                    $this->numero((float) $fila['planta_fin']),
                ]);
            }

            fclose($salida);
        }, $nombre, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function anld(Request $request)
    {
        if (! AbastecimientoAnld::disponible()) {
            return redirect()
                ->route('reportes.abastecimiento.index')
                ->with('warning', 'Faltan las tablas de Abastecimiento de ANLD.');
        }

        return view('reportes_abastecimiento.anld', [
            'varpantallas' => $this->Traermenuenc(),
            'varsubmenus' => $this->Traermenudet(),
            'reporte' => $this->armarAnld($request),
        ]);
    }

    public function guardarAnld(Request $request)
    {
        if (! AbastecimientoAnld::disponible()) {
            return redirect()
                ->route('reportes.abastecimiento.index')
                ->with('warning', 'Faltan las tablas de Abastecimiento de ANLD.');
        }

        $datos = $request->validate([
            'fecha_inicio' => 'nullable|date',
            'inventario_planta' => 'nullable|numeric',
            'factor_anfo' => 'nullable|numeric|min:0',
            'bodega' => 'nullable|numeric',
            'fuera_especificacion' => 'nullable|numeric',
            'fcst_diario' => 'nullable|numeric|min:0',
        ]);

        AbastecimientoAnld::guardar($datos);

        return redirect()
            ->route('reportes.abastecimiento.anld', $request->only(['programa_id', 'desde', 'hasta']))
            ->with('success', 'Parámetros de ANLD guardados. El balance ya está recalculado.');
    }

    public function exportarAnld(Request $request): StreamedResponse
    {
        $reporte = $this->armarAnld($request);
        $nombre = 'abastecimiento-anld-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($reporte) {
            $salida = fopen('php://output', 'w');
            fwrite($salida, "\xEF\xBB\xBF");
            fputcsv($salida, [
                'Fecha',
                'Mes',
                'Inventario total',
                'Inventario en transito',
                'Inventario en planta',
                'Produccion ANFO',
                'Demanda dinamita',
                'Demanda venta',
                'FCST de venta',
                'Consumo diario',
                'Llegadas',
                'Proveedores',
                'FCST diario',
                'Exactitud',
                'Bodega baja densidad',
                'Fuera de especificacion',
                'Carros',
                'Comentario',
                'Planta al cierre',
            ]);

            foreach ($reporte['filas'] as $fila) {
                $proveedores = [];
                foreach ($fila['proveedores'] as $proveedor => $tons) {
                    $proveedores[] = $proveedor . ' ' . $this->numero((float) $tons);
                }
                fputcsv($salida, [
                    $fila['fecha'],
                    $fila['mes'],
                    $this->numero((float) $fila['total']),
                    $this->numero((float) $fila['transito']),
                    $this->numero((float) $fila['planta']),
                    $this->numero((float) $fila['produccion_anfo']),
                    $this->numero((float) $fila['demanda_dinamita']),
                    $this->numero((float) $fila['demanda_venta']),
                    $this->numero((float) $fila['fcst_venta']),
                    $this->numero((float) $fila['consumo']),
                    $this->numero((float) $fila['llegadas']),
                    implode(' | ', $proveedores),
                    $this->numero((float) $fila['fcst']),
                    $this->numero((float) $fila['accuracy']),
                    $this->numero((float) $fila['bodega']),
                    $this->numero((float) $fila['fuera']),
                    $this->numero((float) $fila['carros']),
                    $fila['revisar'] ? 'Revise inventarios declarados' : '',
                    $this->numero((float) $fila['planta_fin']),
                ]);
            }

            fclose($salida);
        }, $nombre, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function armarAnld(Request $request): array
    {
        $programaId = (int) $request->input('programa_id', 0);

        return AbastecimientoAnld::calcular(
            $programaId > 0 ? $programaId : null,
            $this->fecha($request->input('desde')),
            $this->fecha($request->input('hasta'))
        );
    }

    private function armarAnsol(Request $request): array
    {
        $programaId = (int) $request->input('programa_id', 0);

        return AbastecimientoAnsol::calcular(
            $programaId > 0 ? $programaId : null,
            $this->fecha($request->input('desde')),
            $this->fecha($request->input('hasta'))
        );
    }

    private function armarFcst(Request $request): array
    {
        $fuente = $request->input('fuente') === 'produccion' ? 'produccion' : 'embarques';
        $programaId = (int) $request->input('programa_id', 0);

        return VentasFcstProduccion::calcular(
            $fuente,
            $programaId > 0 ? $programaId : null,
            $this->fecha($request->input('desde')),
            $this->fecha($request->input('hasta'))
        );
    }

    private function armarResumen(Request $request): array
    {
        $fuente = $request->input('fuente') === 'produccion' ? 'produccion' : 'embarques';
        $programaId = (int) $request->input('programa_id', 0);

        return ResumenDiarioAbastecimiento::calcular(
            $fuente,
            $programaId > 0 ? $programaId : null,
            $this->fecha($request->input('desde')),
            $this->fecha($request->input('hasta'))
        );
    }

    private function fecha($valor): ?string
    {
        $valor = trim((string) $valor);
        if ($valor === '' || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor)) {
            return null;
        }

        return $valor;
    }

    private function numero(float $valor): string
    {
        return rtrim(rtrim(number_format($valor, 3, '.', ''), '0'), '.');
    }

    private function catalogo(): array
    {
        return [
            [
                'titulo' => 'Resumen diario',
                'descripcion' => 'Suma por día el programa de venta: SMD, empacado, Austinite, bulk y ANLD.',
                'icono' => 'fa-calendar-days',
                'color' => 'linear-gradient(145deg, #0f766e, #115e59)',
                'activo' => true,
                'ruta' => route('reportes.abastecimiento.resumen'),
            ],
            [
                'titulo' => 'Ventas-FCST-Producción',
                'descripcion' => 'Plan diario de capacidad, turnos, inventario y recomendación de activar producción.',
                'icono' => 'fa-industry',
                'color' => 'linear-gradient(145deg, #1e3a5f, #0f172a)',
                'activo' => true,
                'ruta' => route('reportes.abastecimiento.fcst'),
            ],
            [
                'titulo' => 'Abastecimiento de ANSOL',
                'descripcion' => 'Balance diario de nitrato de alta densidad: demanda, tránsito, llegadas e inventario.',
                'icono' => 'fa-warehouse',
                'color' => 'linear-gradient(145deg, #b45309, #92400e)',
                'activo' => true,
                'ruta' => route('reportes.abastecimiento.ansol'),
            ],
            [
                'titulo' => 'Abastecimiento de ANLD',
                'descripcion' => 'Balance diario de nitrato de baja densidad para dinamita y venta de ANLD.',
                'icono' => 'fa-boxes-stacked',
                'color' => 'linear-gradient(145deg, #6d28d9, #4c1d95)',
                'activo' => true,
                'ruta' => route('reportes.abastecimiento.anld'),
            ],
        ];
    }
}
