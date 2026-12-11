<?php
namespace App\Http\Livewire;

use Livewire\Component;
use App\Models\Proveedor;
use App\Models\Licitacion;
use App\Support\HomologacionProveedor;
use App\Services\ProveedorDocumentacionService;
use Illuminate\Support\Facades\DB;
use Livewire\WithPagination;
use Illuminate\Validation\ValidationException;

class ProveedorSelector extends Component
{
    use WithPagination;

    public $licitacionId;
    public $proveedoresSeleccionados = [];
    public $buscar = '';
    public $categoriaId = '';
    public $sololectura = false;

    protected $listeners = ['guardarTodo' => 'guardar', 'validarProveedores' => 'validarYGuardar'];

    protected function docsService(): ProveedorDocumentacionService
    {
        return app(ProveedorDocumentacionService::class);
    }


    public function updatingBuscar()
    {
        $this->resetPage();
    }

    public function updatingCategoriaId()
    {
        $this->resetPage();
    }

    public function mount($licitacionId = null, $sololectura = false)
    {
        $this->licitacionId = $licitacionId;
        $this->sololectura = $sololectura;

        if ($licitacionId) {
            $this->proveedoresSeleccionados = Licitacion::findOrFail($licitacionId)
                ->proveedores->pluck('id')->toArray();
        }
    }

    public function agregar($id)
    {
        $id = (int) $id;
        $proveedor = Proveedor::find($id);
        if (! $proveedor || ! HomologacionProveedor::puedeInvitar($proveedor->homologacion ?? null)) {
            $this->dispatchBrowserEvent('proveedores-no-validos', [
                'mensaje' => 'Ese proveedor no se puede invitar por su homologación.'
            ]);
            return;
        }

        $docEstado = $this->docsService()->estado($id);
        if (! $docEstado['puede_invitar']) {
            $extra = $docEstado['faltantes'] ? (' Faltan: '.implode(', ', $docEstado['faltantes']).'.') : '';
            if (in_array($docEstado['contrato_estado'], ['vencido', 'por_vencer', 'sin_contrato'], true)) {
                $extra .= ' Contrato: '.$docEstado['etiqueta'].'.';
            }
            $this->dispatchBrowserEvent('proveedores-no-validos', [
                'mensaje' => 'No se puede invitar a '.$proveedor->nombre.': documentación incompleta o contrato no vigente.'.$extra
            ]);
            return;
        }

        $seleccion = array_map('intval', $this->proveedoresSeleccionados);
        if (! in_array($id, $seleccion, true)) {
            $seleccion[] = $id;
        }
        $this->proveedoresSeleccionados = array_values($seleccion);
        $this->persistirInvitados();
    }

    public function quitar($id)
    {
        $id = (int) $id;
        $this->proveedoresSeleccionados = array_values(array_filter(
            array_map('intval', $this->proveedoresSeleccionados),
            fn ($x) => $x !== $id
        ));
        $this->persistirInvitados();
    }

    /**
     * Guarda invitados al instante (no esperar al Guardar de la licitación).
     */
    protected function persistirInvitados(): void
    {
        if (! $this->licitacionId || $this->sololectura) {
            return;
        }

        $yaInvitados = DB::table('tbllicitacion_proveedor')
            ->where('licitacion_id', $this->licitacionId)
            ->pluck('proveedor_id')
            ->map(function ($id) {
                return (int) $id;
            })
            ->all();

        $ids = [];
        foreach (array_values(array_unique(array_map('intval', $this->proveedoresSeleccionados))) as $id) {
            if (in_array($id, $yaInvitados, true) || $this->puedeInvitar($id)) {
                $ids[] = $id;
            }
        }

        $this->proveedoresSeleccionados = $ids;
        Licitacion::findOrFail($this->licitacionId)
            ->proveedores()
            ->sync($ids);
    }

    protected function puedeInvitar(int $id): bool
    {
        $proveedor = Proveedor::find($id);
        if (! $proveedor || ! HomologacionProveedor::puedeInvitar($proveedor->homologacion ?? null)) {
            return false;
        }

        return (bool) $this->docsService()->estado($id)['puede_invitar'];
    }

    public function rules()
    {
        return [
            'proveedoresSeleccionados' => 'required|array|min:1',
        ];
    }

    public function guardar()
    {
        // Emitir evento para iniciar la validación de productos primero
        // El proceso continuará con la validación de proveedores después
        $this->emit('validarProductos');
    }

