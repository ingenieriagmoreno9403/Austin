<?php

namespace App\Http\Controllers;

use App\Support\ResumenDiarioAbastecimiento;
use App\Traits\MenuTrait;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResumenProgramaEmbarqueController extends Controller
{
    use MenuTrait;

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        return view('resumen_programa_embarque.index', [
            'varpantallas' => $this->Traermenuenc(),
            'varsubmenus' => $this->Traermenudet(),
            'reporte' => $this->armar($request),
            'columnas' => ResumenDiarioAbastecimiento::COLUMNAS,
        ]);
    }

    public function exportar(Request $request): StreamedResponse
    {
        $reporte = $this->armar($request);
        $nombre = 'resumen-programa-embarque-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($reporte) {
            $salida = fopen('php://output', 'w');
            fwrite($salida, "\xEF\xBB\xBF");
            fputcsv($salida, [
                'Fecha',
                'Venta SM01-01 (sacos)',
                'Venta empacado (cajas)',
                'Venta AUSCA-001 (sacos)',
                'Venta bulk (kg)',
                'Venta ANLD (ton)',
                'Venta ANLD (kg)',
                'Clientes',
            ]);

            foreach ($reporte['dias'] as $dia) {
                fputcsv($salida, [
                    $dia['fecha'] === 'sin-fecha' ? 'Sin fecha' : $dia['fecha'],
                    $this->numero((float) $dia['smd']),
                    $this->numero((float) $dia['empacado']),
                    $this->numero((float) $dia['austinite']),
                    $this->numero((float) $dia['bulk']),
                    $this->numero((float) $dia['anld']),
                    $this->numero((float) $dia['anld'] * 1000),
                    $dia['clientes'],
                ]);
            }

            fputcsv($salida, [
                'Total',
                $this->numero((float) $reporte['totales']['smd']),
                $this->numero((float) $reporte['totales']['empacado']),
                $this->numero((float) $reporte['totales']['austinite']),
                $this->numero((float) $reporte['totales']['bulk']),
                $this->numero((float) $reporte['totales']['anld']),
                $this->numero((float) $reporte['totales']['anld_kg']),
                $reporte['filas'],
            ]);

            fclose($salida);
        }, $nombre, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function armar(Request $request): array
    {
        $programaId = (int) $request->input('programa_id', 0);
        $desde = $this->fecha($request->input('desde'));
        $hasta = $this->fecha($request->input('hasta'));

        if ($desde && $hasta && $hasta < $desde) {
            [$desde, $hasta] = [$hasta, $desde];
        }

        return ResumenDiarioAbastecimiento::calcularEmbarques(
            $programaId > 0 ? $programaId : null,
            $desde,
            $hasta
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
}
