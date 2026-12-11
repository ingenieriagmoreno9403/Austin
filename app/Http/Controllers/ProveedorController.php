<?php

namespace App\Http\Controllers;


use App\Http\Controllers\Controller;
use App\Models\Proveedorproducto;
use Illuminate\Http\Request;
use App\Models\facturify;
use App\Models\Vistas;
use App\Models\Acciones;
use App\Models\usuario_pantallas;
use App\Models\usuario_acciones;
use App\Traits\MenuTrait;
use Carbon\Carbon;
use App\Traits\DatosimpleTraits;
use App\Traits\SistemasTraits;
use App\Models\perfil_acciones;
use App\Models\perfiles;
use App\Models\Proveedores;
use App\Models\UserSucursal;
use App\Support\HomologacionProveedor;
use App\Services\ProveedorDocumentacionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;
use DB;
use Log;

class ProveedorController extends Controller
{
    use MenuTrait;
    use DatosimpleTraits;

    protected ProveedorDocumentacionService $docsService;
    
    public function __construct(ProveedorDocumentacionService $docsService)
    {
        $this->middleware('auth');
        $this->docsService = $docsService;
    }

    public function indexproveedores()
    {
        $varpantallas = $this->Traermenuenc();
        $varsubmenus = $this->Traermenudet();
        $varlistausers = $this->obtenerusuarios();
        $alertasDocumentos = $this->alertasDocumentos();
        $alertasContratos = $this->alertasContratos();
        $categorias = $this->categoriasProveedor();
        $lista_proveedores = DB::select("SELECT u.id, u.name
            FROM users u
            LEFT JOIN tblprovedores p ON u.id = p.id_usuario
            WHERE u.tipo = 'ext'
        AND p.id_usuario IS NULL;");

        $docTipos = $this->docsService->tiposActivos();

        return view('proveedores/proveedoresIndex', compact(
            'varpantallas',
            'varsubmenus',
            'varlistausers',
            'lista_proveedores',
            'alertasDocumentos',
            'alertasContratos',
            'categorias',
            'docTipos'
        ));
    }

    public function proveedoresDatos(Request $request): JsonResponse
    {
        $query = DB::table('tblprovedores as p')
            ->leftJoin('tblcategoria_proveedor as cat', 'cat.id', '=', 'p.categoria_id')
            ->where('p.estado', 'A');

        $recordsTotal = (clone $query)->count();

        $search = trim((string) $request->input('search.value', ''));
        if ($search !== '') {
            $like = '%'.$search.'%';
            $clavesHomologacion = [];
            foreach (HomologacionProveedor::ESTADOS as $clave => $etiqueta) {
                if (mb_stripos($etiqueta, $search) !== false || mb_stripos($clave, $search) !== false) {
                    $clavesHomologacion[] = $clave;
                }
            }
            $query->where(function ($q) use ($like, $search, $clavesHomologacion) {
                $q->where('p.nombre', 'like', $like)
                    ->orWhere('p.telefono', 'like', $like)
                    ->orWhere('p.direccion', 'like', $like)
                    ->orWhere('p.nit', 'like', $like)
                    ->orWhere('p.rfc', 'like', $like)
                    ->orWhere('p.modo_pago', 'like', $like)
                    ->orWhere('cat.nombre', 'like', $like);
                if ($clavesHomologacion !== []) {
                    $q->orWhereIn('p.homologacion', $clavesHomologacion);
                }
                $texto = str_replace(['á', 'é', 'í', 'ó', 'ú'], ['a', 'e', 'i', 'o', 'u'], mb_strtolower($search));
                if (str_contains($texto, 'credito')) {
                    $q->orWhere('p.modo_pago', 'credito');
                }
                if (str_contains($texto, 'contado')) {
                    $q->orWhere('p.modo_pago', 'contado');
                }
                if (str_contains($texto, 'preferido')) {
                    $q->orWhere('p.preferido', 1);
                }
            });
        }

        $recordsFiltered = (clone $query)->count();

        $columnas = [
            1 => 'p.nombre',
            2 => 'p.telefono',
            3 => 'p.direccion',
            4 => 'p.estado',
            5 => 'p.homologacion',
            7 => 'p.contrato_fin',
            8 => 'cat.nombre',
            9 => 'p.nit',
            10 => 'p.rfc',
            11 => 'p.modo_pago',
        ];
        $indice = (int) $request->input('order.0.column', 1);
        $direccion = $request->input('order.0.dir') === 'desc' ? 'desc' : 'asc';
        $orderBy = $columnas[$indice] ?? 'p.nombre';

        $start = max(0, (int) $request->input('start', 0));
        $length = (int) $request->input('length', 25);
        if ($length < 1) {
            $length = 25;
        }
        $length = min($length, 100);

        $filas = $query->select([
            'p.id',
            'p.nombre',
            'p.telefono',
            'p.direccion',
            'p.estado',
            'p.homologacion',
            'p.preferido',
            'p.nit',
            'p.rfc',
            'p.modo_pago',
            'p.dias_credito',
            'p.contrato_fin',
            'cat.nombre as categoria',
        ])->orderBy($orderBy, $direccion)
            ->offset($start)
            ->limit($length)
            ->get();

        $docEstados = $this->docsService->mapaEstados($filas->pluck('id')->map(fn ($id) => (int) $id)->all());

        $data = $filas->map(function ($proveedor) use ($docEstados) {
            $docEst = $docEstados[(int) $proveedor->id] ?? null;

            return [
                'nombre' => e($proveedor->nombre),
                'telefono' => e($proveedor->telefono),
                'direccion' => e($proveedor->direccion),
                'estado' => $this->celdaEstadoProveedor((string) $proveedor->estado),
                'homologacion' => $this->celdaHomologacionProveedor($proveedor),
                'documentacion' => $this->celdaDocumentacionProveedor($docEst),
                'contrato' => $this->celdaContratoProveedor($docEst),
                'categoria' => e($proveedor->categoria ?: '—'),
                'alias' => e($proveedor->nit),
                'rfc' => e($proveedor->rfc),
                'modo_pago' => $this->celdaModoPagoProveedor($proveedor),
                'herramientas' => $this->celdaHerramientasProveedor($proveedor),
            ];
        })->values();

        return response()->json([
            'draw' => (int) $request->input('draw'),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }

    public function personasAtencionProveedor(int $id)
    {
        $proveedor = DB::table('tblprovedores')->where('id', $id)->first(['id', 'nombre']);
        if (! $proveedor) {
            abort(404);
        }

        $personasAtencion = \App\Models\ProveedoresAtencion::where('id_proveedor', $id)->get();

        return view('proveedores.partials.personas_atencion', compact('personasAtencion'));
    }

    public function guardarTipoDocumento(Request $request)
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:150',
            'obligatorio' => 'nullable|boolean',
            'es_contrato' => 'nullable|boolean',
            'orden' => 'nullable|integer|min:1|max:999',
        ]);

        if ($request->boolean('es_contrato')) {
            DB::table('tbl_prov_doc_tipos')->where('es_contrato', 1)->update(['es_contrato' => 0]);
        }

        DB::table('tbl_prov_doc_tipos')->insert([
            'nombre' => trim($data['nombre']),
            'clave' => null,
            'obligatorio' => $request->boolean('obligatorio') ? 1 : 0,
            'es_contrato' => $request->boolean('es_contrato') ? 1 : 0,
            'activo' => 1,
            'orden' => (int) ($data['orden'] ?? 99),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Tipo de documento agregado al catálogo.');
    }

    public function actualizarTipoDocumento(Request $request, int $id)
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:150',
            'obligatorio' => 'nullable|boolean',
            'es_contrato' => 'nullable|boolean',
            'activo' => 'nullable|boolean',
            'orden' => 'nullable|integer|min:1|max:999',
        ]);

