<?php

namespace App\Http\Controllers;

use App\Services\ComprasParametrosService;
use App\Traits\MenuTrait;
use Illuminate\Http\Request;

class ComprasParametrosController extends Controller
{
    use MenuTrait;

    public function __construct(protected ComprasParametrosService $params)
    {
        $this->middleware('auth');
    }

    public function index()
    {
        return view('compras.parametros', [
            'varpantallas' => $this->Traermenuenc(),
            'varsubmenus' => $this->Traermenudet(),
            'grupos' => $this->params->porGrupo(),
        ]);
    }

    public function update(Request $request)
    {
        $valores = $request->input('params', []);
        if (! is_array($valores)) {
            $valores = [];
        }

        $usuario = optional(auth()->user())->name
            ?? optional(auth()->user())->email
            ?? (string) auth()->id();

        $this->params->guardarMuchos($valores, $usuario);

        return redirect()
            ->route('compras.parametros')
            ->with('successBD', 'Parámetros de compras actualizados.');
    }
}