    /**
     * Validar y guardar los proveedores después de que los productos ya han sido validados
     */
    public function validarYGuardar()
    {
        try {
            $yaInvitados = [];
            if ($this->licitacionId) {
                $yaInvitados = DB::table('tbllicitacion_proveedor')
                    ->where('licitacion_id', $this->licitacionId)
                    ->pluck('proveedor_id')
                    ->map(function ($id) {
                        return (int) $id;
                    })
                    ->all();
            }

            $ids = array_map('intval', $this->proveedoresSeleccionados);
            $catalogo = Proveedor::whereIn('id', $ids)->get()->keyBy('id');
            $validos = [];
            $rechazados = [];
            $rechazadosDocs = [];
            foreach ($ids as $id) {
                // Ya invitados se conservan (aunque ahora fallen docs: se gestionan fuera)
                if (in_array($id, $yaInvitados, true)) {
                    $validos[] = $id;
                    continue;
                }

                $proveedor = $catalogo->get($id);
                if (! $proveedor) {
                    continue;
                }

                if (! HomologacionProveedor::puedeInvitar($proveedor->homologacion ?? null)) {
                    $rechazados[] = $proveedor->nombre;
                    continue;
                }

                if (! $this->docsService()->estado($id)['puede_invitar']) {
                    $rechazadosDocs[] = $proveedor->nombre;
                    continue;
                }

                $validos[] = $id;
            }

            $this->proveedoresSeleccionados = array_values($validos);

            if ($this->licitacionId) {
                Licitacion::findOrFail($this->licitacionId)
                    ->proveedores()->sync($this->proveedoresSeleccionados);
            }

            if ($rechazados || $rechazadosDocs) {
                $msg = [];
                if ($rechazados) {
                    $msg[] = 'Homologación: '.implode(', ', $rechazados);
                }
                if ($rechazadosDocs) {
                    $msg[] = 'Documentos/contrato: '.implode(', ', $rechazadosDocs);
                }
                $this->dispatchBrowserEvent('proveedores-no-validos', [
                    'mensaje' => 'Algunos no se invitaron — '.implode(' · ', $msg).'.'
                ]);
                if (count($validos) < 1) {
                    return;
                }
            }

            $this->validate();

            // Enviar evento para indicar que todo está listo para enviar el formulario
            $this->dispatchBrowserEvent('proveedores-validos', [
                'ids' => array_values(array_map('intval', $this->proveedoresSeleccionados)),
            ]);
        } catch (ValidationException $e) {
            $this->dispatchBrowserEvent('proveedores-no-validos', [
                'mensaje' => 'Debes seleccionar al menos un proveedor.'
            ]);
        }
    }

    public function render()
    {
        $categorias = DB::table('tblcategoria_proveedor')->orderBy('nombre')->get();
        $nombres = $categorias->pluck('nombre', 'id');

        $disponibles = Proveedor::whereNotIn('id', $this->proveedoresSeleccionados)
            ->where('nombre', 'like', '%' . $this->buscar . '%')
            ->where(function ($q) {
                $q->whereIn('homologacion', ['aprobado', 'condicionado'])
                    ->orWhereNull('homologacion')
                    ->orWhere('homologacion', '');
            });

        if ($this->categoriaId !== '' && (int) $this->categoriaId > 0) {
            $disponibles->where('categoria_id', (int) $this->categoriaId);
        }

        $preciosAplicados = collect();
        if ($this->licitacionId && count($this->proveedoresSeleccionados)) {
            $preciosAplicados = DB::table('tbllicitacionproducto_proveedor')
                ->where('licitacion_id', $this->licitacionId)
                ->whereIn('proveedor_id', $this->proveedoresSeleccionados)
                ->where('costo', '>', 0)
                ->groupBy('proveedor_id')
                ->select(
                    'proveedor_id',
                    DB::raw('COUNT(*) as lineas'),
                    DB::raw('SUM(CASE WHEN total > 0 THEN total ELSE costo END) as importe')
                )
                ->get()
                ->keyBy('proveedor_id');
        }

        $page = $disponibles
            ->orderByDesc('preferido')
            ->orderBy('nombre')
            ->paginate(10);

        $idsPagina = $page->getCollection()->pluck('id')->map(fn ($id) => (int) $id)->all();
        $idsSeleccionados = array_map('intval', $this->proveedoresSeleccionados);
        $docEstados = $this->docsService()->mapaEstados(array_values(array_unique(array_merge($idsPagina, $idsSeleccionados))));

        return view('livewire.proveedor-selector', [
            'proveedoresDisponibles' => $page,
            'proveedoresSeleccionadosDatos' => Proveedor::whereIn('id', $this->proveedoresSeleccionados)->get(),
            'categorias' => $categorias,
            'nombresCategoria' => $nombres,
            'preciosAplicados' => $preciosAplicados,
            'docEstados' => $docEstados,
        ]);
    }
}
