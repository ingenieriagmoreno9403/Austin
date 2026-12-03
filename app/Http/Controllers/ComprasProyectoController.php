<?php

namespace App\Http\Controllers;

use App\Models\ComprasProyecto;
use App\Models\User;
use App\Services\ComprasProyectoService;
use App\Traits\MenuTrait;
use Illuminate\Http\Request;

class ComprasProyectoController extends Controller
{
    use MenuTrait;

    public function __construct(protected ComprasProyectoService $service)
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $proyectos = ComprasProyecto::query()
            ->with('responsable:id,name')
            ->orderByDesc('id')
            ->get();

        $resumen = [];
        foreach ($proyectos as $p) {
            $resumen[$p->id] = $this->service->contadores((int) $p->id);
        }

        return view('compras.proyectos.index', [
            'varpantallas' => $this->Traermenuenc(),
            'varsubmenus' => $this->Traermenudet(),
            'proyectos' => $proyectos,
            'resumen' => $resumen,
            'usuarios' => User::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validar($request);
        $userId = (int) auth()->id();

        $proyecto = ComprasProyecto::query()->create([
            'folio' => $this->service->siguienteFolio(),
            'nombre' => $data['nombre'],
            'descripcion' => $data['descripcion'] ?? null,
            'responsable_id' => $data['responsable_id'] ?? null,
            'fecha_inicio' => $data['fecha_inicio'] ?? null,
            'fecha_fin' => $data['fecha_fin'] ?? null,
            'estado' => $data['estado'] ?? 'A',
            'created_by' => $userId,
            'updated_by' => $userId,
        ]);

        return redirect()
            ->route('compras.proyectos.show', $proyecto->id)
            ->with('success', 'Proyecto '.$proyecto->folio.' creado.');
    }

    public function show(int $id)
    {
        $proyecto = ComprasProyecto::query()->with('responsable:id,name')->findOrFail($id);
        $expediente = $this->service->expediente((int) $proyecto->id);

        return view('compras.proyectos.show', [
            'varpantallas' => $this->Traermenuenc(),
            'varsubmenus' => $this->Traermenudet(),
            'proyecto' => $proyecto,
            'expediente' => $expediente,
            'usuarios' => User::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, int $id)
    {
        $proyecto = ComprasProyecto::query()->findOrFail($id);
        $data = $this->validar($request, false);

        $proyecto->fill([
            'nombre' => $data['nombre'],
            'descripcion' => $data['descripcion'] ?? null,
            'responsable_id' => $data['responsable_id'] ?? null,
            'fecha_inicio' => $data['fecha_inicio'] ?? null,
            'fecha_fin' => $data['fecha_fin'] ?? null,
            'estado' => $data['estado'] ?? $proyecto->estado,
            'updated_by' => (int) auth()->id(),
        ]);
        $proyecto->save();

        return redirect()
            ->route('compras.proyectos.show', $proyecto->id)
            ->with('success', 'Proyecto actualizado.');
    }

    public function toggleEstado(int $id)
    {
        $proyecto = ComprasProyecto::query()->findOrFail($id);
        $proyecto->estado = strtoupper((string) $proyecto->estado) === 'A' ? 'I' : 'A';
        $proyecto->updated_by = (int) auth()->id();
        $proyecto->save();

        $label = $proyecto->estado === 'A' ? 'activado' : 'inactivado';

        return redirect()
            ->back()
            ->with('success', "Proyecto {$proyecto->folio} {$label}.");
    }

    protected function validar(Request $request, bool $requiereEstado = true): array
    {
        $rules = [
            'nombre' => 'required|string|max:160',
            'descripcion' => 'nullable|string|max:5000',
            'responsable_id' => 'nullable|integer|exists:users,id',
            'fecha_inicio' => 'nullable|date',
            'fecha_fin' => 'nullable|date|after_or_equal:fecha_inicio',
            'estado' => 'nullable|in:A,I',
        ];

        if ($requiereEstado) {
            $rules['estado'] = 'nullable|in:A,I';
        }

        return $request->validate($rules);
    }
}
