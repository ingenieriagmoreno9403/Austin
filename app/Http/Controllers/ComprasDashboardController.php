<?php

namespace App\Http\Controllers;

use App\Services\ComprasDashboardService;
use App\Traits\MenuTrait;
use Illuminate\Http\Request;

class ComprasDashboardController extends Controller
{
    use MenuTrait;

    public function __construct(protected ComprasDashboardService $dashboard)
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $periodo = $this->dashboard->periodo(
            $request->input('desde'),
            $request->input('hasta')
        );

        return view('compras.dashboard', [
            'varpantallas' => $this->Traermenuenc(),
            'varsubmenus' => $this->Traermenudet(),
            'desde' => $periodo['desde'],
            'hasta' => $periodo['hasta'],
            'dataUrl' => route('compras.dashboard.data'),
            'parametrosUrl' => route('compras.parametros'),
        ]);
    }

    public function data(Request $request)
    {
        $snap = $this->dashboard->snapshot(
            $request->input('desde'),
            $request->input('hasta')
        );

        return response()->json($snap);
    }
}
