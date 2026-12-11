<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Traits\ProductosTraits;
use App\Traits\MenuTrait;
use App\Traits\ProveedoresTraits;
use Carbon\Carbon;
use App\Traits\SistemasTraits;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class ProductosController extends Controller
{

    use MenuTrait;
    use ProductosTraits;
    use ProveedoresTraits;
    use SistemasTraits;

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function productos()
    {
        $varpantallas =  $this->Traermenuenc();
        $varsubmenus =   $this->Traermenudet();
        $permisos1 = $this->forpermisos('crear_product');

        return view('Productos.productos', compact('varpantallas', 'varsubmenus', 'permisos1'));
    }

    public function productosDatos(Request $request): JsonResponse
    {
        $query = DB::table('tblproductos as a')
            ->join('tblcategoria_producto as b', 'a.id_categoria', '=', 'b.id')
            ->leftJoin('tblprovedores as c', 'c.id', '=', 'a.id_proveedor')
            ->join('tblunidadesmedida as d', 'd.id', '=', 'a.id_unidad_medida');

        $recordsTotal = (clone $query)->count();

        $search = trim((string) $request->input('search.value', ''));
        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($q) use ($like) {
                $q->where('a.sku', 'like', $like)
                    ->orWhere('a.codigo_barras', 'like', $like)
                    ->orWhere('a.nombre', 'like', $like)
                    ->orWhere('a.descripcion', 'like', $like)
                    ->orWhere('b.nombre', 'like', $like)
                    ->orWhere('d.nombre', 'like', $like)
                    ->orWhere('c.nombre', 'like', $like);
            });
        }

        $recordsFiltered = (clone $query)->count();

        $columnas = [
            2 => 'a.sku',
            3 => 'a.codigo_barras',
            4 => 'a.nombre',
            5 => 'a.descripcion',
            6 => 'b.nombre',
            7 => 'd.nombre',
            8 => 'c.nombre',
            9 => 'a.precio_unitario',
            10 => 'a.costo_compra',
            11 => 'a.costo_venta',
            12 => 'a.minima_existencia',
            13 => 'a.maxima_existencia',
            14 => 'a.fecha_ultima_entrada',
            15 => 'a.fecha_ultima_salida',
        ];
        $indice = (int) $request->input('order.0.column', 4);
        $direccion = $request->input('order.0.dir') === 'desc' ? 'desc' : 'asc';
        $orderBy = $columnas[$indice] ?? 'a.nombre';

        $start = max(0, (int) $request->input('start', 0));
        $length = (int) $request->input('length', 25);
        if ($length < 1) {
            $length = 25;
        }
        $length = min($length, 100);

        $filas = $query->select([
            'a.id as idproducto',
            'a.sku',
            'a.codigo_barras',
            'a.nombre',
            'a.descripcion',
            'b.nombre as nombrecate',
            'd.nombre as unidadmedida',
            'c.nombre as provedor',
            'a.precio_unitario',
            'a.costo_compra',
            'a.costo_venta',
            'a.minima_existencia',
            'a.maxima_existencia',
            'a.fecha_ultima_entrada',
            'a.fecha_ultima_salida',
            'a.ruta_img1',
        ])->orderBy($orderBy, $direccion)
            ->offset($start)
            ->limit($length)
            ->get();

        $puedeEditar = $this->forpermisos('edit_product') === 'edit_product';
        $data = $filas->map(function ($pro) use ($puedeEditar) {
            return [
                'herramientas' => $this->celdaHerramientaProducto($pro, $puedeEditar),
                'imagen' => $this->celdaImagenProducto($pro),
                'sku' => e($pro->sku),
                'codigo_barras' => e($pro->codigo_barras),
                'nombre' => '<span class="prod-nombre">'.e($pro->nombre).'</span>',
                'descripcion' => $this->celdaDescripcionProducto($pro->descripcion),
                'categoria' => '<span class="badge badge-secondary fw-normal fs-9">'.e($pro->nombrecate).'</span>',
                'unidad' => e($pro->unidadmedida),
                'proveedor' => $pro->provedor
                    ? e($pro->provedor)
                    : '<span class="text-muted">Sin recomendación</span>',
                'precio_unitario' => '$ '.number_format((float) $pro->precio_unitario, 2),
                'costo_compra' => '$ '.number_format((float) $pro->costo_compra, 2),
                'costo_venta' => '$ '.number_format((float) $pro->costo_venta, 2),
                'minima_existencia' => e($pro->minima_existencia),
                'maxima_existencia' => e($pro->maxima_existencia),
                'fecha_ultima_entrada' => $this->fechaProducto($pro->fecha_ultima_entrada),
                'fecha_ultima_salida' => $this->fechaProducto($pro->fecha_ultima_salida),
            ];
        })->values();

        return response()->json([
            'draw' => (int) $request->input('draw'),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }

    public function pinsertaroductos()
    {

        $varpantallas =  $this->Traermenuenc();
        $varsubmenus =   $this->Traermenudet();
        $Listacategoriaproductos = $this->Listacategoriaproductos();
        $Listadounidadesmedida = $this->Listadounidadesmedida();
        $listadoprovedores = $this->Listadoproveedores();

        return view('Productos.nuevoproducto',compact('varpantallas','varsubmenus','Listacategoriaproductos','Listadounidadesmedida','listadoprovedores'));
    }

    /**
     * Alta rápida de categoría de producto (AJAX desde nuevo producto).
     */
    public function storeCategoriaProducto(Request $request): JsonResponse
    {
        $request->validate([
            'nombre' => ['required', 'string', 'max:200'],
        ]);
        $nombre = mb_strtoupper(trim($request->input('nombre')), 'UTF-8');
        try {
            $res = $this->insertarCategoriaProducto($nombre);
            $id = $res['id'];
            if ($id < 1) {
                return response()->json([
                    'message' => 'No se pudo registrar la categoría.',
                ], 422);
            }

            return response()->json([
                'message' => $res['creado'] ? 'Categoría registrada.' : 'Esa categoría ya existía; se seleccionó en la lista.',
                'id' => $id,
                'nombre' => $nombre,
                'creado' => $res['creado'],
            ], $res['creado'] ? 201 : 200);
        } catch (\Throwable $e) {
            \Log::error('storeCategoriaProducto: '.$e->getMessage());

            return response()->json([
                'message' => 'No se pudo guardar la categoría en base de datos.',
            ], 500);
        }
    }

    public function minsertapro(Request $request)
    {
        $descripcion = $this->validarDescripcionProducto($request);

        $date = Carbon::now();
        $fecha = $date->format('Y-m-d');
        $piezasxunio = 0;

        if($request->get('piezasxuni')=='')
        {
            $piezasxunio = 0;
        }
        else
        {
            $piezasxunio= $request->get('piezasxuni');
        }

        $validasku =$this->validasku($request->get('sku'));
        $Nombrefoto1 = 'F1'.$request->get('sku');
        $Nombrefoto2 = 'F2'.$request->get('sku');
        $Nombrefoto3 = 'F3'.$request->get('sku');
        $nombrecarpeta = $request->get('sku');
        

        $Guardarimgperfil1 = $this->Guardarimgproductos('ruta_img1',$nombrecarpeta,$Nombrefoto1,$request);
        $Guardarimgperfil2 = $this->Guardarimgproductos('ruta_img2',$nombrecarpeta,$Nombrefoto2,$request);
        $Guardarimgperfil3 = $this->Guardarimgproductos('ruta_img3',$nombrecarpeta,$Nombrefoto3,$request);



        if($validasku > 0)
        {
            return back()->with("Errorskuocodb","no guardado correctamente"); 
        }
    

        $insertarproducto = $this->Insertaprodcuto('Inserta', 0,
        $descripcion,
        $this->textoProducto($request->get('sku')),
        $this->textoProducto($request->get('codigo_barras')),
        $this->decimalProducto($request->get('precio_unitario')),
        $this->textoProducto($request->get('nombre')),
        $this->enteroProducto($request->get('id_categoria')),
        $this->enteroProducto($request->get('id_unidad_medida')),
        $this->enteroProducto($request->get('id_proveedor')),
        $this->decimalProducto($request->get('costo_compra')),
        $this->decimalProducto($request->get('costo_venta')),
        $this->decimalProducto($request->get('minima_existencia')),
        $this->decimalProducto($request->get('maxima_existencia')),
        $fecha,
        $Guardarimgperfil1,
        $Guardarimgperfil2,
        $Guardarimgperfil2,
        $this->enteroProducto($piezasxunio));

        if($insertarproducto > 0)
        {
            return redirect()->route('productos')->with("exito","realizado correctamente");
        }
        else
        {
            return back()->with("error","no guardado correctamente"); 
        }
    }

    public function pactualizaprod(Request $request,int $id)
    {
        $varpantallas =  $this->Traermenuenc();
        $varsubmenus =   $this->Traermenudet();
        $Listacategoriaproductos = $this->Listacategoriaproductos();
        $Listadounidadesmedida = $this->Listadounidadesmedida();
        $listadoprovedores = $this->Listadoproveedores();
        $Listadoproductosxid = $this->Listadoproductosxid($id);
        

        return view('Productos.actualizaproducto',compact('varpantallas','varsubmenus','Listacategoriaproductos','Listadounidadesmedida','listadoprovedores','Listadoproductosxid'));

    }


    public function mactualizaprod(Request $request)
    {
        $descripcion = $this->validarDescripcionProducto($request);

        $idp =$request->get('id');
        $listadopid = $this->Listadoproductosxid($idp);
        $acfoto1 ="";
        $acfoto2 ="";
        $acfoto3 ="";

        foreach($listadopid as $lts)
        {
            if(is_null($lts->ruta_img1))
            {
                $acfoto1 = "null";
            }else{
                $acfoto1 = $lts->ruta_img1;
            }

            if(is_null($lts->ruta_img2))
            {
                $acfoto2 = "null";
            }else{
                $acfoto2 = $lts->ruta_img2;
            }

            if(is_null($lts->ruta_img3))
            {
                $acfoto3 = "null";
            }else{
                $acfoto3 = $lts->ruta_img3;
            }
        }

        // return $acfoto1.$acfoto2.$acfoto3;

        // $Nombrefoto1 = 'F1'.$request->get('sku');
        // $Nombrefoto2 = 'F2'.$request->get('sku');
        // $Nombrefoto3 = 'F3'.$request->get('sku');
        $piezasxunio = 0;

        if($request->get('piezasxuni')=='')
        {
            $piezasxunio = 0;
        }
        else
        {
            $piezasxunio= $request->get('piezasxuni');
        }


        $nombrecarpeta = $request->get('sku');

        $img1old = $_FILES["ruta_img1"];
        $img1old2 = $_FILES["ruta_img2"];
        $img1old3 = $_FILES["ruta_img3"];


        if($request->hasFile("ruta_img1"))
        {
            $Nombrefoto1 = 'F1'.$request->get('sku');
            $Guardarimgperfil1 = $this->Guardarimgproductos('ruta_img1',$nombrecarpeta,$Nombrefoto1,$request);
           
        }
        else
        {
            $Guardarimgperfil1 =$acfoto1;
        }



        if($request->hasFile("ruta_img2"))
        {
            $Nombrefoto2 = 'F2'.$request->get('sku');
            $Guardarimgperfil2 = $this->Guardarimgproductos('ruta_img2',$nombrecarpeta,$Nombrefoto2,$request);
        }
           
     
        else
        {

            $Guardarimgperfil2 =$acfoto2;
        }

            



        if($request->hasFile("ruta_img3"))
        {
            $Nombrefoto3 = 'F3'.$request->get('sku');
            $Guardarimgperfil3 = $this->Guardarimgproductos('ruta_img3',$nombrecarpeta,$Nombrefoto3,$request);
            
        }
        else
        {
            $Guardarimgperfil3 = $acfoto3;
        }

  

        $id = $this->enteroProducto($request->get('id'));
        $insertarproducto = $this->Insertaprodcuto('Actualiza', $id,
        $descripcion,
        $this->textoProducto($request->get('sku')),
        $this->textoProducto($request->get('codigo_barras')),
        $this->decimalProducto($request->get('precio_unitario')),
        $this->textoProducto($request->get('nombre')),
        $this->enteroProducto($request->get('id_categoria')),
        $this->enteroProducto($request->get('id_unidad_medida')),
        $this->enteroProducto($request->get('id_proveedor')),
        $this->decimalProducto($request->get('costo_compra')),
        $this->decimalProducto($request->get('costo_venta')),
        $this->decimalProducto($request->get('minima_existencia')),
        $this->decimalProducto($request->get('maxima_existencia')),
        $this->textoProducto($request->get('fecha_entrada')),
        $Guardarimgperfil1,
        $Guardarimgperfil2,
        $Guardarimgperfil3,
        $this->enteroProducto($piezasxunio));

        if($insertarproducto > 0)
        {
            return redirect()->route('productos')->with("exito","realizado correctamente");
        }
        else
        {
            return back()->with("error","no guardado correctamente"); 
        }
    }

    private function celdaHerramientaProducto(object $pro, bool $puedeEditar): string
    {
        if (! $puedeEditar) {
            return '<button class="btn btn-primary" type="button" disabled><i class="fa-solid fa-pen fs-8"></i></button>';
        }

        $url = url('/pactualizaprod/'.(int) $pro->idproducto);

        return '<a class="btn btn-primary" href="'.e($url).'"><i class="fa-solid fa-pen fs-8"></i></a>';
    }

    private function celdaImagenProducto(object $pro): string
    {
        $src = asset('Images/Productos/producto.jpg');
        if (! empty($pro->ruta_img1)) {
            $src = asset('Images/Productos/'.$pro->sku.'/'.$pro->ruta_img1);
        }

        return '<img src="'.e($src).'" class="rounded-3 shadow" style="height:50px;width:50px;object-fit:cover;" alt="Producto" loading="lazy">';
    }

    private function celdaDescripcionProducto(?string $texto): string
    {
        $texto = trim((string) $texto);
        if ($texto === '') {
            return '<span class="text-muted">—</span>';
        }

        $safe = e($texto);

        return '<button type="button" class="btn btn-outline-secondary btn-sm js-prod-texto" title="Ver descripción" data-titulo="Descripción" data-texto="'.$safe.'"><i class="fa-solid fa-eye"></i><span class="visually-hidden">'.$safe.'</span></button>';
    }

    private function fechaProducto(mixed $valor): string
    {
        if ($valor === null || $valor === '' || $valor === '0000-00-00' || $valor === '0000-00-00 00:00:00') {
            return '—';
        }

        try {
            return Carbon::parse($valor)->format('d/m/Y');
        } catch (\Throwable $e) {
            return '—';
        }
    }

    private function validarDescripcionProducto(Request $request): string
    {
        $validated = $request->validate([
            'descripcion' => ['required', 'string', 'min:3', 'max:100'],
        ], [
            'descripcion.required' => 'La descripción es obligatoria.',
            'descripcion.string' => 'La descripción debe ser texto.',
            'descripcion.min' => 'La descripción debe tener al menos 3 caracteres.',
            'descripcion.max' => 'La descripción no puede exceder 100 caracteres.',
        ]);

        return trim($validated['descripcion']);
    }

    private function enteroProducto(mixed $valor): int
    {
        if ($valor === null || $valor === '') {
            return 0;
        }

        return (int) $valor;
    }

    private function decimalProducto(mixed $valor): float
    {
        if ($valor === null || $valor === '') {
            return 0.0;
        }

        return (float) $valor;
    }

    private function textoProducto(mixed $valor): string
    {
        return trim((string) ($valor ?? ''));
    }
}
