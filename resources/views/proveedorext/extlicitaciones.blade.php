@extends('layouts.app')
@section('content')
    <link href="{{ asset('css/vistas.css') }}" rel="stylesheet">
    <style>
        .bg-purple {
            background-color: #6f42c1 !important;
        }
        .licitacion-filters {
            background: var(--table-soft, #f9fafb);
            border: 1px solid var(--table-border, #e5e7eb);
            margin-bottom: 0.85rem;
            padding: 0.55rem 0.75rem !important;
            border-radius: 14px !important;
            box-shadow: none;
        }
        .licitacion-filters form {
            gap: 0.35rem 0.65rem;
        }
        .licitacion-filters .filter-field {
            display: flex;
            align-items: center;
            gap: 0.35rem;
        }
        .licitacion-filters .form-label {
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--table-muted, #6b7280);
            margin-bottom: 0;
            white-space: nowrap;
        }
        .licitacion-filters .form-select-sm {
            min-height: 28px;
            height: 28px;
            font-size: 0.78rem;
            padding: 0.15rem 0.4rem;
            width: auto;
            min-width: 140px;
            background: #ffffff !important;
            border: 1px solid var(--table-border, #e5e7eb) !important;
            border-radius: 10px !important;
            color: var(--table-text, #111827) !important;
        }
        .licitacion-filters .btn-sm {
            min-height: 28px;
        }
        .ext-acc {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            flex-wrap: nowrap;
        }
        
        .btn-outline-purple {
            color: #6f42c1;
            border-color: #6f42c1;
        }
        
        .btn-outline-purple:hover, 
        .btn-outline-purple.active {
            color: #fff;
            background-color: #6f42c1;
            border-color: #6f42c1;
        }
    </style>

    @if ($mensaje = Session::get('success'))
        @php
            echo '<script language="JavaScript">
                ';
                echo
                    'Swal.fire({
                        title: "¡Operación exitosa!",
                        text: "Proceso realizado de forma correcta",
                        icon: "success",
                        timer: 2000,
                        showConfirmButton: false
                    });';
                echo '
            </script>';
        @endphp
    @elseif($mensaje = Session::get('Errorpermisos'))
        @php
            echo '<script language="JavaScript">
                ';
                echo
                    'Swal.fire({
                        title: "¡No se encontro el permiso para efectuar la accion!",
                        text: "Comunicate al area de sistemas para validar permisos",
                        icon: "warning",
                        timer: 5000,
                        showConfirmButton: false
                    });';
                echo '
            </script>';
        @endphp
    @elseif($mensaje = Session::get('errorFechas'))
        @php
            echo '<script language="JavaScript">
                ';
                echo
                    'Swal.fire({
                        title: "¡Estas fechas no son validas!",
                        text: "La fecha ya se encuentra en sistema",
                        icon: "warning",
                        timer: 5000,
                        showConfirmButton: false
                    });';
                echo '
            </script>';
        @endphp
    @elseif($mensaje = Session::get('warningBD'))
        @php
            echo '<script language="JavaScript">
                ';
                echo
                    'Swal.fire({
                        title: "¡Fallo la acción!",
                        text: "Contacte a un superior para ver el error",
                        icon: "warning",
                        timer: 4000,
                        showConfirmButton: false
                    });';
                echo '
            </script>';
        @endphp
    @endif

    <div class="container-fluid format_page">
        <div class="row mb-4">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center header flex-wrap gap-2">
                    <div class="d-flex align-items-center">
                        <div class="header-icon me-3">
                            <i class="fas fa-scale-balanced"></i>
                        </div>
                        <div>
                            <h2 class="mb-0 text-marino fw-bold">Mis licitaciones</h2>
                            <p class="text-muted mb-0">Gestiona tus licitaciones activas y enviadas.</p>
                        </div>
                    </div>
                    <div class="header-actions d-flex align-items-center gap-2">
                        <a href="{{ route('ext_documentos') }}" class="btn btn-outline-secondary">
                            <i class="fa-solid fa-file-lines"></i> Mis documentos
                        </a>
                    </div>
                </div>
            </div>
        </div>

        @php
            $pendientes = collect($licitaciones_prov)->where('estado_provext', '!=', 'Enviada')->count();
            $enviadas = collect($licitaciones_prov)->where('estado_provext', '=', 'Enviada')->count();
            $today = \Carbon\Carbon::now();
            $proximasVencer = collect($licitaciones_prov)
                ->where('estado_provext', '!=', 'Enviada')
                ->filter(function ($item) use ($today) {
                    $fechaLimite = \Carbon\Carbon::parse($item->fecha_limite);
                    $diff = $today->diffInDays($fechaLimite, false);
                    return $diff >= 0 && $diff <= 3;
                })
                ->count();
            $proveedorIdKpi = optional(collect($licitaciones_prov)->first())->proveedor_id ?? 0;
            $adjudicadas = collect($licitaciones_prov)
                ->where('proveedor_adjudicado_id', '=', $proveedorIdKpi)
                ->count();
            $conOC = 0;
            foreach ($licitaciones_prov as $item) {
                if ($item->proveedor_adjudicado_id == $proveedorIdKpi) {
                    $tieneOC = DB::table('tblordencompra_enc')
                        ->where('referencia_licitacion_id', $item->licitacion_id)
                        ->whereIn('estado', ['enviada', 'confirmada', 'en_proceso', 'completada', 'cerrada'])
                        ->exists();
                    if ($tieneOC) {
                        $conOC++;
                    }
                }
            }
        @endphp

        <div class="row g-3 compras-kpi-row">
            <div class="col-6 col-md">
                <div class="compras-kpi compras-kpi--warning">
                    <div class="compras-kpi__body">
                        <span class="compras-kpi__label">Pendientes</span>
                        <span class="compras-kpi__value">{{ $pendientes }}</span>
                    </div>
                    <div class="compras-kpi__icon" aria-hidden="true"><i class="fa-solid fa-clipboard-list"></i></div>
                </div>
            </div>
            <div class="col-6 col-md">
                <div class="compras-kpi compras-kpi--success">
                    <div class="compras-kpi__body">
                        <span class="compras-kpi__label">Enviadas</span>
                        <span class="compras-kpi__value">{{ $enviadas }}</span>
                    </div>
                    <div class="compras-kpi__icon" aria-hidden="true"><i class="fa-solid fa-paper-plane"></i></div>
                </div>
            </div>
            <div class="col-6 col-md">
                <div class="compras-kpi compras-kpi--danger">
                    <div class="compras-kpi__body">
                        <span class="compras-kpi__label">Por vencer</span>
                        <span class="compras-kpi__value">{{ $proximasVencer }}</span>
                    </div>
                    <div class="compras-kpi__icon" aria-hidden="true"><i class="fa-solid fa-hourglass-half"></i></div>
                </div>
            </div>
            <div class="col-6 col-md">
                <div class="compras-kpi compras-kpi--info">
                    <div class="compras-kpi__body">
                        <span class="compras-kpi__label">Adjudicadas</span>
                        <span class="compras-kpi__value">{{ $adjudicadas }}</span>
                    </div>
                    <div class="compras-kpi__icon" aria-hidden="true"><i class="fa-solid fa-trophy"></i></div>
                </div>
            </div>
            <div class="col-6 col-md">
                <div class="compras-kpi compras-kpi--secondary">
                    <div class="compras-kpi__body">
                        <span class="compras-kpi__label">Con OC</span>
                        <span class="compras-kpi__value">{{ $conOC }}</span>
                    </div>
                    <div class="compras-kpi__icon" aria-hidden="true"><i class="fa-solid fa-file-invoice-dollar"></i></div>
                </div>
            </div>
        </div>

        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-orange">Listado de licitaciones</h6>
            </div>
            <div class="card-body">
            <div class="table-responsive">
                <div class="filters licitacion-filters">
                    <form id="filtroLicitacionesProv" class="d-flex flex-wrap align-items-center" onsubmit="return false;">
                        <div class="filter-field">
                            <label class="form-label" for="filtroEstado">Estado</label>
                            <select class="form-select form-select-sm" id="filtroEstado" aria-label="Filtrar por estado">
                                <option value="all">Todas</option>
                                <option value="pendientes">Pendientes</option>
                                <option value="enviadas">Enviadas</option>
                                <option value="adjudicadas">Adjudicadas</option>
                                <option value="con_oc">Con OC</option>
                            </select>
                        </div>
                        <button type="button" class="btn btn-baseColor-light btn-sm flex-shrink-0" id="btnAplicarFiltros">
                            <i class="fa-solid fa-filter"></i> Filtrar
                        </button>
                        <button type="button" class="btn btn-outline-secondary btn-sm flex-shrink-0" id="btnLimpiarFiltros">
                            Limpiar
                        </button>
                    </form>
                </div>
                <table class="table table-striped table-hover display modern-table w-100" id="tableLicitacionesProv">
                    <thead>
                        <tr>
                            <th class="text-center">No.</th>
                            <th class="text-center">Nombre</th>
                            <th class="text-center">Fecha Inicio</th>
                            <th class="text-center">Fecha Límite</th>
                            <th class="text-center">Descripción</th>
                            <th class="text-center">Estado</th>
                            <th class="text-center">Progreso</th>
                            <th class="text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($licitaciones_prov as $licitacion)
                            @php
                                // Calcular días restantes
                                $fechaLimite = \Carbon\Carbon::parse($licitacion->fecha_limite);
                                $today = \Carbon\Carbon::now();
                                $diasRestantes = $today->diffInDays($fechaLimite, false)+1;
                                
                                // Determinar clase para el estado
                                $estadoClass = '';
                                $filterClass = '';
                                
                                // Verificar si tiene orden de compra asociada en estado "enviada" o posterior
                                $tieneOrdenCompra = DB::table('tblordencompra_enc')
                                    ->where('referencia_licitacion_id', $licitacion->licitacion_id)
                                    ->whereIn('estado', ['enviada', 'confirmada', 'en_proceso', 'completada', 'cerrada'])
                                    ->exists();
                                
                                // Verificar si está adjudicada a este proveedor
                                $esAdjudicada = ($licitacion->proveedor_adjudicado_id == $licitacion->proveedor_id);
                                
                                if ($esAdjudicada) {
                                    if ($tieneOrdenCompra) {
                                        $estadoClass = 'bg-purple text-white';
                                        $estado = 'Con OC Enviada';
                                        $filterClass = 'con_oc adjudicadas';
                                    } else {
                                        $estadoClass = 'bg-info text-white';
                                        $estado = 'Adjudicada';
                                        $filterClass = 'adjudicadas';
                                    }
                                } elseif ($licitacion->estado_provext == 'Enviada') {
                                    $estadoClass = 'bg-success text-white';
                                    $estado = 'Enviada';
                                    $filterClass = 'enviadas';
                                } elseif ($diasRestantes < 0) {
                                    $estadoClass = 'bg-danger text-white';
                                    $estado = 'Vencida';
                                    $filterClass = 'pendientes';
                                } elseif ($diasRestantes <= 3) {
                                    $estadoClass = 'bg-warning';
                                    $estado = 'Por Vencer';
                                    $filterClass = 'pendientes';
                                } else {
                                    $estadoClass = 'bg-primary text-white';
                                    $estado = 'Pendiente';
                                    $filterClass = 'pendientes';
                                }
                                
                                // Calcular el progreso
                                $totalProductos = DB::table('tbllicitacion_det')
                                    ->where('licitacion_id', $licitacion->licitacion_id)
                                    ->count();
                                
                                $productosConPrecio = DB::table('tbllicitacionproducto_proveedor')
                                    ->where('licitacion_id', $licitacion->licitacion_id)
                                    ->where('proveedor_id', $licitacion->proveedor_id)
                                    ->where('costo', '>', 0)
                                    ->count();
                                
                                $porcentajeProgreso = $totalProductos > 0 ? ($productosConPrecio / $totalProductos) * 100 : 0;
                                
                                // Determinar clase para el progreso
                                $progresoClass = '';
                                if ($porcentajeProgreso == 100) {
                                    $progresoClass = 'bg-success';
                                } elseif ($porcentajeProgreso > 50) {
                                    $progresoClass = 'bg-primary';
                                } elseif ($porcentajeProgreso > 0) {
                                    $progresoClass = 'bg-warning';
                                } else {
                                    $progresoClass = 'bg-danger';
                                }
                            @endphp
                            
                            <tr class="filter-row {{ $filterClass }} {{ $esAdjudicada ? 'adjudicadas' : '' }}">
                                <td class="text-center fw-bold">{{ $licitacion->id }}</td>
                                <td>{{ $licitacion->nombre }}</td>
                                <td class="text-center" data-order="{{ \Carbon\Carbon::parse($licitacion->fecha_creacion)->format('Y-m-d') }}">{{ \Carbon\Carbon::parse($licitacion->fecha_creacion)->format('d/m/Y') }}</td>
                                <td class="text-center">
                                    {{ \Carbon\Carbon::parse($licitacion->fecha_limite)->format('d/m/Y') }}
                                    @if ($diasRestantes > 0 && $diasRestantes <= 3 && $licitacion->estado_provext != 'Enviada')
                                        <span class="badge bg-warning text-dark">{{ $diasRestantes }} días</span>
                                    @elseif ($diasRestantes <= 0 && $licitacion->estado_provext != 'Enviada')
                                        <span class="badge bg-danger">Vencida</span>
                                    @endif
                                </td>
                                <td>
                                    @if (strlen($licitacion->descripcion_detalle) > 50)
                                        {{ substr($licitacion->descripcion_detalle, 0, 50) }}...
                                        <a href="#" data-bs-toggle="tooltip" data-bs-placement="top" title="{{ $licitacion->descripcion_detalle }}">
                                            <i class="fa-solid fa-info-circle"></i>
                                        </a>
                                    @else
                                        {{ $licitacion->descripcion_detalle }}
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="badge {{ $estadoClass }}">
                                        {{ $estado }}
                                    </span>
                                </td>
                                <td>
                                    <div class="progress" style="height: 20px;">
                                        <div class="progress-bar {{ $progresoClass }}" role="progressbar" 
                                            style="width: {{ $porcentajeProgreso }}%;" 
                                            aria-valuenow="{{ $porcentajeProgreso }}" 
                                            aria-valuemin="0" 
                                            aria-valuemax="100">
                                            {{ round($porcentajeProgreso) }}%
                                        </div>
                                    </div>
                                    <small class="text-muted">{{ $productosConPrecio }}/{{ $totalProductos }} productos</small>
                                </td>
                                <td class="text-center">
                                    <div class="ext-acc">
                                        <a href="/showlicitacion/{{ $licitacion->licitacion_id }}/{{ $licitacion->proveedor_id }}"
                                            class="btn btn-primary btn-sm {{ $licitacion->estado_provext == 'Enviada' ? 'disabled' : '' }}"
                                            title="{{ $licitacion->estado_provext == 'Enviada' ? 'Licitación ya enviada' : 'Editar precios' }}">
                                            <i class="fa-solid fa-pencil"></i> Editar precios
                                        </a>
                                        
                                        @if ($licitacion->estado_provext != 'Enviada')
                                            <button type="button" 
                                                   class="btn btn-success btn-sm ms-1 btn-enviar-licitacion" 
                                                   data-id="{{ $licitacion->licitacion_id }}"
                                                   data-progreso="{{ $porcentajeProgreso }}"
                                                   {{ $porcentajeProgreso < 100 ? 'disabled' : '' }}
                                                   title="{{ $porcentajeProgreso < 100 ? 'Completa todos los productos primero' : 'Enviar licitación' }}">
                                                <i class="fa-solid fa-paper-plane"></i> Enviar
                                            </button>
                                        @endif
                                        
                                        @if ($esAdjudicada)
                                            <button type="button" class="btn btn-info btn-sm ms-1" data-bs-toggle="modal" data-bs-target="#xmlModal{{ $licitacion->id }}">
                                                <i class="fa-solid fa-file-invoice"></i> Factura
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            </div>
        </div>
    </div>

    @foreach ($licitaciones_prov as $licitacion)
        @if ($licitacion->proveedor_adjudicado_id == $licitacion->proveedor_id)
            <div class="modal fade" id="xmlModal{{ $licitacion->id }}" tabindex="-1" aria-labelledby="xmlModalLabel{{ $licitacion->id }}" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="xmlModalLabel{{ $licitacion->id }}">Subir factura XML</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <form action="{{ route('factura.procesar') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="licitacion_id" value="{{ $licitacion->licitacion_id }}">
                            <div class="modal-body">
                                <p>Sube el archivo XML de la factura para la licitación <strong>{{ $licitacion->nombre }}</strong>.</p>
                                <div class="mb-3">
                                    <label for="xmlFile{{ $licitacion->id }}" class="form-label">Archivo XML</label>
                                    <input type="file" class="form-control" id="xmlFile{{ $licitacion->id }}" name="xml" accept=".xml" required>
                                </div>
                                <div class="alert alert-info">
                                    <i class="fa-solid fa-info-circle"></i> Asegúrate de que el archivo XML cumpla con los requisitos fiscales y contenga toda la información necesaria.
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                <button type="submit" class="btn btn-primary">Procesar XML</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    @endforeach

    <!-- Formulario oculto para enviar licitaciones -->
    <form id="form-enviar-licitacion" method="POST" style="display: none;">
        @csrf
    </form>

    <script src="{{ asset('js/validation.js') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Inicializar tooltips
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
            
            let filtroEstado = 'all';
            const tabla = $('#tableLicitacionesProv').DataTable({
                responsive: true,
                scrollX: false,
                order: [[2, 'desc']],
                columnDefs: [
                    { orderable: false, targets: [7] }
                ],
                layout: {
                    topStart: {
                        buttons: [
                            { extend: 'copy', text: '<i class="fa-regular fa-copy"></i>', titleAttr: 'Copiar', className: 'btn btn-tool-copy push' },
                            { extend: 'excel', text: '<i class="fa-regular fa-file-excel"></i>', titleAttr: 'Excel', className: 'btn btn-tool-excel push' },
                            { extend: 'pdf', text: '<i class="fa-regular fa-file-pdf"></i>', titleAttr: 'PDF', className: 'btn btn-tool-pdf push' },
                            { extend: 'print', text: '<i class="fa-solid fa-print"></i>', titleAttr: 'Imprimir', className: 'btn btn-tool-print push' },
                            { extend: 'colvis', text: '<i class="fa-solid fa-filter"></i>', titleAttr: 'Columnas', className: 'btn btn-tool-colvis push' }
                        ]
                    }
                },
                language: {
                    url: 'https://cdn.datatables.net/plug-ins/1.13.5/i18n/es-MX.json'
                }
            });

            $.fn.dataTable.ext.search.push(function (settings, data, dataIndex) {
                if (settings.nTable.id !== 'tableLicitacionesProv') {
                    return true;
                }
                if (filtroEstado === 'all') {
                    return true;
                }
                const row = tabla.row(dataIndex).node();
                return row && row.classList.contains(filtroEstado);
            });

            document.getElementById('btnAplicarFiltros').addEventListener('click', function () {
                filtroEstado = document.getElementById('filtroEstado').value;
                tabla.draw();
            });
            document.getElementById('btnLimpiarFiltros').addEventListener('click', function () {
                filtroEstado = 'all';
                document.getElementById('filtroEstado').value = 'all';
                tabla.draw();
            });
            
            // Configurar botones de enviar licitación
            const botonesEnviar = document.querySelectorAll('.btn-enviar-licitacion');
            const formEnviar = document.getElementById('form-enviar-licitacion');
            
            botonesEnviar.forEach(boton => {
                boton.addEventListener('click', function() {
                    const licitacionId = this.getAttribute('data-id');
                    const progreso = parseFloat(this.getAttribute('data-progreso'));
                    
                    if (progreso < 100) {
                        Swal.fire({
                            title: "Licitación incompleta",
                            text: "Debes completar el precio de todos los productos antes de enviar.",
                            icon: "warning"
                        });
                        return;
                    }
                    
                    Swal.fire({
                        title: "¿Estás seguro?",
                        text: "Una vez enviada la licitación no podrás modificar los precios.",
                        icon: "warning",
                        showCancelButton: true,
                        cancelButtonText: "Cancelar",
                        confirmButtonText: "Sí, enviar",
                        confirmButtonColor: "#3085d6",
                        cancelButtonColor: "#d33"
                    }).then((result) => {
                        if (result.isConfirmed) {
                            // Configurar y enviar el formulario
                            formEnviar.action = `/ext_licitaciones/enviar/${licitacionId}`;
                            formEnviar.submit();
                        }
                    });
                });
            });
        });
    </script>
@endsection
