<?php

namespace App\Http\Controllers;

use App\Services\ComprasKpiService;
use App\Traits\MenuTrait;
use Illuminate\Http\Request;

class ComprasReportesController extends Controller
{
    use MenuTrait;

    public function __construct(protected ComprasKpiService $kpis)
    {
        $this->middleware('auth');
    }

    public function index()
    {
        return view('compras.reportes.index', [
            'varpantallas' => $this->Traermenuenc(),
            'varsubmenus' => $this->Traermenudet(),
            'catalogo' => $this->kpis->catalogo(),
        ]);
    }

    public function show(Request $request, string $clave)
    {
        $meta = $this->kpis->meta($clave);
        if (! $meta) {
            return redirect()->route('compras.reportes.index')->with('warningBD', 'Reporte no encontrado.');
        }

        $reporte = $this->kpis->calcular(
            $clave,
            $request->input('desde'),
            $request->input('hasta')
        );

        return view('compras.reportes.show', [
            'varpantallas' => $this->Traermenuenc(),
            'varsubmenus' => $this->Traermenudet(),
            'clave' => $clave,
            'reporte' => $reporte,
            'desde' => $reporte['periodo']['desde'] ?? $request->input('desde'),
            'hasta' => $reporte['periodo']['hasta'] ?? $request->input('hasta'),
        ]);
    }
}
