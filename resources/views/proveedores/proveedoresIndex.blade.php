@extends('layouts.app')
@section('content')
<link href="{{ asset('css/vistas.css') }}" rel="stylesheet">

    <div class="container-fluid format_page">
        <div class="row mb-4">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center header">
                    <div class="d-flex align-items-center">
                        <div class="header-icon me-3">
                            <i class="fas fa-truck-field"></i>
                        </div>
                        <div>
                            <h2 class="mb-0 text-marino fw-bold">Proveedores</h2>
                            <p class="text-muted mb-0">Administración de proveedores</p>
                        </div>
                    </div>
                    <div class="header-actions d-flex flex-wrap align-items-center gap-2">
                        @php
                            $alertasDocsCol = collect($alertasDocumentos ?? []);
                            $alertasContratosCol = collect($alertasContratos ?? []);
                            $docsPorProveedor = $alertasDocsCol->groupBy('proveedor_id');
                            $idsConAlerta = $alertasContratosCol->pluck('id')
                                ->merge($alertasDocsCol->pluck('proveedor_id'))
                                ->unique()
                                ->filter();
                            $totalAlertasVig = $idsConAlerta->count();
                            $totalDocsAlerta = $alertasDocsCol->count();
                        @endphp
                        @if ($totalAlertasVig > 0)
                            <button class="btn btn-warning position-relative" type="button" data-bs-toggle="offcanvas" data-bs-target="#panelVigencias" aria-controls="panelVigencias">
                                <i class="fa-solid fa-bell"></i> Vigencias
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                    {{ $totalAlertasVig }}
                                </span>
                            </button>
                        @endif
                        <button class="btn btn-outline-secondary" type="button" data-bs-toggle="modal" data-bs-target="#modalDocTipos">
                            <i class="fa-solid fa-folder-open"></i> Catálogo documentos
                        </button>
                        <button class="btn btn-baseColor" type="button" data-bs-toggle="modal" data-bs-target="#modalInsert">
                            <i class="fa-solid fa-plus"></i> Nuevo Proveedor
                        </button>
                    </div>
                </div>
            </div>
        </div>

        @if ($totalAlertasVig > 0)
            <div class="offcanvas offcanvas-end" tabindex="-1" id="panelVigencias" aria-labelledby="panelVigenciasLabel">
                <div class="offcanvas-header border-bottom bg-warning bg-opacity-25">
                    <h5 class="offcanvas-title text-marino fw-bold" id="panelVigenciasLabel">
                        <i class="fa-solid fa-triangle-exclamation me-1"></i>
                        Vigencias por vencer o vencidas
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Cerrar"></button>
                </div>
                <div class="offcanvas-body p-0">
                    @if ($alertasContratosCol->isNotEmpty())
                        <div class="px-3 pt-3 pb-1">
                            <div class="small text-uppercase text-muted fw-bold mb-2">Contratos</div>
                            <div class="list-group list-group-flush">
                                @foreach ($alertasContratosCol as $alerta)
                                    @php
                                        $f = \Carbon\Carbon::parse($alerta->fecha_fin ?? $alerta->contrato_fin);
                                        $vencido = $f->lt(\Carbon\Carbon::today());
                                    @endphp
                                    <div class="list-group-item px-0">
                                        <div class="d-flex justify-content-between align-items-start gap-2">
                                            <div>
                                                <div class="fw-semibold">{{ $alerta->nombre }}</div>
                                                <div class="small {{ $vencido ? 'text-danger' : 'text-warning' }}">
                                                    Contrato {{ $vencido ? 'vencido' : 'por vencer' }}:
                                                    {{ $f->format('d/m/Y') }}
                                                </div>
                                            </div>
                                            <a class="btn btn-sm btn-outline-primary" href="/editar_proveedor/{{ $alerta->id }}">Abrir ficha</a>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if ($docsPorProveedor->isNotEmpty())
                        <div class="px-3 pt-3 pb-3 {{ $alertasContratosCol->isNotEmpty() ? 'border-top' : '' }}">
                            <div class="small text-uppercase text-muted fw-bold mb-2">
                                Documentos
                                <span class="badge bg-secondary">{{ $totalDocsAlerta }}</span>
                            </div>
                            <div class="accordion accordion-flush" id="accDocsVigencias">
                                @foreach ($docsPorProveedor as $provId => $docsProv)
                                    @php
                                        $nombreProv = $docsProv->first()->proveedor ?? ('Proveedor #'.$provId);
                                        $accId = 'accProv'.$provId;
                                        $hayVencidos = $docsProv->contains(fn ($d) => \Carbon\Carbon::parse($d->vigencia)->lt(\Carbon\Carbon::today()));
                                    @endphp
                                    <div class="accordion-item border rounded mb-2">
                                        <h2 class="accordion-header" id="head{{ $accId }}">
                                            <button class="accordion-button collapsed py-2 px-3" type="button"
                                                    data-bs-toggle="collapse" data-bs-target="#{{ $accId }}"
                                                    aria-expanded="false" aria-controls="{{ $accId }}">
                                                <div class="d-flex w-100 justify-content-between align-items-center pe-2">
                                                    <span class="fw-semibold text-marino">{{ $nombreProv }}</span>
                                                    <span class="badge {{ $hayVencidos ? 'bg-danger' : 'bg-warning text-dark' }} ms-2">
                                                        {{ $docsProv->count() }} doc{{ $docsProv->count() === 1 ? '' : 's' }}
                                                    </span>
                                                </div>
                                            </button>
                                        </h2>
                                        <div id="{{ $accId }}" class="accordion-collapse collapse"
                                             aria-labelledby="head{{ $accId }}" data-bs-parent="#accDocsVigencias">
                                            <div class="accordion-body pt-1 pb-2 px-3">
                                                <ul class="list-unstyled mb-2 small">
                                                    @foreach ($docsProv as $alerta)
                                                        @php
                                                            $f = \Carbon\Carbon::parse($alerta->vigencia);
                                                            $vencido = $f->lt(\Carbon\Carbon::today());
                                                        @endphp
                                                        <li class="d-flex justify-content-between gap-2 py-1 border-bottom">
                                                            <span>{{ $alerta->nombre }}</span>
                                                            <span class="{{ $vencido ? 'text-danger' : 'text-warning' }} text-nowrap">
                                                                {{ $vencido ? 'Vencido' : 'Por vencer' }} {{ $f->format('d/m/Y') }}
                                                            </span>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                                <a class="btn btn-sm btn-outline-primary" href="{{ route('proveedores.documentos', $provId) }}">
                                                    Ver documentos
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Botón flotante derecho para reabrir el panel --}}
            <button type="button"
                    class="btn btn-warning shadow position-fixed"
                    style="right: 1rem; bottom: 5rem; z-index: 1040; border-radius: 999px; width: 3.25rem; height: 3.25rem;"
                    data-bs-toggle="offcanvas"
                    data-bs-target="#panelVigencias"
                    title="Ver vigencias">
                <i class="fa-solid fa-bell"></i>
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">{{ $totalAlertasVig }}</span>
            </button>
        @endif

        <style>
            #tablaProveedores td.col-homologacion {
                vertical-align: middle;
                white-space: normal;
            }
            #tablaProveedores .homologacion-badges {
                display: inline-flex;
                flex-direction: column;
                align-items: center;
                gap: .4rem;
            }
            #tablaProveedores .homologacion-badges .badge {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                line-height: 1.2;
                margin: 0;
                white-space: nowrap;
            }
            #tablaProveedores .homologacion-preferido {
                background: #111827 !important;
                color: #fff !important;
                border: 1px solid #374151;
            }
            #tablaProveedores td.col-modo-pago {
                vertical-align: middle;
                white-space: normal;
            }
            #tablaProveedores .modo-pago-celda {
                display: inline-flex;
                flex-direction: column;
                align-items: center;
                gap: .35rem;
            }
            #tablaProveedores .modo-pago-dias {
                display: block;
                font-size: .75rem;
                font-weight: 700;
                line-height: 1.2;
                white-space: nowrap;
            }
        </style>

        <div class="row mt-3">
            <div class="table-responsive">
                <table class="table table-stripped table-hover display w-100" id="tablaProveedores">
                    <thead>
                        <tr class="table-light text-secondary">
                            {{-- <th class="text-center text-truncate fw-bold">No.</th> --}}
                            <th class="text-center text-truncate fw-bold">Herramientas</th>
                            <th class="text-center text-truncate fw-bold">Nombre</th>
                            <th class="text-center text-truncate fw-bold">Telefono</th>
                            <th class="text-center text-truncate fw-bold">Direccion</th>
                            <th class="text-center text-truncate fw-bold">Estado</th>
                            <th class="text-center text-truncate fw-bold">Homologación</th>
                            <th class="text-center text-truncate fw-bold">Documentación</th>
                            <th class="text-center text-truncate fw-bold">Contrato</th>
                            <th class="text-center text-truncate fw-bold">Categoría</th>
                            <th class="text-center text-truncate fw-bold">Alias</th>
                            <th class="text-center text-truncate fw-bold">RFC</th>
                            <th class="text-center text-truncate fw-bold">Modo de Pago</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalEliminarProveedor" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header border-0">
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="p-4 pt-0 pb-0 text-center">
                        <h5>¿Estás seguro de eliminar el proveedor?</h5>
                    </div>
                </div>
                <div class="row justify-content-center mt-4 mb-3">
                    <a class="btn btn-baseColor fs-8 col-8" id="btnConfirmarEliminarProveedor" href="#">
                        <i class="fa-solid fa-check"></i> Aceptar
                    </a>
                </div><br>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalPersonasAtencion" tabindex="-1" aria-labelledby="personasAtencionModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header border-0">
                    <h5 class="modal-title" id="personasAtencionModalLabel">
                        <i class="fa-solid fa-users me-2"></i>
                        Personas de Atención <b class="fs-9" id="personasProveedorNombre"></b>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="personasAtencionCuerpo">
                    <div class="text-center text-muted py-4">Cargando personas…</div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-outline-danger fs-9" data-bs-dismiss="modal"><i class="fa-solid fa-xmark"></i> Cerrar</button>
                    <button type="button" class="btn btn-success fs-9" onclick="mostrarFormularioNuevaPersona()">
                        <i class="fa-solid fa-plus me-1"></i> Agregar Nueva Persona
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalNuevaPersonaAtencion" tabindex="-1" aria-labelledby="nuevaPersonaAtencionModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header border-0">
                    <h5 class="modal-title" id="nuevaPersonaAtencionModalLabel">
                        Nueva Persona de Atención <b class="fs-9" id="nuevaPersonaProveedorNombre"></b>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('insertarPersonaAtencion') }}" method="POST" class="needs-validation form" novalidate>
                    @csrf
                    <input type="hidden" name="id_proveedor" id="nuevaPersonaProveedorId" value="">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Primer Nombre <span class="text-danger">*</span></label>
                                <input type="text" class="form-control text-uppercase" name="primer_nombre"
                                       required maxlength="50" oninput="this.value = this.value.toUpperCase()">
                                <div class="invalid-feedback">
                                    Por favor, ingrese el primer nombre.
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Segundo Nombre</label>
                                <input type="text" class="form-control text-uppercase" name="segundo_nombre"
                                       maxlength="50" oninput="this.value = this.value.toUpperCase()">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Apellido Paterno <span class="text-danger">*</span></label>
                                <input type="text" class="form-control text-uppercase" name="apellido_paterno"
                                       required maxlength="50" oninput="this.value = this.value.toUpperCase()">
                                <div class="invalid-feedback">
                                    Por favor, ingrese el apellido paterno.
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Apellido Materno</label>
                                <input type="text" class="form-control text-uppercase" name="apellido_materno"
                                       maxlength="50" oninput="this.value = this.value.toUpperCase()">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Puesto <span class="text-danger">*</span></label>
                                <input type="text" class="form-control text-uppercase" name="puesto"
                                       required maxlength="100" oninput="this.value = this.value.toUpperCase()">
                                <div class="invalid-feedback">
                                    Por favor, ingrese el puesto.
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Estado</label>
                                <select class="form-select" name="estado">
                                    <option value="A" selected>Activo</option>
                                    <option value="I">Inactivo</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Teléfono</label>
                                <input type="text" class="form-control" name="telefono" maxlength="20">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Correo</label>
                                <input type="email" class="form-control" name="correo" maxlength="150">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-outline-danger fs-9" data-bs-dismiss="modal"><i class="fa-solid fa-xmark"></i> Cancelar</button>
                        <button type="submit" class="btn btn-dark fs-9">
                            <i class="fa-solid fa-check me-1"></i> Guardar Persona
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal -->
    <div class="modal fade" id="cancelModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h1 class="modal-title text-dark fs-5" id="exampleModalLabel">Eliminar nomina</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center">
                    <h6 class="text-dark">¿Está seguro que desea eliminar esta nomina?</h6>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger fs-8" data-bs-dismiss="modal">
                        <i class="fa-solid fa-xmark"></i> Cerrar
                    </button>
                    
                </div>
            </div>
        </div>
    </div> 
    

    <style>
        #modalInsert .modal-dialog {
            max-width: 980px;
            height: calc(100% - 2rem);
            margin: 1rem auto;
        }
        #modalInsert .np-shell {
            display: flex;
            flex-direction: column;
            height: 100%;
            max-height: calc(100vh - 2rem);
            overflow: hidden;
            border: 0;
            border-radius: 22px;
            background: #f3f4f6;
            box-shadow: 0 28px 70px rgba(17, 24, 39, .22);
        }
        #modalInsert .np-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding: 1.15rem 1.35rem;
            color: #1e3a5f;
            background: linear-gradient(135deg, #f4f8ff 0%, #ffffff 58%, #eef6f3 100%);
            border-bottom: 1px solid #e3eaf2;
        }
        #modalInsert .np-head h4 {
            margin: 0;
            font-size: 1.15rem;
            font-weight: 700;
            letter-spacing: -.02em;
            color: #1e3a5f;
        }
        #modalInsert .np-head p {
            margin: .15rem 0 0;
            color: #5b6b7c;
            font-size: .82rem;
        }
        #modalInsert .np-head .btn-close {
            opacity: .55;
        }
        #modalInsert .np-form {
            display: flex;
            flex-direction: column;
            flex: 1 1 auto;
            min-height: 0;
        }
        #modalInsert .modal-body {
            overflow-y: auto;
            flex: 1 1 auto;
            min-height: 0;
            padding: 1.15rem;
        }
        #modalInsert .modal-body::-webkit-scrollbar { width: 10px; }
        #modalInsert .modal-body::-webkit-scrollbar-thumb {
            background: #c5c9d1;
            border-radius: 999px;
            border: 2px solid #f3f4f6;
        }
        #modalInsert .np-card {
            background: #fff;
            border: 1px solid rgba(17, 24, 39, .08);
            border-radius: 16px;
            padding: 1rem 1rem .35rem;
            margin-bottom: .85rem;
            box-shadow: 0 1px 2px rgba(17, 24, 39, .04);
        }
        #modalInsert .np-card h6 {
            margin: 0 0 .85rem;
            font-size: .78rem;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: #6b7280;
        }
        #modalInsert .form-label {
            font-size: .78rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: .3rem;
        }
        #modalInsert .form-control,
        #modalInsert .form-select {
            border-radius: 10px;
            border-color: #e5e7eb;
            min-height: 42px;
            background: #fafafa;
        }
        #modalInsert .form-control:focus,
        #modalInsert .form-select:focus {
            background: #fff;
            border-color: #111827;
            box-shadow: 0 0 0 .2rem rgba(17, 24, 39, .08);
        }
        #modalInsert .np-note {
            margin: -.35rem 0 .85rem;
            color: #6b7280;
            font-size: .78rem;
        }
        #modalInsert .np-preferido {
            display: flex;
            align-items: center;
            gap: .6rem;
            height: 42px;
            margin-top: 1.45rem;
            padding: 0 .8rem;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            background: #fafafa;
        }
        #modalInsert .np-foot {
            display: flex;
            justify-content: flex-end;
            gap: .6rem;
            padding: .85rem 1.15rem;
            background: #fff;
            border-top: 1px solid rgba(17, 24, 39, .08);
        }
        #modalInsert .np-foot .btn {
            border-radius: 10px;
            min-width: 120px;
            min-height: 40px;
        }
    </style>

    <!-- Insertar Modal-->
    <div class="modal fade" id="modalInsert" tabindex="-1" data-bs-focus="false" aria-labelledby="altaProveedorTitulo" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content np-shell">
                <div class="np-head">
                    <div>
                        <h4 id="altaProveedorTitulo">Nuevo proveedor</h4>
                        <p>Completa la ficha. Contrato, documento y acción son opcionales.</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <form action="insertarproveedor" method="POST" class="np-form needs-validation" enctype="multipart/form-data" autocomplete="off" novalidate>
                    @csrf
                    <div class="modal-body">
                        <section class="np-card pb-3">
                            <h6>Identidad</h6>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="nombre">Nombre <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="nombre" id="nombre" required autocomplete="off">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="telefono">Teléfono <span class="text-danger">*</span></label>
                                    <input type="text" id="telefono" name="telefono" class="form-control" required maxlength="10" autocomplete="off">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="correo">Correo <span class="text-danger">*</span></label>
                                    <input type="email" id="correo" name="correo" class="form-control" required maxlength="100" autocomplete="off">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="direccion">Dirección <span class="text-danger">*</span></label>
                                    <input type="text" id="direccion" name="direccion" class="form-control" required autocomplete="off">
                                </div>
                            </div>
                        </section>

                        <section class="np-card pb-3">
                            <h6>Comercial</h6>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label" for="nit">Alias <span class="text-danger">*</span></label>
                                    <input type="text" id="nit" name="nit" class="form-control" required autocomplete="off">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="giro">Giro <span class="text-danger">*</span></label>
                                    <input type="text" id="giro" name="giro" class="form-control" required maxlength="60" autocomplete="off">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="rfc">RFC <span class="text-danger">*</span></label>
                                    <input type="text" id="rfc" name="rfc" maxlength="13" class="form-control" required autocomplete="off">
                                </div>
                                <div class="col-12">
                                    @include('proveedores.partials.categorias', ['categorias' => $categorias ?? [], 'seleccionado' => 0])
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="alta_homologacion">Homologación</label>
                                    <select class="form-select" id="alta_homologacion" name="homologacion">
                                        @foreach (\App\Support\HomologacionProveedor::ESTADOS as $claveHom => $nombreHom)
                                            <option value="{{ $claveHom }}" {{ $claveHom === 'aprobado' ? 'selected' : '' }}>{{ $nombreHom }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6 d-flex align-items-end">
                                    <p class="np-note mb-2">Prospecto y en revisión no se invitan. Suspendido y bloqueado no cotizan ni generan orden.</p>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="modo_pago">Modo de pago <span class="text-danger">*</span></label>
                                    <select class="form-select" id="modo_pago" name="modo_pago" required>
                                        <option value="">Seleccione...</option>
                                        <option value="contado">Contado</option>
                                        <option value="credito">Crédito</option>
                                    </select>
                                </div>
                                <div class="col-md-4" id="dias_credito_container" style="display: none;">
                                    <label class="form-label" for="dias_credito">Días de crédito <span class="text-danger">*</span></label>
                                    <input type="number" id="dias_credito" name="dias_credito" class="form-control" min="1" max="365">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="alta_evaluacion">Evaluación <span class="text-danger">*</span></label>
                                    <select class="form-select" id="alta_evaluacion" name="evaluacion" required>
                                        <option value="">Seleccione...</option>
                                        <option value="EXCELENTE">Excelente</option>
                                        <option value="BUENO">Bueno</option>
                                        <option value="REGULAR">Regular</option>
                                        <option value="MALO">Malo</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="alta_estado">Estado <span class="text-danger">*</span></label>
                                    <select class="form-select" id="alta_estado" name="estado" required>
                                        <option value="A" selected>Activo</option>
                                        <option value="I">Inactivo</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <div class="np-preferido">
                                        <input class="form-check-input mt-0" type="checkbox" name="preferido" id="alta_preferido" value="1">
                                        <label class="form-check-label" for="alta_preferido">Proveedor preferido</label>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <section class="np-card pb-3">
                            <h6>Contrato</h6>
                            <p class="np-note">Define el <strong>monto máximo</strong> que puede proveer bajo el acuerdo. Ese monto alimenta el dashboard (gasto bajo contrato) y la secuencia del acuerdo.</p>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label" for="alta_contrato_valor">Monto máximo del contrato (MXN) <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" min="0" id="alta_contrato_valor" name="contrato_valor" class="form-control" placeholder="Ej. 1500000" required>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label" for="alta_contrato_oc_max">OC previstas</label>
                                    <input type="number" step="1" min="1" id="alta_contrato_oc_max" name="contrato_oc_max" class="form-control" placeholder="Ej. 30">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label" for="alta_contrato_inicio">Inicio <span class="text-danger">*</span></label>
                                    <input type="date" id="alta_contrato_inicio" name="contrato_inicio" class="form-control" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label" for="alta_contrato_fin">Vencimiento <span class="text-danger">*</span></label>
                                    <input type="date" id="alta_contrato_fin" name="contrato_fin" class="form-control" required>
                                </div>
                            </div>
                            <div class="row g-3 mt-1">
                                <div class="col-12">
                                    <label class="form-label" for="alta_contrato_archivo">Archivo</label>
                                    <input type="file" id="alta_contrato_archivo" name="contrato_archivo" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                                </div>
                            </div>
                        </section>

                        <section class="np-card pb-3">
                            <h6>Documento con vigencia</h6>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label" for="alta_documento_nombre">Documento</label>
                                    <input type="text" id="alta_documento_nombre" name="documento_nombre" class="form-control" maxlength="150" placeholder="Ej. Opinión de cumplimiento" autocomplete="off">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label" for="alta_documento_vigencia">Vigencia</label>
                                    <input type="date" id="alta_documento_vigencia" name="documento_vigencia" class="form-control">
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label" for="alta_documento_archivo">Archivo</label>
                                    <input type="file" id="alta_documento_archivo" name="documento_archivo" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                                </div>
                            </div>
                        </section>

                        <section class="np-card pb-3">
                            <h6>Acción correctiva</h6>
                            <div class="row g-3">
                                <div class="col-md-8">
                                    <label class="form-label" for="alta_accion_descripcion">Descripción</label>
                                    <input type="text" id="alta_accion_descripcion" name="accion_descripcion" class="form-control" maxlength="500" autocomplete="off">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="alta_accion_fecha">Fecha</label>
                                    <input type="date" id="alta_accion_fecha" name="accion_fecha" class="form-control">
                                </div>
                            </div>
                        </section>

                        <section class="np-card mb-0">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h6 class="mb-0">Personas de atención</h6>
                                <button type="button" class="btn btn-sm btn-success" id="btnAgregarPersonaAlta">
                                    <i class="fa-solid fa-plus me-1"></i> Agregar persona
                                </button>
                            </div>
                            <p class="np-note mb-3">Puedes registrar una o varias personas de contacto del proveedor.</p>
                            <div id="personasAtencionAlta">
                                <div class="border rounded p-3 mb-2 persona-atencion-row" data-index="0">
                                    <div class="row g-2">
                                        <div class="col-md-3">
                                            <label class="form-label">Primer nombre</label>
                                            <input type="text" name="personas[0][primer_nombre]" class="form-control text-uppercase" maxlength="50" oninput="this.value = this.value.toUpperCase()">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">Segundo nombre</label>
                                            <input type="text" name="personas[0][segundo_nombre]" class="form-control text-uppercase" maxlength="50" oninput="this.value = this.value.toUpperCase()">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">Apellido paterno</label>
                                            <input type="text" name="personas[0][apellido_paterno]" class="form-control text-uppercase" maxlength="50" oninput="this.value = this.value.toUpperCase()">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">Apellido materno</label>
                                            <input type="text" name="personas[0][apellido_materno]" class="form-control text-uppercase" maxlength="50" oninput="this.value = this.value.toUpperCase()">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Puesto</label>
                                            <input type="text" name="personas[0][puesto]" class="form-control text-uppercase" maxlength="100" oninput="this.value = this.value.toUpperCase()">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">Teléfono</label>
                                            <input type="text" name="personas[0][telefono]" class="form-control" maxlength="20">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">Correo</label>
                                            <input type="email" name="personas[0][correo]" class="form-control" maxlength="150">
                                        </div>
                                        <div class="col-md-2 d-flex align-items-end">
                                            <button type="button" class="btn btn-outline-danger w-100 btn-quitar-persona" disabled title="Quitar">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </section>
                    </div>

                    <div class="np-foot">
                        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cerrar</button>
                        <button class="btn btn-dark" type="submit">Guardar proveedor</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Función para mostrar/ocultar el campo de días de crédito
        document.addEventListener('DOMContentLoaded', function() {
            const modoPagoSelect = document.getElementById('modo_pago');
            const diasCreditoContainer = document.getElementById('dias_credito_container');
            const diasCreditoInput = document.getElementById('dias_credito');
            
            if (modoPagoSelect && diasCreditoContainer && diasCreditoInput) {
                modoPagoSelect.addEventListener('change', function() {
                    if (this.value === 'credito') {
                        diasCreditoContainer.style.display = 'block';
                        diasCreditoInput.required = true;
                    } else {
                        diasCreditoContainer.style.display = 'none';
                        diasCreditoInput.required = false;
                        diasCreditoInput.value = '';
                    }
                });
            }

            const contenedorPersonas = document.getElementById('personasAtencionAlta');
            const btnAgregarPersona = document.getElementById('btnAgregarPersonaAlta');
            let personaIndex = 1;

            function actualizarBotonesQuitar() {
                if (!contenedorPersonas) return;
                const filas = contenedorPersonas.querySelectorAll('.persona-atencion-row');
                filas.forEach((fila) => {
                    const btn = fila.querySelector('.btn-quitar-persona');
                    if (btn) btn.disabled = filas.length <= 1;
                });
            }

            function crearFilaPersona(index) {
                const wrap = document.createElement('div');
                wrap.className = 'border rounded p-3 mb-2 persona-atencion-row';
                wrap.dataset.index = String(index);
                wrap.innerHTML = `
                    <div class="row g-2">
                        <div class="col-md-3">
                            <label class="form-label">Primer nombre</label>
                            <input type="text" name="personas[${index}][primer_nombre]" class="form-control text-uppercase" maxlength="50" oninput="this.value = this.value.toUpperCase()">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Segundo nombre</label>
                            <input type="text" name="personas[${index}][segundo_nombre]" class="form-control text-uppercase" maxlength="50" oninput="this.value = this.value.toUpperCase()">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Apellido paterno</label>
                            <input type="text" name="personas[${index}][apellido_paterno]" class="form-control text-uppercase" maxlength="50" oninput="this.value = this.value.toUpperCase()">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Apellido materno</label>
                            <input type="text" name="personas[${index}][apellido_materno]" class="form-control text-uppercase" maxlength="50" oninput="this.value = this.value.toUpperCase()">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Puesto</label>
                            <input type="text" name="personas[${index}][puesto]" class="form-control text-uppercase" maxlength="100" oninput="this.value = this.value.toUpperCase()">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Teléfono</label>
                            <input type="text" name="personas[${index}][telefono]" class="form-control" maxlength="20">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Correo</label>
                            <input type="email" name="personas[${index}][correo]" class="form-control" maxlength="150">
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="button" class="btn btn-outline-danger w-100 btn-quitar-persona" title="Quitar">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </div>
                    </div>
                `;
                return wrap;
            }

            if (btnAgregarPersona && contenedorPersonas) {
                btnAgregarPersona.addEventListener('click', function() {
                    contenedorPersonas.appendChild(crearFilaPersona(personaIndex++));
                    actualizarBotonesQuitar();
                });

                contenedorPersonas.addEventListener('click', function(e) {
                    const btn = e.target.closest('.btn-quitar-persona');
                    if (!btn || btn.disabled) return;
                    const fila = btn.closest('.persona-atencion-row');
                    if (fila) fila.remove();
                    actualizarBotonesQuitar();
                });

                actualizarBotonesQuitar();
            }
        });
    </script>


    <script src="{{ asset('js/validation.js') }}"></script>

    <script>
        let proveedorPersonasActual = { id: null, nombre: '' };

        $(function () {
            $('#tablaProveedores').DataTable({
                processing: true,
                serverSide: true,
                searchDelay: 400,
                responsive: true,
                scrollX: false,
                pageLength: 25,
                lengthMenu: [10, 25, 50, 100],
                order: [[1, 'asc']],
                ajax: {
                    url: @json(route('proveedores.datos')),
                    type: 'GET'
                },
                columns: [
                    { data: 'herramientas', orderable: false, searchable: false, className: 'text-nowrap' },
                    { data: 'nombre' },
                    { data: 'telefono' },
                    { data: 'direccion' },
                    { data: 'estado', className: 'text-center' },
                    { data: 'homologacion', className: 'text-center col-homologacion' },
                    { data: 'documentacion', className: 'text-center', orderable: false },
                    { data: 'contrato', className: 'text-center' },
                    { data: 'categoria', className: 'text-center' },
                    { data: 'alias' },
                    { data: 'rfc' },
                    { data: 'modo_pago', className: 'text-center col-modo-pago' }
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
                    processing: 'Cargando proveedores…',
                    emptyTable: 'Sin registros disponibles'
                }
            });

            $('#tablaProveedores').on('click', '.js-eliminar-proveedor', function () {
                document.getElementById('btnConfirmarEliminarProveedor').href = '/EliminarProveedor/' + this.dataset.id;
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEliminarProveedor')).show();
            });

            $('#tablaProveedores').on('click', '.js-personas-proveedor', function () {
                abrirPersonasProveedor(this.dataset.id, this.dataset.nombre || '');
            });
        });

        function abrirPersonasProveedor(id, nombre) {
            proveedorPersonasActual = { id: id, nombre: nombre };
            document.getElementById('personasProveedorNombre').textContent = nombre;
            const cuerpo = document.getElementById('personasAtencionCuerpo');
            cuerpo.innerHTML = '<div class="text-center text-muted py-4">Cargando personas…</div>';
            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalPersonasAtencion')).show();
            fetch(@json(url('/proveedores')) + '/' + encodeURIComponent(id) + '/personas-atencion', {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'text/html'
                }
            })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('respuesta');
                }
                return response.text();
            })
            .then(function (html) {
                cuerpo.innerHTML = html;
            })
            .catch(function () {
                cuerpo.innerHTML = '<div class="text-center text-danger py-4">No se pudieron cargar las personas de atención.</div>';
            });
        }

        function cambiarEstadoPersonaAtencion(personaId, btn) {
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
                || document.querySelector('input[name="_token"]')?.value;

            fetch('/cambiarEstadoPersonaAtencion/' + personaId, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': token || '',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(r => r.json())
            .then(data => {
                if (!data.success) {
                    mostrarMensaje('Error', data.message || 'No se pudo cambiar el estado', 'error');
                    return;
                }
                const fila = btn.closest('tr');
                const activo = data.estado === 'A';
                const badge = fila?.querySelector('.badge-estado-persona');
                if (badge) {
                    badge.className = 'badge badge-estado-persona ' + (activo ? 'bg-success' : 'bg-secondary');
                    badge.textContent = activo ? 'Activo' : 'Inactivo';
                }
                if (fila) {
                    fila.classList.toggle('table-secondary', !activo);
                }
                btn.className = 'btn btn-sm btn-estado-persona ' + (activo ? 'btn-warning' : 'btn-success');
                btn.title = activo ? 'Inactivar esta persona' : 'Activar esta persona';
                btn.innerHTML = '<i class="fa-solid ' + (activo ? 'fa-user-slash' : 'fa-user-check') + ' me-1"></i>' + (activo ? 'Inactivar' : 'Activar');
            })
            .catch(() => mostrarMensaje('Error', 'Error al cambiar el estado de la persona', 'error'));
        }

        // Función para eliminar persona de atención
        function eliminarPersonaAtencion(personaId, nombreCompleto) {
            // Función para mostrar mensajes
            const mostrarMensaje = (titulo, mensaje, tipo = 'success') => {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: titulo,
                        text: mensaje,
                        icon: tipo,
                        confirmButtonText: 'Aceptar'
                    });
                } else {
                    alert(tipo === 'success' ? mensaje : `${titulo}: ${mensaje}`);
                }
            };

            // Función para confirmar eliminación
            const confirmarEliminacion = () => {
                if (typeof Swal !== 'undefined') {
                    return Swal.fire({
                        title: '¿Eliminar persona de atención?',
                        text: `¿Estás seguro de que deseas eliminar a ${nombreCompleto} de la lista de personas de atención?`,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#d33',
                        cancelButtonColor: '#3085d6',
                        confirmButtonText: 'Sí, eliminar',
                        cancelButtonText: 'Cancelar'
                    });
                } else {
                    return Promise.resolve({
                        isConfirmed: confirm(`¿Estás seguro de que deseas eliminar a ${nombreCompleto} de la lista de personas de atención?`)
                    });
                }
            };

            confirmarEliminacion().then((result) => {
                if (result.isConfirmed) {
                    // Realizar la petición para eliminar
                    fetch('/eliminarPersonaAtencion/' + personaId, {
                        method: 'GET',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                            'Accept': 'application/json',
                            'Content-Type': 'application/json'
                        }
                    })
                    .then(response => {
                        if (response.ok) {
                            // Mostrar mensaje de éxito
                            mostrarMensaje('Éxito', 'Persona de atención eliminada correctamente', 'success');
                            
                            // Encontrar y eliminar la fila de la tabla
                            const cuerpo = document.getElementById('personasAtencionCuerpo');
                            const fila = cuerpo?.querySelector(`tr[data-persona-id="${personaId}"]`);
                            if (fila) {
                                fila.remove();
                            }

                            const tbody = cuerpo?.querySelector('tbody');
                            if (cuerpo && (!tbody || tbody.children.length === 0)) {
                                cuerpo.innerHTML = `
                                    <div class="text-center py-4">
                                        <i class="fa-solid fa-users fa-3x text-muted mb-3"></i>
                                        <h6 class="text-muted">No hay personas de atención registradas</h6>
                                        <p class="text-muted">Este proveedor aún no tiene personas de atención asignadas.</p>
                                    </div>
                                `;
                            }
                        } else {
                            // Mostrar mensaje de error
                            mostrarMensaje('Error', 'Error al eliminar la persona de atención', 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        mostrarMensaje('Error', 'Error al eliminar la persona de atención', 'error');
                    });
                }
            });
        }

        // Función para mostrar formulario de nueva persona de atención
        function mostrarFormularioNuevaPersona() {
            const modalPersonas = bootstrap.Modal.getInstance(document.getElementById('modalPersonasAtencion'));
            if (modalPersonas) {
                modalPersonas.hide();
            }
            document.getElementById('nuevaPersonaProveedorId').value = proveedorPersonasActual.id || '';
            document.getElementById('nuevaPersonaProveedorNombre').textContent = proveedorPersonasActual.nombre || '';
            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalNuevaPersonaAtencion')).show();
        }

        // Función para agregar nueva persona de atención (mantenida por compatibilidad)
        function agregarNuevaPersona(proveedorId) {
            mostrarFormularioNuevaPersona(proveedorId);
        }
    </script>

    {{-- Catálogo de tipos de documentos requeridos --}}
    <div class="modal fade" id="modalDocTipos" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Catálogo de documentos para proveedores</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted">Define qué documentos necesitan para ser elegibles. Marca cuáles son obligatorios. El de tipo <strong>Contrato</strong> controla el vencimiento en la lista y al invitar a licitaciones.</p>

                    <div class="mb-3">
                        @forelse(($docTipos ?? collect()) as $tipo)
                            <form method="post" action="{{ route('proveedores.docTipos.update', $tipo->id) }}" class="border rounded p-2 mb-2">
                                @csrf
                                @method('PUT')
                                <div class="row g-2 align-items-end">
                                    <div class="col-md-1">
                                        <label class="form-label small mb-0">Orden</label>
                                        <input type="number" name="orden" class="form-control form-control-sm" value="{{ $tipo->orden }}" min="1">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small mb-0">Nombre</label>
                                        <input type="text" name="nombre" class="form-control form-control-sm" value="{{ $tipo->nombre }}" required>
                                    </div>
                                    <div class="col-md-2 form-check mt-3 ms-2">
                                        <input class="form-check-input" type="checkbox" name="obligatorio" value="1" id="ob{{ $tipo->id }}" {{ $tipo->obligatorio ? 'checked' : '' }}>
                                        <label class="form-check-label small" for="ob{{ $tipo->id }}">Obligatorio</label>
                                    </div>
                                    <div class="col-md-2 form-check mt-3">
                                        <input class="form-check-input" type="checkbox" name="es_contrato" value="1" id="ct{{ $tipo->id }}" {{ $tipo->es_contrato ? 'checked' : '' }}>
                                        <label class="form-check-label small" for="ct{{ $tipo->id }}">Es contrato</label>
                                    </div>
                                    <div class="col-md-1 form-check mt-3">
                                        <input class="form-check-input" type="checkbox" name="activo" value="1" id="ac{{ $tipo->id }}" {{ $tipo->activo ? 'checked' : '' }}>
                                        <label class="form-check-label small" for="ac{{ $tipo->id }}">Activo</label>
                                    </div>
                                    <div class="col-md-1">
                                        <button class="btn btn-sm btn-primary w-100" type="submit" title="Guardar">
                                            <i class="fa-solid fa-save"></i>
                                        </button>
                                    </div>
                                </div>
                            </form>
                        @empty
                            <div class="text-muted text-center py-2">Sin tipos aún.</div>
                        @endforelse
                    </div>

                    <h6 class="fw-bold">Agregar tipo</h6>
                    <form method="post" action="{{ route('proveedores.docTipos.store') }}" class="row g-2 align-items-end">
                        @csrf
                        <div class="col-md-4">
                            <label class="form-label">Nombre</label>
                            <input type="text" name="nombre" class="form-control form-control-sm" required maxlength="150">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Orden</label>
                            <input type="number" name="orden" class="form-control form-control-sm" value="{{ (($docTipos ?? collect())->count() + 1) }}" min="1">
                        </div>
                        <div class="col-md-2 form-check mt-4">
                            <input class="form-check-input" type="checkbox" name="obligatorio" id="nuevoObligatorio" value="1" checked>
                            <label class="form-check-label" for="nuevoObligatorio">Obligatorio</label>
                        </div>
                        <div class="col-md-2 form-check mt-4">
                            <input class="form-check-input" type="checkbox" name="es_contrato" id="nuevoContrato" value="1">
                            <label class="form-check-label" for="nuevoContrato">Es contrato</label>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-baseColor btn-sm w-100">
                                <i class="fa-solid fa-plus"></i> Agregar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
@endsection
