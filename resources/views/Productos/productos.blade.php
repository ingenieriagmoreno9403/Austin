@extends('layouts.app')
@section('content')
<link href="{{ asset('css/vistas.css') }}" rel="stylesheet">
<style>
    #tablaProductos td.prod-nombre {
        white-space: normal !important;
        word-break: break-word;
        min-width: 16rem;
        max-width: 28rem;
        line-height: 1.35;
    }
    #tablaProductos .prod-nombre {
        white-space: normal;
    }
    #tablaProductos td.prod-desc {
        width: 1%;
        white-space: nowrap;
        text-align: center;
    }
</style>

<div class="container-fluid format_page">
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center header">
                <div class="d-flex align-items-center">
                    <div class="header-icon me-3">
                        <i class="fas fa-boxes-stacked"></i>
                    </div>
                    <div>
                        <h2 class="mb-0 text-marino fw-bold">Catálogo de Productos</h2>
                        <p class="text-muted mb-0">Administración de productos</p>
                    </div>
                </div>
                <div class="header-actions d-flex flex-wrap align-items-center gap-2">
                    @if($permisos1 == "crear_product")
                        <a class="btn btn-baseColor" href="/pinsertaroductos">
                            <i class="fa-solid fa-plus"></i> Nuevo Producto
                        </a>
                    @else
                        <button class="btn btn-baseColor" disabled>
                            <i class="fa-solid fa-plus"></i> Nuevo Producto
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-3">
        <div class="table-responsive">
            <table class="table table-stripped table-hover display w-100" id="tablaProductos">
                <thead>
                    <tr>
                        <th class="text-truncate">Herramientas</th>
                        <th class="text-truncate">Imagen</th>
                        <th class="text-truncate">SKU</th>
                        <th class="text-truncate">Código de Barras</th>
                        <th class="text-truncate">Nombre</th>
                        <th class="text-truncate">Descripción</th>
                        <th class="text-truncate">Nombre Categoria</th>
                        <th class="text-truncate">Unidad de Medida</th>
                        <th class="text-truncate">Proveedor recomendado</th>
                        <th class="text-truncate">Costo Unitario</th>
                        <th class="text-truncate">Costo Compra</th>
                        <th class="text-truncate">Costo Publico</th>
                        <th class="text-truncate">Existencia Minima</th>
                        <th class="text-truncate">Existencia Maxima</th>
                        <th class="text-truncate">Fecha Ultima Entrada</th>
                        <th class="text-truncate">Fecha Ultima Salida</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="modalTextoProducto" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-body">
                <div class="row justify-content-center">
                    <div class="col-11">
                        <h6 class="text-dark mb-4" id="modalTextoProductoTitulo"></h6>
                        <p class="text-dark text-wrap fw-normal fs-8" id="modalTextoProductoCuerpo" style="text-align: justify!important"></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(function () {
    var tabla = $('#tablaProductos').DataTable({
        processing: true,
        serverSide: true,
        searchDelay: 400,
        responsive: true,
        scrollX: false,
        pageLength: 25,
        lengthMenu: [10, 25, 50, 100],
        order: [[4, 'asc']],
        ajax: {
            url: @json(route('productos.datos')),
            type: 'GET'
        },
        columns: [
            { data: 'herramientas', orderable: false, searchable: false },
            { data: 'imagen', orderable: false, searchable: false, className: 'text-center' },
            { data: 'sku', className: 'text-truncate' },
            { data: 'codigo_barras' },
            { data: 'nombre', className: 'prod-nombre' },
            { data: 'descripcion', className: 'prod-desc', orderable: false, searchable: false },
            { data: 'categoria' },
            { data: 'unidad' },
            { data: 'proveedor' },
            { data: 'precio_unitario' },
            { data: 'costo_compra' },
            { data: 'costo_venta' },
            { data: 'minima_existencia' },
            { data: 'maxima_existencia' },
            { data: 'fecha_ultima_entrada' },
            { data: 'fecha_ultima_salida' }
        ],
        layout: {
            topStart: {
                buttons: [
                    { extend: 'copy', text: '<i class="fa-regular fa-copy"></i>', titleAttr: 'Copiar', className: 'btn btn-tool-copy push' },
                    { extend: 'excel', text: '<i class="fa-regular fa-file-excel"></i>', titleAttr: 'Excel', className: 'btn btn-tool-excel push', exportOptions: { modifier: { page: 'current' } } },
                    { extend: 'pdf', text: '<i class="fa-regular fa-file-pdf"></i>', titleAttr: 'PDF', className: 'btn btn-tool-pdf push', exportOptions: { modifier: { page: 'current' } } },
                    { extend: 'print', text: '<i class="fa-solid fa-print"></i>', titleAttr: 'Imprimir', className: 'btn btn-tool-print push', exportOptions: { modifier: { page: 'current' } } },
                    { extend: 'colvis', text: '<i class="fa-solid fa-filter"></i>', titleAttr: 'Filtrar', className: 'btn btn-tool-colvis push' }
                ]
            }
        },
        language: {
            url: 'https://cdn.datatables.net/plug-ins/1.13.5/i18n/es-MX.json',
            processing: 'Cargando productos…',
            emptyTable: 'Sin registros disponibles'
        }
    });

    $('#tablaProductos').on('click', '.js-prod-texto', function () {
        $('#modalTextoProductoTitulo').text(this.dataset.titulo || '');
        $('#modalTextoProductoCuerpo').text(this.dataset.texto || '');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalTextoProducto')).show();
    });
});
</script>
@endsection