        if ($request->boolean('es_contrato')) {
            DB::table('tbl_prov_doc_tipos')->where('id', '!=', $id)->where('es_contrato', 1)->update(['es_contrato' => 0]);
        }

        DB::table('tbl_prov_doc_tipos')->where('id', $id)->update([
            'nombre' => trim($data['nombre']),
            'obligatorio' => $request->boolean('obligatorio') ? 1 : 0,
            'es_contrato' => $request->boolean('es_contrato') ? 1 : 0,
            'activo' => $request->boolean('activo') ? 1 : 0,
            'orden' => (int) ($data['orden'] ?? 1),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Tipo de documento actualizado.');
    }

    public function documentosProveedor(int $id)
    {
        $proveedor = DB::table('tblprovedores')->where('id', $id)->first();
        if (! $proveedor) {
            return back()->with('warningBD', 'Proveedor no encontrado.');
        }

        $matriz = $this->docsService->matrizDocumentos($id);
        $estado = $this->docsService->estado($id);

        return view('proveedores.documentos', array_merge($this->menuCompat(), [
            'proveedor' => $proveedor,
            'matriz' => $matriz,
            'estado' => $estado,
        ]));
    }

    public function subirDocumentoProveedor(Request $request, int $id)
    {
        if ($request->input('modo') === 'uno' || $request->has('tipo_id')) {
            $request->validate([
                'tipo_id' => 'required|integer',
                'vigencia' => 'nullable|date',
                'archivo' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
            ]);

            try {
                $this->docsService->guardarDocumento(
                    $id,
                    (int) $request->input('tipo_id'),
                    $request->file('archivo'),
                    $request->input('vigencia'),
                    (int) auth()->id()
                );
            } catch (\InvalidArgumentException $e) {
                return back()->with('warningBD', $e->getMessage());
            }

            return back()->with('success', 'Documento guardado.');
        }

        $request->validate([
            'archivos' => 'required|array',
            'archivos.*' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'vigencias' => 'nullable|array',
            'vigencias.*' => 'nullable|date',
        ]);

        $archivos = $request->file('archivos', []);
        $conArchivo = array_filter($archivos, fn ($f) => $f && $f->isValid());
        if (count($conArchivo) === 0) {
            return back()->with('warningBD', 'Selecciona al menos un archivo para guardar.');
        }

        $resultado = $this->docsService->guardarDocumentosLote(
            $id,
            $archivos,
            (array) $request->input('vigencias', []),
            (int) auth()->id()
        );

        if ($resultado['ok'] === 0) {
            return back()->with('warningBD', implode(' ', $resultado['errores']) ?: 'No se guardó ningún documento.');
        }

        $msg = $resultado['ok'] === 1
            ? '1 documento guardado.'
            : "{$resultado['ok']} documentos guardados.";

        if (! empty($resultado['errores'])) {
            return back()->with('success', $msg)->with('warningBD', implode(' ', $resultado['errores']));
        }

        return back()->with('success', $msg);
    }

    private function menuCompat(): array
    {
        return [
            'varpantallas' => $this->Traermenuenc(),
            'varsubmenus' => $this->Traermenudet(),
            'varlistausers' => $this->obtenerusuarios(),
        ];
    }

    public function historialproveedores()
    {
        $varpantallas = $this->Traermenuenc();
        $varsubmenus = $this->Traermenudet();
        $varlistausers = $this->obtenerusuarios();
        $proveedores = DB::select("SELECT * FROM tblprovedores where estado = 'A';");

        return view('proveedores/historial', compact('varpantallas', 'varsubmenus', 'varlistausers', 'proveedores'));
    }

    public function licitacionesproveedores()
    {
        try
        {
        $varpantallas = $this->Traermenuenc();
        $varsubmenus = $this->Traermenudet();
        $varlistausers = $this->obtenerusuarios();
        $proveedores = DB::select("SELECT * FROM tblprovedores where estado = 'A';");

        return view('proveedores/licitaciones', compact('varpantallas', 'varsubmenus', 'varlistausers', 'proveedores'));
        } 
        catch (\Illuminate\Database\QueryException $ex) 
        {
        Log::info($ex->getMessage());
        return back()->with("warningBD", "no guardado correctamente");
        }
    }

    public function insertarproveedor(Request $request)
    {
        try{

            $varpantallas = $this->Traermenuenc();
            $varsubmenus = $this->Traermenudet();
            $varlistausers = $this->obtenerusuarios();
        

            $nombre = $request->post('nombre');
            $telefono = $request->post('telefono');
            $direccion = $request->post('direccion');
            $correo = $request->post('correo');
            $nit = $request->post('nit');
            $giro = $request->post('giro');
            $rfc = $request->post('rfc');
            $modo_pago = $request->post('modo_pago');
            $dias_credito = $request->post('modo_pago') == 'credito' ? $request->post('dias_credito') : null;

            $tblproveedorres = new Proveedores();
            $tblproveedorres->nombre = $nombre;
            $tblproveedorres->telefono = $telefono;
            $tblproveedorres->otrosconceptos1 = $correo;
            $tblproveedorres->direccion = $direccion;
            $tblproveedorres->nit = $nit;
            $tblproveedorres->giro = $giro;
            $tblproveedorres->rfc = $rfc;
            $tblproveedorres->modo_pago = $modo_pago;
            $tblproveedorres->dias_credito = $dias_credito;
            $tblproveedorres->calificacion_proveedor = $request->post('evaluacion');
            $estado = $request->post('estado');
            $tblproveedorres->estado = in_array($estado, ['A', 'I'], true) ? $estado : 'A';
            $tblproveedorres->homologacion = HomologacionProveedor::normalizar($request->post('homologacion', 'aprobado'));
            $tblproveedorres->preferido = $request->post('preferido') ? 1 : 0;
            $tblproveedorres->contrato_valor = $request->filled('contrato_valor') ? $request->post('contrato_valor') : null;
            if (\Illuminate\Support\Facades\Schema::hasColumn('tblprovedores', 'contrato_oc_max')) {
                $tblproveedorres->contrato_oc_max = $request->filled('contrato_oc_max') ? (int) $request->post('contrato_oc_max') : null;
            }
            $tblproveedorres->contrato_inicio = $request->filled('contrato_inicio') ? $request->post('contrato_inicio') : null;
            $tblproveedorres->contrato_fin = $request->filled('contrato_fin') ? $request->post('contrato_fin') : null;
            $tblproveedorres->categoria_id = $this->resolverCategoria($request);
            $tblproveedorres->id_usuario = $request->post('userid');
            $tblproveedorres->save();

            if ($request->hasFile('contrato_archivo') && $request->file('contrato_archivo')->isValid()) {
                $tblproveedorres->contrato_archivo = $this->guardarArchivoProveedor($request->file('contrato_archivo'), (int) $tblproveedorres->id, 'contrato');
                $tblproveedorres->save();
            }
            $this->guardarDocumentosYAcciones($request, (int) $tblproveedorres->id);
            $this->guardarPersonasAtencionAlta($request, (int) $tblproveedorres->id);

            return redirect()->route('proveedores')->with('success', 'Proveedor creado correctamente.');
        } 
        catch (\Illuminate\Database\QueryException $ex){
            Log::info($ex->getMessage());
            return back()->with("warningBD", "no guardado correctamente");
        }

    }

    /**
     * Guarda una o varias personas de atención al crear el proveedor.
     */
    private function guardarPersonasAtencionAlta(Request $request, int $proveedorId): void
    {
        $personas = $request->input('personas', []);
        if (!is_array($personas) || $personas === []) {
            return;
        }

        foreach ($personas as $persona) {
            if (!is_array($persona)) {
                continue;
            }

            $primerNombre = strtoupper(trim((string) ($persona['primer_nombre'] ?? '')));
            $apellidoPaterno = strtoupper(trim((string) ($persona['apellido_paterno'] ?? '')));
            $puesto = strtoupper(trim((string) ($persona['puesto'] ?? '')));

            if ($primerNombre === '' || $apellidoPaterno === '' || $puesto === '') {
                continue;
            }

            $personaAtencion = new \App\Models\ProveedoresAtencion();
            $personaAtencion->id_proveedor = $proveedorId;
            $personaAtencion->primer_nombre = mb_substr($primerNombre, 0, 50);
            $personaAtencion->segundo_nombre = ($persona['segundo_nombre'] ?? '') !== ''
                ? mb_substr(strtoupper(trim((string) $persona['segundo_nombre'])), 0, 50)
                : null;
            $personaAtencion->apellido_paterno = mb_substr($apellidoPaterno, 0, 50);
            $personaAtencion->apellido_materno = ($persona['apellido_materno'] ?? '') !== ''
                ? mb_substr(strtoupper(trim((string) $persona['apellido_materno'])), 0, 50)
                : null;
            $personaAtencion->puesto = mb_substr($puesto, 0, 100);
            $telefono = trim((string) ($persona['telefono'] ?? ''));
            $correo = strtolower(trim((string) ($persona['correo'] ?? '')));
            $personaAtencion->telefono = $telefono !== '' ? mb_substr($telefono, 0, 20) : null;
            $personaAtencion->correo = $correo !== '' ? mb_substr($correo, 0, 150) : null;
            $personaAtencion->estado = in_array(($persona['estado'] ?? 'A'), ['A', 'I'], true)
                ? $persona['estado']
                : 'A';
            $personaAtencion->save();
        }
    }
    

    public function editarproveedores($id)
    {
        try{
            $varpantallas = $this->Traermenuenc();
            $varsubmenus = $this->Traermenudet();
            $varlistausers = $this->obtenerusuarios();
            $idproveedor = $id;

            $proveedores = DB::select("SELECT * FROM tblprovedores where id = ?;",[$id]);
            $documentos = DB::table('tblproveedor_documentos')->where('proveedor_id', $id)->orderBy('vigencia')->get();
            $acciones = DB::table('tblproveedor_acciones')->where('proveedor_id', $id)->orderByDesc('id')->get();
            $categorias = $this->categoriasProveedor();
            $secuenciaAcuerdo = $this->docsService->secuenciaAcuerdo((int) $id);
            return view('proveedores/edit_proveedor', compact(
                'varpantallas',
                'varsubmenus',
                'varlistausers',
                'proveedores',
                'idproveedor',
                'documentos',
                'acciones',
                'categorias',
                'secuenciaAcuerdo'
            ));
        
        } catch (\Illuminate\Database\QueryException $ex){
            Log::info($ex->getMessage());
            return back()->with("warningBD", "no guardado correctamente");
        }
    }

    public function updateproveedor(Request $request, $id)
    {
        try{
            $varpantallas = $this->Traermenuenc();
            $varsubmenus = $this->Traermenudet();
            $varlistausers = $this->obtenerusuarios();

            $nombre = $request->post('nombre');
            $telefono = $request->post('telefono');
            $correo = $request->post('correo');
            $direccion = $request->post('direccion');
            $nit = $request->post('nit');
            $giro = $request->post('giro');
            $rfc = $request->post('rfc');
            $calificacion = $request->post('evaluacion');
            $modo_pago = $request->post('modo_pago');
            $dias_credito = $request->post('modo_pago') == 'credito' ? $request->post('dias_credito') : null;

            $tblproveedor = Proveedores::find($id);
            $tblproveedor->nombre = $nombre;
            $tblproveedor->telefono = $telefono;
            $tblproveedor->otrosconceptos1 = $correo;
            $tblproveedor->direccion = $direccion;
            $tblproveedor->nit = $nit;
            $tblproveedor->giro = $giro;
            $tblproveedor->rfc = $rfc;
            $tblproveedor->calificacion_proveedor = $calificacion;
            $tblproveedor->modo_pago = $modo_pago;
            $tblproveedor->dias_credito = $dias_credito;
            $tblproveedor->homologacion = HomologacionProveedor::normalizar($request->post('homologacion', 'aprobado'));
            $tblproveedor->preferido = $request->post('preferido') ? 1 : 0;
            $tblproveedor->contrato_valor = $request->filled('contrato_valor') ? $request->post('contrato_valor') : null;
            if (\Illuminate\Support\Facades\Schema::hasColumn('tblprovedores', 'contrato_oc_max')) {
                $tblproveedor->contrato_oc_max = $request->filled('contrato_oc_max') ? (int) $request->post('contrato_oc_max') : null;
            }
            $tblproveedor->contrato_inicio = $request->filled('contrato_inicio') ? $request->post('contrato_inicio') : null;
            $tblproveedor->contrato_fin = $request->filled('contrato_fin') ? $request->post('contrato_fin') : null;
            $tblproveedor->categoria_id = $this->resolverCategoria($request);

            if ($request->hasFile('contrato_archivo') && $request->file('contrato_archivo')->isValid()) {
                $tblproveedor->contrato_archivo = $this->guardarArchivoProveedor($request->file('contrato_archivo'), (int) $id, 'contrato');
            }

            $tblproveedor->save();
            $this->guardarDocumentosYAcciones($request, (int) $id);
            $this->docsService->sincronizarVigenciaContrato((int) $id);

            $proveedores = DB::select("SELECT * FROM tblprovedores where id = ?;",[$id]);

            return redirect()->route('proveedores')->with("success","success");
        } catch (\Illuminate\Database\QueryException $ex){
            Log::info($ex->getMessage());
            return back()->with("warningBD", "no guardado correctamente");
        }
    }

    public function EliminarProveedor($id)
    {
        try{
            $varpantallas = $this->Traermenuenc();
            $varsubmenus = $this->Traermenudet();
            $varlistausers = $this->obtenerusuarios();
            
            $tblproveedor = Proveedores::find($id);
            $tblproveedor->delete();

            $proveedores =  DB::select("SELECT * FROM tblprovedores where estado = 'A';");
            return redirect()->route('proveedores')->with("success","success");

        } catch (\Illuminate\Database\QueryException $ex){
            Log::info($ex->getMessage());
            return back()->with("warningBD", "no guardado correctamente");
        }
    }

    public function ProductosProveedor(Request $request)
    {
        //
        $varpantallas = $this->Traermenuenc();
        $varsubmenus = $this->Traermenudet();
        $varlistausers = $this->obtenerusuarios();
        $idproveedor = request('id');
       /*obtener los productos generales por proveedor */
        $productosproveedor = DB::select("SELECT * FROM `tbl_proveedor_producto` where provvedor_id = ?",[$idproveedor]);
        $productos = DB::select("SELECT * FROM `tblproductos`");
    

        return view('proveedores/proveedores_productos', compact('varpantallas', 'varsubmenus', 'varlistausers','productos','idproveedor','productosproveedor' ));

    }

    public function InsertProductoProveedor(Request $request, $idproveedor)
    {
        $varpantallas = $this->Traermenuenc();
        $varsubmenus = $this->Traermenudet();
        $varlistausers = $this->obtenerusuarios();
        $idproducto =$request->post('nombre');
        $idproveedor = request('id');
       /*obtener los productos generales */
        $productos = DB::select("SELECT * FROM `tblproductos` where id = ?",[$idproducto]);
        foreach($productos as $ltsproductos)
        {
        $proveedro_producto = new Proveedorproducto();
        $proveedro_producto->nombre = $ltsproductos->nombre;
        $proveedro_producto->categoria = $ltsproductos->id_categoria;
        $proveedro_producto->unidad_medida = $ltsproductos->id_unidad_medida;
        $proveedro_producto->costo = $request->post('costo');
        $proveedro_producto->comentarios = $request->post('comentario');
        $proveedro_producto->descripcion = $ltsproductos->descripcion;
        $proveedro_producto->moneda = $request->post('moneda');
        $proveedro_producto->producto_id = $idproducto;
        $proveedro_producto->provvedor_id = $idproveedor;
        $proveedro_producto->save();


        }

    

        return view('proveedores/proveedores_productos', compact('varpantallas', 'varsubmenus', 'varlistausers','productos','idproveedor' ));

        
    }

    public function EditarProductoProveedor(Request $request)
    {

        $varpantallas = $this->Traermenuenc();
        $varsubmenus = $this->Traermenudet();
        $varlistausers = $this->obtenerusuarios();
        $idproveedor = request('id');

        $monedas = DB::select("SELECT * FROM `tblmonedas`");
        $medidas = DB::select("SELECT * FROM `tblunidadesmedida`");
        $categoriasproductos = DB::select("select * from tblcategoria_producto;");  

        $producto = DB::select("SELECT pp.id as id, pp.nombre, cp.nombre as categoria, cp.id as idcat, um.nombre as unidad_medida, um.id as umid, pp.costo as costo, pp.descripcion, m.nombre as moneda, m.abreviacion as abrevia, m.id as idm  from tbl_proveedor_producto pp 
  join tblcategoria_producto cp on pp.categoria = cp.id 
  join  tblunidadesmedida um on pp.unidad_medida = um.id
join tblmonedas m on pp.moneda = m.id
  where pp.id = ?;",[$idproveedor]);


        return view('proveedores/edit_producto_proveedor', compact('varpantallas', 'varsubmenus', 'varlistausers', 'producto','idproveedor','monedas','medidas','categoriasproductos'));
        

        try
        {
   
    } catch (\Illuminate\Database\QueryException $ex) 
    {
        Log::info($ex->getMessage());
        return back()->with("warningBD", "no guardado correctamente");
    }
    }

    public function updateprod_prove(Request $request, $id)
    {
      
        $varpantallas = $this->Traermenuenc();
        $varsubmenus = $this->Traermenudet();
        $varlistausers = $this->obtenerusuarios();

        $nombre = $request->post('nombre');
        $categoria = $request->post('categoria');
        $costo = $request->post('costo');
        $medida = $request->post('medida');
        $moneda = $request->post('moneda');
        $descripcion =$request->post('descripcion');
        $comentarios =$request->post('comentarios');

        $proveedro_producto = Proveedorproducto::find($id);
        $proveedro_producto->nombre = $nombre; 
        $proveedro_producto->categoria = $categoria;
        $proveedro_producto->unidad_medida = $medida;
        $proveedro_producto->costo = $costo ;
        $proveedro_producto->comentarios = $comentarios;
        $proveedro_producto->descripcion = $descripcion;
        $proveedro_producto->$moneda;
        $proveedro_producto->save();

        $proveedores = DB::select("SELECT * FROM tblprovedores where id = ?;",[$id]);
        $proveedores = DB::select("SELECT * FROM tblcategoria_producto where id = ?",[$categoria]);
        $idproveedor = request('id');

        $monedas = DB::select("SELECT * FROM `tblmonedas`");
        $medidas = DB::select("SELECT * FROM `tblunidadesmedida`");
        $categoriasproductos = DB::select("select * from tblcategoria_producto;");  

        $producto = DB::select("SELECT pp.id as id, pp.nombre, cp.nombre as categoria, cp.id as idcat, um.nombre as unidad_medida, um.id as umid, pp.costo as costo, pp.descripcion, m.nombre as moneda, m.abreviacion as abrevia, m.id as idm  from tbl_proveedor_producto pp 
  join tblcategoria_producto cp on pp.categoria = cp.id 
  join  tblunidadesmedida um on pp.unidad_medida = um.id
join tblmonedas m on pp.moneda = m.id
  where pp.id = ?;",[$idproveedor]);

        return view('proveedores/edit_producto_proveedor', compact('varpantallas', 'varsubmenus', 'varlistausers', 'proveedores', 'producto','idproveedor','monedas','medidas','categoriasproductos'));

    }

    /**
     * Insertar nueva persona de atención
     */
    public function insertarPersonaAtencion(Request $request)
    {
        try {
            $request->validate([
                'id_proveedor' => 'required|integer|exists:tblprovedores,id',
                'primer_nombre' => 'required|string|max:50',
                'segundo_nombre' => 'nullable|string|max:50',
                'apellido_paterno' => 'required|string|max:50',
                'apellido_materno' => 'nullable|string|max:50',
                'puesto' => 'required|string|max:100',
                'telefono' => 'nullable|string|max:20',
                'correo' => 'nullable|email|max:150',
                'estado' => 'nullable|in:A,I',
            ]);

            $personaAtencion = new \App\Models\ProveedoresAtencion();
            $personaAtencion->id_proveedor = $request->id_proveedor;
            $personaAtencion->primer_nombre = strtoupper($request->primer_nombre);
            $personaAtencion->segundo_nombre = $request->segundo_nombre ? strtoupper($request->segundo_nombre) : null;
            $personaAtencion->apellido_paterno = strtoupper($request->apellido_paterno);
            $personaAtencion->apellido_materno = $request->apellido_materno ? strtoupper($request->apellido_materno) : null;
            $personaAtencion->puesto = strtoupper($request->puesto);
            $personaAtencion->telefono = $request->filled('telefono') ? trim($request->telefono) : null;
            $personaAtencion->correo = $request->filled('correo') ? strtolower(trim($request->correo)) : null;
            $personaAtencion->estado = in_array($request->estado, ['A', 'I'], true) ? $request->estado : 'A';
            $personaAtencion->save();

            return redirect()->back()->with('success', 'Persona de atención agregada correctamente');
            
        } catch (\Illuminate\Database\QueryException $ex) {
            Log::error('Error al insertar persona de atención: ' . $ex->getMessage());
            return redirect()->back()->with('warningBD', 'Error al guardar la persona de atención');
        } catch (\Exception $e) {
            Log::error('Error inesperado al insertar persona de atención: ' . $e->getMessage());
            return redirect()->back()->with('warningBD', 'Error inesperado al guardar la persona de atención');
        }
    }

    /**
     * Actualizar persona de atención existente
     */
    public function actualizarPersonaAtencion(Request $request, $id)
    {
        try {
            $request->validate([
                'primer_nombre' => 'required|string|max:50',
                'segundo_nombre' => 'nullable|string|max:50',
                'apellido_paterno' => 'required|string|max:50',
                'apellido_materno' => 'nullable|string|max:50',
                'puesto' => 'required|string|max:100',
                'telefono' => 'nullable|string|max:20',
                'correo' => 'nullable|email|max:150',
                'estado' => 'nullable|in:A,I',
            ]);

            $personaAtencion = \App\Models\ProveedoresAtencion::findOrFail($id);
            $personaAtencion->primer_nombre = strtoupper($request->primer_nombre);
            $personaAtencion->segundo_nombre = $request->segundo_nombre ? strtoupper($request->segundo_nombre) : null;
            $personaAtencion->apellido_paterno = strtoupper($request->apellido_paterno);
            $personaAtencion->apellido_materno = $request->apellido_materno ? strtoupper($request->apellido_materno) : null;
            $personaAtencion->puesto = strtoupper($request->puesto);
            $personaAtencion->telefono = $request->filled('telefono') ? trim($request->telefono) : null;
            $personaAtencion->correo = $request->filled('correo') ? strtolower(trim($request->correo)) : null;
            if ($request->filled('estado')) {
                $personaAtencion->estado = $request->estado;
            }
            $personaAtencion->save();

            return response()->json(['success' => true, 'message' => 'Persona de atención actualizada correctamente']);
            
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['success' => false, 'message' => 'Error de validación', 'errors' => $e->errors()], 422);
        } catch (\Illuminate\Database\QueryException $ex) {
            Log::error('Error al actualizar persona de atención: ' . $ex->getMessage());
            return response()->json(['success' => false, 'message' => 'Error al actualizar la persona de atención'], 500);
        } catch (\Exception $e) {
            Log::error('Error inesperado al actualizar persona de atención: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Error inesperado al actualizar la persona de atención'], 500);
        }
    }

    /**
     * Activar / inactivar solo la persona de atención (no afecta al proveedor).
     */
    public function cambiarEstadoPersonaAtencion($id)
    {
        try {
            $personaAtencion = \App\Models\ProveedoresAtencion::findOrFail($id);
            // Únicamente cambia el estado de la persona en tblproveedores_atencion.
            $personaAtencion->estado = strtoupper((string) ($personaAtencion->estado ?? 'A')) === 'A' ? 'I' : 'A';
            $personaAtencion->save();

            $etiqueta = $personaAtencion->estado === 'A' ? 'activada' : 'inactivada';

            return response()->json([
                'success' => true,
                'message' => "Persona de atención {$etiqueta} correctamente",
                'estado' => $personaAtencion->estado,
            ]);
        } catch (\Illuminate\Database\QueryException $ex) {
            Log::error('Error al cambiar estado de persona de atención: ' . $ex->getMessage());
            return response()->json(['success' => false, 'message' => 'Error al cambiar el estado de la persona'], 500);
        } catch (\Exception $e) {
            Log::error('Error inesperado al cambiar estado de persona de atención: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Error inesperado al cambiar el estado de la persona'], 500);
        }
    }

    /**
     * Eliminar persona de atención
     */
    public function eliminarPersonaAtencion($id)
    {
        try {
            $personaAtencion = \App\Models\ProveedoresAtencion::findOrFail($id);
            $personaAtencion->delete();

            return response()->json(['success' => true, 'message' => 'Persona de atención eliminada correctamente']);
            
        } catch (\Illuminate\Database\QueryException $ex) {
            Log::error('Error al eliminar persona de atención: ' . $ex->getMessage());
            return response()->json(['success' => false, 'message' => 'Error al eliminar la persona de atención'], 500);
        } catch (\Exception $e) {
            Log::error('Error inesperado al eliminar persona de atención: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Error inesperado al eliminar la persona de atención'], 500);
        }
    }

    public function agregarCategoria(Request $request)
    {
        $nombre = mb_substr(trim((string) $request->input('nombre', '')), 0, 120);
        if ($nombre === '') {
            return response()->json(['ok' => false, 'message' => 'Escribe la categoría.'], 422);
        }

        $existe = DB::table('tblcategoria_proveedor')
            ->whereRaw('UPPER(nombre) = ?', [mb_strtoupper($nombre)])
            ->first();
        if ($existe) {
            return response()->json(['ok' => true, 'id' => (int) $existe->id, 'nombre' => $existe->nombre]);
        }

        $id = DB::table('tblcategoria_proveedor')->insertGetId(['nombre' => $nombre]);

        return response()->json(['ok' => true, 'id' => (int) $id, 'nombre' => $nombre]);
    }

    private function categoriasProveedor()
    {
        return DB::table('tblcategoria_proveedor')->orderBy('nombre')->get();
    }

    private function resolverCategoria(Request $request): ?int
    {
        $nueva = trim((string) $request->input('categoria_nueva', ''));
        if ($nueva !== '') {
            $nueva = mb_substr($nueva, 0, 120);
            $existe = DB::table('tblcategoria_proveedor')
                ->whereRaw('UPPER(nombre) = ?', [mb_strtoupper($nueva)])
                ->first();
            if ($existe) {
                return (int) $existe->id;
            }

            return (int) DB::table('tblcategoria_proveedor')->insertGetId([
                'nombre' => $nueva,
            ]);
        }

        $id = (int) $request->input('categoria_id', 0);
        if ($id > 0 && DB::table('tblcategoria_proveedor')->where('id', $id)->exists()) {
            return $id;
        }

        return null;
    }

    private function alertasDocumentos()
    {
        // Excluye documentos marcados como contrato: esa fecha sale de Editar (contrato_fin).
        $tipoContratoIds = DB::table('tbl_prov_doc_tipos')
            ->where('es_contrato', 1)
            ->pluck('id')
            ->all();

        $q = DB::table('tblproveedor_documentos as d')
            ->join('tblprovedores as p', 'p.id', '=', 'd.proveedor_id')
            ->whereNotNull('d.vigencia')
            ->whereDate('d.vigencia', '<=', Carbon::today()->addDays(30)->toDateString());

        if ($tipoContratoIds) {
            $q->where(function ($w) use ($tipoContratoIds) {
                $w->whereNull('d.tipo_id')
                    ->orWhereNotIn('d.tipo_id', $tipoContratoIds);
            });
        }

        $q->whereRaw("LOWER(d.nombre) NOT LIKE '%contrato%'");

        return $q->orderBy('d.vigencia')
            ->limit(20)
            ->get(['p.id as proveedor_id', 'p.nombre as proveedor', 'd.nombre', 'd.vigencia']);
    }

    private function alertasContratos()
    {
        return DB::table('tblprovedores')
            ->whereNotNull('contrato_fin')
            ->whereDate('contrato_fin', '<=', Carbon::today()->addDays(30)->toDateString())
            ->orderBy('contrato_fin')
            ->limit(20)
            ->get(['id', 'nombre', 'contrato_fin']);
    }

    private function guardarDocumentosYAcciones(Request $request, int $proveedorId): void
    {
        $eliminar = array_filter(array_map('intval', (array) $request->input('documentos_eliminar', [])));
        if ($eliminar) {
            $viejos = DB::table('tblproveedor_documentos')
                ->where('proveedor_id', $proveedorId)
                ->whereIn('id', $eliminar)
                ->get();
            foreach ($viejos as $viejo) {
                if (! empty($viejo->archivo)) {
                    $ruta = public_path($viejo->archivo);
                    if (is_file($ruta)) {
                        @unlink($ruta);
                    }
                }
            }
            DB::table('tblproveedor_documentos')
                ->where('proveedor_id', $proveedorId)
                ->whereIn('id', $eliminar)
                ->delete();
        }

        $nombreDoc = trim((string) $request->input('documento_nombre', ''));
        if ($nombreDoc !== '') {
            $archivo = null;
            if ($request->hasFile('documento_archivo') && $request->file('documento_archivo')->isValid()) {
                $archivo = $this->guardarArchivoProveedor($request->file('documento_archivo'), $proveedorId, 'documento');
            }
            DB::table('tblproveedor_documentos')->insert([
                'proveedor_id' => $proveedorId,
                'nombre' => mb_substr($nombreDoc, 0, 150),
                'vigencia' => $request->filled('documento_vigencia') ? $request->input('documento_vigencia') : null,
                'archivo' => $archivo,
            ]);
        }

        $cerrar = array_filter(array_map('intval', (array) $request->input('acciones_cerrar', [])));
        if ($cerrar) {
            DB::table('tblproveedor_acciones')
                ->where('proveedor_id', $proveedorId)
                ->whereIn('id', $cerrar)
                ->update(['cerrada' => 1]);
        }

        $descripcion = trim((string) $request->input('accion_descripcion', ''));
        if ($descripcion !== '') {
            DB::table('tblproveedor_acciones')->insert([
                'proveedor_id' => $proveedorId,
                'descripcion' => mb_substr($descripcion, 0, 500),
                'fecha' => $request->filled('accion_fecha') ? $request->input('accion_fecha') : Carbon::today()->toDateString(),
                'cerrada' => 0,
            ]);
        }
    }

    private function guardarArchivoProveedor($archivo, int $id, string $prefijo): ?string
    {
        $ext = strtolower($archivo->getClientOriginalExtension() ?: '');
        if (! in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true)) {
            return null;
        }

        $dir = public_path('archivos/proveedores/'.$id);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $nombre = $prefijo.'_'.date('YmdHis').'.'.$ext;
        $archivo->move($dir, $nombre);

        return 'archivos/proveedores/'.$id.'/'.$nombre;
    }

    private function celdaEstadoProveedor(string $estado): string
    {
        if ($estado === 'A') {
            return '<span class="badge badge-success fw-normal fs-9"> Activo</span>';
        }
        if ($estado === 'C') {
            return '<span class="badge badge-secondary fw-normal fs-9"> Cancelado</span>';
        }
        if ($estado === 'I') {
            return '<span class="badge badge-danger fw-normal fs-9"> Inactivo</span>';
        }

        return '';
    }

    private function celdaHomologacionProveedor(object $proveedor): string
    {
        $homologacion = HomologacionProveedor::normalizar($proveedor->homologacion ?? '');
        if (in_array($homologacion, ['suspendido', 'bloqueado'], true)) {
            $clase = 'bg-danger';
        } elseif ($homologacion === 'condicionado') {
            $clase = 'bg-warning text-dark';
        } elseif ($homologacion === 'aprobado') {
            $clase = 'bg-success';
        } else {
            $clase = 'bg-secondary';
        }

        $html = '<div class="homologacion-badges">'
            .'<span class="badge '.$clase.'">'.e(HomologacionProveedor::etiqueta($homologacion)).'</span>';
        if (! empty($proveedor->preferido)) {
            $html .= '<span class="badge homologacion-preferido">Preferido</span>';
        }

        return $html.'</div>';
    }

    private function celdaDocumentacionProveedor(?array $docEst): string
    {
        if (! $docEst) {
            return '—';
        }

        $titulo = ! empty($docEst['faltantes'])
            ? 'Faltan: '.implode(', ', $docEst['faltantes'])
            : (string) $docEst['etiqueta'];

        return '<span class="badge '.e($docEst['clase']).'" title="'.e($titulo).'">'.e($docEst['etiqueta']).'</span>';
    }

    private function celdaContratoProveedor(?array $docEst): string
    {
        if ($docEst && ! empty($docEst['contrato_fin'])) {
            $fin = Carbon::parse($docEst['contrato_fin']);
            if ($docEst['contrato_estado'] === 'vencido') {
                $clase = 'bg-danger';
            } elseif ($docEst['contrato_estado'] === 'por_vencer') {
                $clase = 'bg-warning text-dark';
            } else {
                $clase = 'bg-success';
            }

            return '<span class="badge '.$clase.'">'.$fin->format('d/m/Y').'</span>';
        }

        return '<span class="badge bg-secondary">Sin fecha</span>';
    }

    private function celdaModoPagoProveedor(object $proveedor): string
    {
        if ($proveedor->modo_pago === 'credito') {
            return '<div class="modo-pago-celda">'
                .'<span class="badge bg-warning text-dark">Crédito</span>'
                .'<span class="modo-pago-dias">'.e($proveedor->dias_credito).' días</span>'
                .'</div>';
        }

        return '<span class="badge bg-success">Contado</span>';
    }

    private function celdaHerramientasProveedor(object $proveedor): string
    {
        $id = (int) $proveedor->id;
        $nombre = e($proveedor->nombre);
        $documentos = e(route('proveedores.documentos', $id));

        return '<a href="/editar_proveedor/'.$id.'" class="btn btn-primary" title="Editar proveedor">'
            .'<i class="fa-solid fa-pen fs-8"></i></a> '
            .'<a href="'.$documentos.'" class="btn btn-warning" title="Ver documentos">'
            .'<i class="fa-solid fa-file-lines fs-8"></i></a> '
            .'<button type="button" class="btn btn-baseColor js-personas-proveedor" data-id="'.$id.'" data-nombre="'.$nombre.'" title="Ver personas de atención">'
            .'<i class="fa-solid fa-users fs-8"></i></button> '
            .'<a href="/ProductosProveedor/'.$id.'" class="btn btn-success" title="Productos del proveedor">'
            .'<i class="fa-solid fa-bag-shopping fs-8"></i></a> '
            .'<button type="button" class="btn btn-danger js-eliminar-proveedor" data-id="'.$id.'" title="Eliminar proveedor">'
            .'<i class="fa-solid fa-trash fs-8"></i></button>';
    }

}
