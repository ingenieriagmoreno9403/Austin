@extends('layouts.app')
@section('content')
<link href="{{ asset('css/vistas.css') }}" rel="stylesheet">

<style>
    .pe-box {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        padding: 1rem 1.15rem;
    }
    .pe-table th, .pe-table td {
        font-size: .8rem;
        vertical-align: middle;
        white-space: nowrap;
    }
    .pe-table thead tr.pe-grp th {
        background: #0f172a;
        color: #fff;
        text-align: center !important;
        vertical-align: middle !important;
        border-color: #334155;
    }
    .pe-table thead tr.pe-sub th {
        background: #1e293b;
        color: #e2e8f0;
        text-align: center !important;
        vertical-align: middle !important;
        font-weight: 600;
        border-color: #334155;
    }
    .pe-cell-input {
        width: 82px;
        text-align: right;
        padding: .2rem .35rem;
        font-size: .8rem;
    }
    .pe-cell-saving { background: #fef9c3 !important; }
    .pe-cell-saved { background: #dcfce7 !important; transition: background .8s; }
    .pe-chip {
        display: inline-flex;
        align-items: center;
        gap: .35rem;
        background: #f1f5f9;
        border: 1px solid #cbd5e1;
        border-radius: 999px;
        padding: .2rem .65rem;
        font-size: .78rem;
    }
    .pe-ac-wrap { position: relative; }
    .pe-ac-list {
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        z-index: 1080;
        background: #fff;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        box-shadow: 0 8px 24px rgba(15,23,42,.12);
        max-height: 220px;
        overflow-y: auto;
        display: none;
        margin-top: 2px;
    }
    .pe-ac-item {
        padding: .4rem .65rem;
        font-size: .82rem;
        cursor: pointer;
        border-bottom: 1px solid #f1f5f9;
    }
    .pe-ac-item:hover, .pe-ac-item.active { background: #eff6ff; color: #1d4ed8; }
    .pe-ac-empty { padding: .45rem .65rem; font-size: .8rem; color: #64748b; }
</style>

<div class="container-fluid format_page">
    <div class="row mb-3">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center header flex-wrap gap-2">
                <div class="d-flex align-items-center">
                    <div class="header-icon me-3">
                        <i class="fa-solid fa-calendar-check"></i>
                    </div>
                    <div>
                        <h2 class="mb-0 text-marino fw-bold">Programación de embarques — Ventas / Compras</h2>
                        <p class="text-muted mb-0">Lo que ventas y compras programan para embarcar. Producción captura lo que va a fabricar en su propia pantalla.</p>
                    </div>
                </div>
                <div class="d-flex gap-2 align-items-center flex-wrap">
                    @if($programas->isNotEmpty())
                        <form method="get" action="{{ route('programacion-embarques.index') }}" class="d-flex gap-2 align-items-center">
                            <select name="programa_id" class="form-select form-select-sm" onchange="this.form.submit()" style="min-width:220px;">
                                @foreach($programas as $p)
                                    <option value="{{ $p->id }}" {{ ($programa && $programa->id === $p->id) ? 'selected' : '' }}>
                                        {{ $p->nombre }} ({{ str_pad((string)$p->mes, 2, '0', STR_PAD_LEFT) }}/{{ $p->anio }})
                                    </option>
                                @endforeach
                            </select>
                        </form>
                    @endif
                    <a href="{{ route('resumen.programa.embarque', $programa ? ['programa_id' => $programa->id] : []) }}" class="btn btn-outline-secondary btn-sm">Resumen por fecha</a>
                    <a href="{{ url('/programa-produccion') }}" class="btn btn-outline-secondary btn-sm">Ir a Producción</a>
                    <button type="button" class="btn btn-outline-dark btn-sm" data-bs-toggle="modal" data-bs-target="#modalCatalogo">
                        <i class="fa-solid fa-boxes-stacked me-1"></i> Catálogo SAP
                    </button>
                    <button type="button" class="btn btn-baseColor btn-sm" data-bs-toggle="modal" data-bs-target="#modalNuevoPrograma">
                        <i class="fa-solid fa-plus me-1"></i> Nueva tabla
                    </button>
                </div>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success py-2">{{ session('success') }}</div>
    @endif
    @if(session('warning'))
        <div class="alert alert-warning py-2">{{ session('warning') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger py-2">
            <ul class="mb-0 ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    @if(! $programa)
        <div class="pe-box text-center py-5">
            <i class="fa-solid fa-table-cells fa-2x text-muted mb-2"></i>
            <h5 class="fw-bold mb-1">Aún no hay tablas de programación</h5>
            <p class="text-muted mb-3">Crea tu primera tabla seleccionando los productos y tipos que necesitas. Se guardará en base de datos para tenerla siempre.</p>
            <button type="button" class="btn btn-baseColor" data-bs-toggle="modal" data-bs-target="#modalNuevoPrograma">
                <i class="fa-solid fa-plus me-1"></i> Crear primera tabla
            </button>
        </div>
    @else
        {{-- Barra 1: Agregar columnas (Producto -> Tipo con AJAX) --}}
        <div class="pe-box mb-3">
            <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                <div class="fw-semibold text-marino"><i class="fa-solid fa-columns me-1"></i> Columnas de productos / tipos</div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#modalCatalogo">
                        <i class="fa-solid fa-sliders me-1"></i> Nuevo producto / tipo
                    </button>
                </div>
            </div>
            <div class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small mb-1">Producto</label>
                    <select id="colProducto" class="form-select form-select-sm">
                        <option value="">-- Selecciona producto --</option>
                        @foreach($productos as $pr)
                            <option value="{{ $pr->id }}">{{ $pr->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small mb-1">Tipo / Medida</label>
                    <select id="colTipo" class="form-select form-select-sm" disabled>
                        <option value="">Selecciona primero un producto</option>
                    </select>
                </div>
                <div class="col-md-4 d-flex gap-2">
                    <button type="button" id="btnAgregarCol" class="btn btn-dark btn-sm flex-fill" disabled>
                        <i class="fa-solid fa-plus me-1"></i> Agregar columna
                    </button>
                    <button type="button" id="btnAgregarTodosTipos" class="btn btn-outline-dark btn-sm" style="display:none;" title="Agrega todos los tipos de este producto">
                        Todos los tipos
                    </button>
                </div>
            </div>
        </div>

        {{-- Barra 2: Agregar fila / embarque (Empresa -> Cliente con AJAX) --}}
        <div class="pe-box mb-3">
            <div class="fw-semibold text-marino mb-2"><i class="fa-solid fa-truck-loading me-1"></i> Agregar embarque (fila)</div>
            <form id="formAgregarFila" method="post" action="{{ route('programacion-embarques.filas.agregar', $programa->id) }}" class="row g-2 align-items-end">
                @csrf
                <div class="col-md-2">
                    <label class="form-label small mb-1">Empresa</label>
                    <select name="empresa" id="filaEmpresa" class="form-select form-select-sm" required>
                        <option value="">-- Empresa --</option>
                        @foreach($empresas as $emp)
                            <option value="{{ $emp }}">{{ strtoupper($emp) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1">Cliente</label>
                    <div class="pe-ac-wrap">
                        <input type="text" id="filaClienteInput" class="form-control form-control-sm" placeholder="Selecciona primero empresa" autocomplete="off" disabled required>
                        <div id="filaClienteList" class="pe-ac-list"></div>
                    </div>
                    <input type="hidden" name="cliente_codigo" id="filaClienteCodigo">
                    <input type="hidden" name="cliente_nombre" id="filaClienteNombre">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Fecha embarque</label>
                    <input type="date" name="fecha_embarque" class="form-control form-control-sm" value="{{ now()->toDateString() }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Referencia / Transp.</label>
                    <input type="text" name="referencia" class="form-control form-control-sm" placeholder="Ej. R-1309 - ALDAFA">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Paga flete y custodia</label>
                    <select name="paga_flete_custodia" class="form-select form-select-sm">
                        <option value="">--</option>
                        <option value="CLIENTE">CLIENTE</option>
                        <option value="AUSTIN">AUSTIN</option>
                        <option value="AUSTIN FACTURA FLETE Y CUSTODIA">AUSTIN FACTURA</option>
                    </select>
                </div>
                <div class="col-md-1">
                    <button type="submit" class="btn btn-baseColor btn-sm w-100">
                        <i class="fa-solid fa-plus"></i>
                    </button>
                </div>
                <div class="col-12">
                    <input type="text" name="comentarios" class="form-control form-control-sm" placeholder="Comentarios / notas de tarima, emplayado, XML... (opcional)">
                </div>
            </form>
        </div>

        {{-- Tabla principal --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <span class="fw-bold">{{ $programa->nombre }}</span>
                    <span class="badge bg-secondary ms-1">{{ $programa->tipo_hoja }}</span>
                </div>
                <span id="peResumenTabla" class="text-muted small">{{ $filas->count() }} embarque(s) · {{ $columnas->count() }} columna(s) · Guardado automático por JSON</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table id="peTablaPrincipal" class="table table-bordered table-hover mb-0 pe-table">
                        <thead>
                            <tr class="pe-grp">
                                <th rowspan="2">Empresa</th>
                                <th rowspan="2">Cliente</th>
                                <th rowspan="2">Referencia</th>
                                <th rowspan="2">Fecha</th>
                                <th rowspan="2">Flete / Custodia</th>
                                <th rowspan="2">Comentarios</th>
                                @foreach($grupos as $g)
                                    <th colspan="{{ count($g['columnas']) }}" class="text-center">{{ $g['nombre'] }}</th>
                                @endforeach
                                <th rowspan="2"></th>
                            </tr>
                            <tr class="pe-sub">
                                @foreach($columnas as $col)
                                    @php $sapCode = $col->tipo->sap_item_code ?? $col->producto->sap_item_code ?? null; @endphp
                                    <th>
                                        <div class="d-flex align-items-center justify-content-center gap-1">
                                            <span>{{ $col->tipo->nombre ?? 'General' }}</span>
                                            <button type="button" class="btn btn-link text-danger p-0 ms-1 btn-del-col" data-col-id="{{ $col->id }}" title="Quitar columna" style="font-size:.7rem;line-height:1;">
                                                <i class="fa-solid fa-xmark"></i>
                                            </button>
                                        </div>
                                        @if($sapCode)
                                            <div style="font-size:.66rem;color:#93c5fd;font-weight:500;">{{ $sapCode }}</div>
                                        @endif
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($filas as $f)
                                <tr data-fila-id="{{ $f->id }}">
                                    <td><span class="badge bg-light text-dark border">{{ strtoupper($f->empresa ?: '—') }}</span></td>
                                    <td class="fw-semibold">{{ $f->cliente_nombre }}</td>
                                    <td class="text-muted">{{ $f->referencia ?: '—' }}</td>
                                    <td>{{ optional($f->fecha_embarque)->format('d/m/Y') ?: '—' }}</td>
                                    <td>{{ $f->paga_flete_custodia ?: '—' }}</td>
                                    <td style="max-width:200px;white-space:normal;">{{ $f->comentarios ?: '—' }}</td>
                                    @foreach($columnas as $col)
                                        @php $val = $cantidadesMap[$f->id][$col->id] ?? null; @endphp
                                        <td class="p-1 text-center">
                                            <input type="number" step="0.01"
                                                class="form-control form-control-sm pe-cell-input"
                                                data-fila-id="{{ $f->id }}"
                                                data-col-id="{{ $col->id }}"
                                                value="{{ $val !== null ? $val : '' }}">
                                        </td>
                                    @endforeach
                                    <td class="text-center">
                                        <button type="button" class="btn btn-outline-danger btn-sm py-0 px-1 btn-del-fila" data-fila-id="{{ $f->id }}" title="Eliminar fila">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ 7 + $columnas->count() }}" class="text-center text-muted py-4">
                                        Agrega tu primer embarque arriba seleccionando Empresa → Cliente.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if($columnas->isNotEmpty())
                            <tfoot>
                                <tr class="table-light fw-bold">
                                    <td colspan="6" class="text-end">TOTALES</td>
                                    @foreach($columnas as $col)
                                        <td class="text-end" id="total-col-{{ $col->id }}">
                                            {{ number_format($totalesPorColumna[$col->id] ?? 0, 2) }}
                                        </td>
                                    @endforeach
                                    <td></td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>
    @endif
</div>

{{-- Modal: Nueva tabla de programación --}}
<div class="modal fade" id="modalNuevoPrograma" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <form method="post" action="{{ route('programacion-embarques.store') }}" class="modal-content" id="formNuevoPrograma">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Crear tabla de programación (Explosivos)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Nombre de la tabla</label>
                        <input type="text" name="nombre" class="form-control form-control-sm" placeholder="Ej. Programa Noviembre 2026" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Mes</label>
                        <select name="mes" class="form-select form-select-sm">
                            @for($m = 1; $m <= 12; $m++)
                                <option value="{{ $m }}" {{ now()->month === $m ? 'selected' : '' }}>{{ str_pad((string)$m, 2, '0', STR_PAD_LEFT) }}</option>
                            @endfor
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Año</label>
                        <input type="number" name="anio" class="form-control form-control-sm" value="{{ now()->year }}" min="2020" max="2100">
                    </div>
                </div>

                {{-- PASO 1: Agregar clientes / filas (como en el Excel) --}}
                <div class="border rounded-3 p-3 mb-3 bg-light">
                    <div class="fw-semibold small text-marino mb-2">1. Agrega clientes y datos del embarque (como en el Excel):</div>
                    <div class="row g-2 align-items-end">
                        <div class="col-md-2">
                            <label class="form-label small mb-1">Empresa</label>
                            <select id="npEmpresa" class="form-select form-select-sm">
                                <option value="">-- Empresa --</option>
                                @foreach($empresas as $emp)
                                    <option value="{{ $emp }}">{{ strtoupper($emp) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small mb-1">Cliente</label>
                            <div class="pe-ac-wrap">
                                <input type="text" id="npClienteInput" class="form-control form-control-sm" placeholder="Selecciona empresa" autocomplete="off" disabled>
                                <div id="npClienteList" class="pe-ac-list"></div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small mb-1">Fecha embarque</label>
                            <input type="date" id="npFecha" class="form-control form-control-sm" value="{{ now()->toDateString() }}">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small mb-1">Quién paga flete y custodia</label>
                            <select id="npFlete" class="form-select form-select-sm">
                                <option value="">--</option>
                                <option value="CLIENTE">CLIENTE</option>
                                <option value="AUSTIN">AUSTIN</option>
                                <option value="AUSTIN FACTURA FLETE Y CUSTODIA">AUSTIN FACTURA</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small mb-1">Referencia / Transp.</label>
                            <input type="text" id="npReferencia" class="form-control form-control-sm" placeholder="Ej. R-1309 - ALDAFA">
                        </div>
                        <div class="col-md-9">
                            <input type="text" id="npComentarios" class="form-control form-control-sm" placeholder="Comentarios (tarima, emplayado, XML...)">
                        </div>
                        <div class="col-md-3">
                            <button type="button" id="npAddFilaBtn" class="btn btn-baseColor btn-sm w-100" disabled>
                                <i class="fa-solid fa-user-plus me-1"></i> Agregar cliente
                            </button>
                        </div>
                    </div>
                </div>

                {{-- PASO 2: Agregar productos y tipos --}}
                <div class="border rounded-3 p-3 mb-3">
                    <div class="fw-semibold small text-marino mb-2">2. Agrega productos y tipos/medidas (columnas):</div>
                    <div class="row g-2 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label small mb-1">Producto</label>
                            <select id="npProducto" class="form-select form-select-sm">
                                <option value="">-- Producto --</option>
                                @foreach($productos as $pr)
                                    <option value="{{ $pr->id }}">{{ $pr->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small mb-1">Tipo / Medida</label>
                            <select id="npTipo" class="form-select form-select-sm" disabled>
                                <option value="">Selecciona producto</option>
                            </select>
                        </div>
                        <div class="col-md-4 d-flex gap-2">
                            <button type="button" id="npAddBtn" class="btn btn-dark btn-sm flex-fill" disabled>
                                <i class="fa-solid fa-plus me-1"></i> Agregar producto
                            </button>
                            <button type="button" id="npAddAllBtn" class="btn btn-outline-dark btn-sm" style="display:none;">
                                Todos los tipos
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Vista previa dinámica de la tabla --}}
                <div class="border rounded-3 overflow-hidden">
                    <div class="bg-light px-3 py-1 border-bottom d-flex justify-content-between align-items-center">
                        <span class="small fw-semibold text-muted">Vista previa de tu tabla (puedes capturar cantidades de una vez)</span>
                        <span id="npColCount" class="small text-muted">0 cliente(s) · 0 columna(s)</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered mb-0 pe-table" id="npPreviewTable">
                            <thead>
                                <tr class="pe-grp">
                                    <th rowspan="2">Cliente</th>
                                    <th rowspan="2">Fecha de embarque</th>
                                    <th rowspan="2">Quién paga flete y custodia</th>
                                    <th rowspan="2">Comentarios</th>
                                    <th rowspan="2"></th>
                                </tr>
                                <tr class="pe-sub"></tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-3">
                                        Agrega tus clientes en el paso 1 y tus productos en el paso 2 para ir viendo tu tabla en vivo.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div id="npHiddenInputs"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-baseColor btn-sm">Guardar tabla en BD</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal: Catálogo de productos / tipos con código SAP --}}
<div class="modal fade" id="modalCatalogo" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold mb-0">Catálogo de productos, tipos y códigos SAP</h5>
                    <small class="text-muted">Vincula cada producto o medida con su número de artículo SAP para que no quede aislado</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                {{-- Alta rápida --}}
                <div class="row g-2 mb-3 p-2 bg-light rounded-3 border">
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold mb-1">Nuevo producto</label>
                        <div class="input-group input-group-sm">
                            <input type="text" id="catNuevoProd" class="form-control" placeholder="Ej. BOOSTER">
                            <input type="text" id="catNuevoProdSap" class="form-control" placeholder="Código SAP (opc.)" style="max-width:130px;">
                            <button type="button" id="btnCrearProd" class="btn btn-dark">Agregar</button>
                        </div>
                    </div>
                    <div class="col-md-7">
                        <label class="form-label small fw-semibold mb-1">Nuevo tipo / medida para un producto</label>
                        <div class="input-group input-group-sm">
                            <select id="catProdParaTipo" class="form-select" style="max-width:190px;">
                                <option value="">-- Producto --</option>
                                @foreach($productos as $pr)
                                    <option value="{{ $pr->id }}">{{ $pr->nombre }}</option>
                                @endforeach
                            </select>
                            <input type="text" id="catNuevoTipo" class="form-control" placeholder="Ej. 3 x 24">
                            <input type="text" id="catNuevoTipoSap" class="form-control" placeholder="Código SAP (opc.)" style="max-width:130px;">
                            <button type="button" id="btnCrearTipo" class="btn btn-dark">Agregar tipo</button>
                        </div>
                    </div>
                </div>

                {{-- Buscador de artículos SAP (se abre al elegir una fila para vincular) --}}
                <div id="catSapPicker" class="p-3 mb-3 rounded-3 border border-primary bg-white shadow-sm" style="display:none;">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div class="fw-semibold small text-primary">
                            <i class="fa-solid fa-link me-1"></i> Vincular código SAP para: <span id="catSapTargetLabel" class="text-dark"></span>
                        </div>
                        <button type="button" class="btn-close btn-sm" id="catSapPickerClose"></button>
                    </div>
                    <div class="row g-2 align-items-center mb-2">
                        <div class="col-md-7">
                            <input type="text" id="catSapSearchInput" class="form-control form-control-sm" placeholder="Escribe nombre o código SAP (ej. HYDROMITE, EMX01, AUSCA)..." autocomplete="off">
                        </div>
                        <div class="col-md-3">
                            <input type="text" id="catSapManualCode" class="form-control form-control-sm" placeholder="O escribe código manual">
                        </div>
                        <div class="col-md-2">
                            <button type="button" id="catSapManualSave" class="btn btn-primary btn-sm w-100">Guardar</button>
                        </div>
                    </div>
                    <div id="catSapResults" class="list-group list-group-flush border rounded" style="max-height:190px;overflow-y:auto;"></div>
                </div>

                {{-- Tabla administrable del catálogo --}}
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <input type="text" id="catFiltroTabla" class="form-control form-control-sm" placeholder="Filtrar catálogo..." style="max-width:260px;">
                    <span id="catResumenSap" class="small text-muted">Cargando catálogo...</span>
                </div>
                <div class="table-responsive" style="max-height:420px;overflow-y:auto;">
                    <table class="table table-sm table-bordered table-hover mb-0 pe-table">
                        <thead class="table-dark sticky-top">
                            <tr>
                                <th>Producto</th>
                                <th>Tipo / Medida</th>
                                <th>Código SAP</th>
                                <th>Descripción SAP</th>
                                <th class="text-center" style="width:115px;">Acción</th>
                            </tr>
                        </thead>
                        <tbody id="catTablaBody">
                            <tr><td colspan="5" class="text-center text-muted py-3">Abre el catálogo para cargar...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    const csrf = '{{ csrf_token() }}';
    const urlClientes = '{{ route('programacion-embarques.ajax.clientes') }}';
    const urlClientesSap = '{{ route('programacion-embarques.ajax.clientes_sap') }}';
    const urlClientesManual = '{{ route('programacion-embarques.ajax.clientes_manual') }}';
    const urlCatalogo = '{{ route('programacion-embarques.catalogo.index') }}';
    const urlArticulosSap = '{{ route('programacion-embarques.ajax.articulos_sap') }}';
    const urlTipos = '{{ route('programacion-embarques.ajax.tipos') }}';
    const programaId = {{ $programa ? $programa->id : 'null' }};

    // Helper: cargar tipos dinámicamente al cambiar producto
    async function cargarTipos(selectProd, selectTipo, btnAdd, btnAll) {
        const pid = selectProd.value;
        selectTipo.innerHTML = '';
        selectTipo.disabled = true;
        if (btnAdd) btnAdd.disabled = true;
        if (btnAll) btnAll.style.display = 'none';
        if (!pid) {
            selectTipo.innerHTML = '<option value="">Selecciona primero un producto</option>';
            return [];
        }
        selectTipo.innerHTML = '<option value="">Cargando tipos...</option>';
        const res = await fetch(urlTipos + '?producto_id=' + encodeURIComponent(pid));
        const tipos = await res.json();
        selectTipo.innerHTML = '';
        if (!tipos.length) {
            selectTipo.innerHTML = '<option value="">(Sin tipos — se agrega directo)</option>';
            selectTipo.disabled = true;
            if (btnAdd) btnAdd.disabled = false;
        } else {
            selectTipo.innerHTML = '<option value="">-- Selecciona tipo/medida --</option>';
            tipos.forEach(t => {
                const opt = document.createElement('option');
                opt.value = t.id;
                opt.textContent = t.nombre + (t.sap_item_code ? ` [${t.sap_item_code}]` : '');
                selectTipo.appendChild(opt);
            });
            selectTipo.disabled = false;
            if (btnAll) btnAll.style.display = 'inline-block';
        }
        return tipos;
    }

    // Helper: buscador de coincidencias para clientes (carga AJAX al cambiar empresa)
    function initClienteBuscador(selectEmp, inputEl, listEl, onSelectExterno) {
        if (!selectEmp || !inputEl || !listEl) return { resetSelection: () => {}, resolver: async () => null };
        // Guarda la selección actual para poder resolver el texto escrito al presionar "Agregar"
        let seleccionActual = null;
        const onSelect = (c) => {
            seleccionActual = c;
            onSelectExterno(c);
        };
        let catalogo = [];
        let activos = [];
        let idxActivo = -1;
        let sapTimer = null;
        let sapToken = 0;
        let sapBuscando = false;

        function norm(s) {
            return String(s || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
        }

        function ocultar() {
            listEl.style.display = 'none';
            idxActivo = -1;
        }

        function elegir(c) {
            inputEl.value = c.nombre + (c.codigo && c.codigo !== c.nombre ? ` (${c.codigo})` : '');
            ocultar();
            onSelect(c);
        }

        function locales(term) {
            return term === ''
                ? catalogo.slice(0, 40)
                : catalogo.filter(c => norm(c.nombre).includes(term) || norm(c.codigo).includes(term)).slice(0, 40);
        }

        function renderLista(q) {
            const term = norm(q).trim();
            activos = locales(term);

            listEl.innerHTML = '';
            idxActivo = -1;
            if (!activos.length) {
                const msg = sapBuscando
                    ? 'Sin coincidencias locales · buscando en SAP...'
                    : (term.length >= 2 ? 'Sin coincidencias' : 'Escribe al menos 2 letras');
                listEl.innerHTML = `<div class="pe-ac-empty">${msg}</div>`;
            } else {
                activos.forEach(c => {
                    const div = document.createElement('div');
                    div.className = 'pe-ac-item';
                    div.innerHTML = `<span class="fw-semibold">${esc(c.nombre)}</span>` +
                        (c.codigo && c.codigo !== c.nombre ? ` <span class="text-muted">(${esc(c.codigo)})</span>` : '') +
                        (c.origen === 'sap' ? ' <span class="badge bg-info text-dark ms-1">SAP</span>' : '');
                    div.addEventListener('mousedown', (e) => {
                        e.preventDefault();
                        elegir(c);
                    });
                    listEl.appendChild(div);
                });
            }
            // Opción para dar de alta un cliente que no está ni en local ni en SAP
            if (puedeAgregar(q)) {
                const add = document.createElement('div');
                add.className = 'pe-ac-item pe-ac-add';
                add.innerHTML = `<i class="fa-solid fa-user-plus me-1"></i> Agregar <strong>"${esc(q.trim())}"</strong> como cliente nuevo`;
                add.addEventListener('mousedown', (e) => {
                    e.preventDefault();
                    crearManual(q.trim());
                });
                listEl.appendChild(add);
            }
            listEl.style.display = 'block';
        }

        function puedeAgregar(q) {
            const term = norm(q).trim();
            return term.length >= 2 && !catalogo.some(c => norm(c.nombre) === term);
        }

        async function crearManual(nombre) {
            ocultar();
            const prevPh = inputEl.placeholder;
            inputEl.placeholder = 'Guardando cliente...';
            try {
                const res = await fetch(urlClientesManual, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    body: JSON.stringify({ empresa: selectEmp.value, nombre }),
                });
                const data = await res.json();
                if (!res.ok) {
                    const msg = data.message || (data.errors ? Object.values(data.errors)[0][0] : 'No se pudo agregar el cliente');
                    alert(msg);
                    return null;
                }
                const c = { codigo: data.cliente.codigo, nombre: data.cliente.nombre, origen: 'manual' };
                if (!catalogo.some(x => x.codigo === c.codigo)) catalogo.push(c);
                elegir(c);
                return c;
            } catch (e) {
                alert('Error de conexión al agregar el cliente.');
                return null;
            } finally {
                inputEl.placeholder = prevPh;
            }
        }

        // Devuelve el cliente seleccionado; si solo escribieron el texto, lo resuelve
        // (coincidencia exacta en catálogo o alta manual) sin exigir clic en la lista.
        async function resolver() {
            if (seleccionActual) return seleccionActual;
            const txt = inputEl.value.trim();
            if (txt.length < 2 || !selectEmp.value) return null;
            const term = norm(txt);
            const exacto = catalogo.find(c => norm(c.nombre) === term || norm(c.codigo) === term);
            if (exacto) {
                elegir(exacto);
                return exacto;
            }
            return await crearManual(txt);
        }

        // Si no hay coincidencias locales, busca en SAP (con espera de 400 ms para no saturar)
        function buscarEnSapSiFalta(q) {
            clearTimeout(sapTimer);
            const term = norm(q).trim();
            if (term.length < 2 || !selectEmp.value || locales(term).length > 0) {
                sapBuscando = false;
                return;
            }
            sapBuscando = true;
            renderLista(q);
            const token = ++sapToken;
            sapTimer = setTimeout(async () => {
                try {
                    const url = urlClientesSap + '?empresa=' + encodeURIComponent(selectEmp.value) + '&q=' + encodeURIComponent(q.trim());
                    const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    if (token !== sapToken) return; // respuesta vieja
                    (data.clientes || []).forEach(c => {
                        if (!catalogo.some(x => x.codigo === c.codigo)) {
                            catalogo.push({ codigo: c.codigo, nombre: c.nombre, origen: 'sap' });
                        }
                    });
                } catch (e) {
                    // sin conexión: se queda la lista local
                } finally {
                    if (token === sapToken) {
                        sapBuscando = false;
                        if (document.activeElement === inputEl) renderLista(inputEl.value);
                    }
                }
            }, 400);
        }

        selectEmp.addEventListener('change', async () => {
            const emp = selectEmp.value;
            catalogo = [];
            inputEl.value = '';
            inputEl.disabled = true;
            ocultar();
            onSelect(null);
            if (!emp) {
                inputEl.placeholder = 'Selecciona empresa';
                return;
            }
            inputEl.placeholder = 'Cargando clientes...';
            const res = await fetch(urlClientes + '?empresa=' + encodeURIComponent(emp));
            catalogo = await res.json();
            inputEl.disabled = false;
            inputEl.placeholder = `Buscar entre ${catalogo.length} clientes locales (si no aparece, busca en SAP)...`;
            inputEl.focus();
            renderLista('');
        });

        inputEl.addEventListener('focus', () => {
            if (!inputEl.disabled && catalogo.length) renderLista(inputEl.value);
        });
        inputEl.addEventListener('input', () => {
            onSelect(null);
            renderLista(inputEl.value);
            buscarEnSapSiFalta(inputEl.value);
        });
        inputEl.addEventListener('keydown', (e) => {
            if (listEl.style.display !== 'block') return;
            const items = listEl.querySelectorAll('.pe-ac-item');
            if (!items.length && e.key !== 'Enter') return;
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                idxActivo = (idxActivo + 1) % items.length;
                items.forEach((el, i) => el.classList.toggle('active', i === idxActivo));
                items[idxActivo].scrollIntoView({ block: 'nearest' });
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                idxActivo = (idxActivo - 1 + items.length) % items.length;
                items.forEach((el, i) => el.classList.toggle('active', i === idxActivo));
                items[idxActivo].scrollIntoView({ block: 'nearest' });
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (idxActivo >= 0 && idxActivo < activos.length) {
                    elegir(activos[idxActivo]);
                } else if (idxActivo === activos.length && puedeAgregar(inputEl.value)) {
                    crearManual(inputEl.value.trim());
                } else if (activos.length) {
                    elegir(activos[0]);
                } else if (puedeAgregar(inputEl.value)) {
                    crearManual(inputEl.value.trim());
                }
            } else if (e.key === 'Escape') {
                ocultar();
            }
        });
        inputEl.addEventListener('blur', () => setTimeout(ocultar, 150));

        return {
            resetSelection: () => {
                inputEl.value = '';
                onSelect(null);
            },
            resolver,
        };
    }

    // 1) Modal Nueva tabla: Paso 1 Clientes (Empresa -> Buscador Cliente AJAX) + Paso 2 Productos/Tipos + Vista previa en vivo
    const npEmp = document.getElementById('npEmpresa');
    const npCliInput = document.getElementById('npClienteInput');
    const npCliList = document.getElementById('npClienteList');
    const npFecha = document.getElementById('npFecha');
    const npFlete = document.getElementById('npFlete');
    const npRef = document.getElementById('npReferencia');
    const npCom = document.getElementById('npComentarios');
    const npAddFilaBtn = document.getElementById('npAddFilaBtn');
    let npClienteSel = null;

    const npProd = document.getElementById('npProducto');
    const npTipo = document.getElementById('npTipo');
    const npAddBtn = document.getElementById('npAddBtn');
    const npAddAllBtn = document.getElementById('npAddAllBtn');
    const npPreviewTable = document.getElementById('npPreviewTable');
    const npColCount = document.getElementById('npColCount');
    const npHidden = document.getElementById('npHiddenInputs');
    const npCols = [];
    const npFilas = [];
    let npTiposActuales = [];

    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
    }

    function addHidden(name, value) {
        const i = document.createElement('input');
        i.type = 'hidden';
        i.name = name;
        i.value = value ?? '';
        npHidden.appendChild(i);
    }

    function renderNpTabla() {
        npHidden.innerHTML = '';
        if (npColCount) npColCount.textContent = `${npFilas.length} cliente(s) · ${npCols.length} columna(s)`;

        // Agrupar columnas consecutivas por producto
        const grupos = [];
        npCols.forEach((c, idx) => {
            const last = grupos[grupos.length - 1];
            if (last && last.producto_id === c.producto_id) {
                last.colspan++;
            } else {
                grupos.push({ producto_id: c.producto_id, nombre: c.producto_nombre, colspan: 1 });
            }
            addHidden(`columnas[${idx}][producto_id]`, c.producto_id);
            if (c.producto_tipo_id) addHidden(`columnas[${idx}][producto_tipo_id]`, c.producto_tipo_id);
        });

        npFilas.forEach((f, fIdx) => {
            addHidden(`filas[${fIdx}][empresa]`, f.empresa);
            addHidden(`filas[${fIdx}][cliente_codigo]`, f.cliente_codigo);
            addHidden(`filas[${fIdx}][cliente_nombre]`, f.cliente_nombre);
            addHidden(`filas[${fIdx}][referencia]`, f.referencia);
            addHidden(`filas[${fIdx}][fecha_embarque]`, f.fecha_embarque);
            addHidden(`filas[${fIdx}][paga_flete_custodia]`, f.paga_flete_custodia);
            addHidden(`filas[${fIdx}][comentarios]`, f.comentarios);
            npCols.forEach((c, cIdx) => {
                const v = f.cantidades[c.key];
                if (v !== undefined && v !== null && v !== '') {
                    addHidden(`filas[${fIdx}][cantidades][${cIdx}]`, v);
                }
            });
        });

        let grpHtml = '<th rowspan="2">Cliente</th><th rowspan="2">Fecha de embarque</th><th rowspan="2">Quién paga flete y custodia</th><th rowspan="2">Comentarios</th>';
        grupos.forEach(g => {
            grpHtml += `<th colspan="${g.colspan}" class="text-center">${esc(g.nombre)}</th>`;
        });
        grpHtml += '<th rowspan="2"></th>';

        let subHtml = '';
        npCols.forEach((c, idx) => {
            subHtml += `<th><div class="d-flex align-items-center justify-content-center gap-1"><span>${esc(c.tipo_nombre || 'General')}</span><button type="button" class="btn btn-link text-danger p-0 ms-1 np-rm-col" data-idx="${idx}" title="Quitar columna" style="font-size:.7rem;line-height:1;"><i class="fa-solid fa-xmark"></i></button></div></th>`;
        });

        let bodyHtml = '';
        if (!npFilas.length) {
            bodyHtml = `<tr><td colspan="${5 + npCols.length}" class="text-center text-muted py-3">Agrega tus clientes en el paso 1 y tus productos en el paso 2 para ir viendo tu tabla en vivo.</td></tr>`;
        } else {
            npFilas.forEach((f, fIdx) => {
                const refHtml = f.referencia ? `<div class="text-muted small">${esc(f.referencia)}</div>` : '';
                bodyHtml += `<tr>
                    <td>
                        <div class="fw-semibold">${esc(f.cliente_nombre)} <span class="badge bg-light text-dark border ms-1">${esc((f.empresa || '').toUpperCase())}</span></div>
                        ${refHtml}
                    </td>
                    <td>${esc(f.fecha_embarque || '—')}</td>
                    <td>${esc(f.paga_flete_custodia || '—')}</td>
                    <td style="max-width:180px;white-space:normal;">${esc(f.comentarios || '—')}</td>`;
                npCols.forEach(c => {
                    const val = f.cantidades[c.key] ?? '';
                    bodyHtml += `<td class="p-1 text-center"><input type="number" step="0.01" class="form-control form-control-sm pe-cell-input np-cant-input" data-fidx="${fIdx}" data-ckey="${esc(c.key)}" value="${esc(val)}"></td>`;
                });
                bodyHtml += `<td class="text-center"><button type="button" class="btn btn-outline-danger btn-sm py-0 px-1 np-rm-fila" data-fidx="${fIdx}" title="Quitar cliente"><i class="fa-solid fa-trash-can"></i></button></td></tr>`;
            });
        }

        npPreviewTable.innerHTML = `<thead><tr class="pe-grp">${grpHtml}</tr><tr class="pe-sub">${subHtml}</tr></thead><tbody>${bodyHtml}</tbody>`;

        npPreviewTable.querySelectorAll('.np-rm-col').forEach(btn => {
            btn.addEventListener('click', () => {
                npCols.splice(Number(btn.dataset.idx), 1);
                renderNpTabla();
            });
        });
        npPreviewTable.querySelectorAll('.np-rm-fila').forEach(btn => {
            btn.addEventListener('click', () => {
                npFilas.splice(Number(btn.dataset.fidx), 1);
                renderNpTabla();
            });
        });
        npPreviewTable.querySelectorAll('.np-cant-input').forEach(inp => {
            inp.addEventListener('change', () => {
                const f = npFilas[Number(inp.dataset.fidx)];
                if (f) {
                    f.cantidades[inp.dataset.ckey] = inp.value;
                    renderNpTabla();
                }
            });
        });
    }

    function actualizarBtnNpFila() {
        if (!npAddFilaBtn) return;
        npAddFilaBtn.disabled = !npEmp.value || npCliInput.value.trim().length < 2;
    }

    const npBuscador = initClienteBuscador(npEmp, npCliInput, npCliList, (c) => {
        npClienteSel = c;
        actualizarBtnNpFila();
    });
    npCliInput.addEventListener('input', actualizarBtnNpFila);
    npEmp.addEventListener('change', actualizarBtnNpFila);

    if (npAddFilaBtn) {
        npAddFilaBtn.addEventListener('click', async () => {
            const cli = await npBuscador.resolver();
            if (!cli) return;
            npFilas.push({
                empresa: npEmp.value,
                cliente_codigo: cli.codigo,
                cliente_nombre: cli.nombre,
                fecha_embarque: npFecha.value || '',
                paga_flete_custodia: npFlete.value || '',
                referencia: npRef.value.trim(),
                comentarios: npCom.value.trim(),
                cantidades: {},
            });
            npRef.value = '';
            npCom.value = '';
            npBuscador.resetSelection();
            actualizarBtnNpFila();
            renderNpTabla();
            npCliInput.focus();
        });
    }

    if (npProd) {
        npProd.addEventListener('change', async () => {
            npTiposActuales = await cargarTipos(npProd, npTipo, npAddBtn, npAddAllBtn);
        });
        npTipo.addEventListener('change', () => { npAddBtn.disabled = !npTipo.value; });
        npAddBtn.addEventListener('click', () => {
            const pid = npProd.value;
            if (!pid) return;
            const pText = npProd.options[npProd.selectedIndex].text;
            const tid = npTipo.disabled ? null : (npTipo.value || null);
            const tText = tid ? npTipo.options[npTipo.selectedIndex].text : null;
            const key = pid + ':' + (tid || 0);
            if (npCols.some(x => x.key === key)) return;
            npCols.push({ key, producto_id: pid, producto_nombre: pText, producto_tipo_id: tid, tipo_nombre: tText });
            renderNpTabla();
        });
        npAddAllBtn.addEventListener('click', () => {
            const pid = npProd.value;
            if (!pid) return;
            const pText = npProd.options[npProd.selectedIndex].text;
            npTiposActuales.forEach(t => {
                const key = pid + ':' + t.id;
                if (!npCols.some(x => x.key === key)) {
                    npCols.push({ key, producto_id: pid, producto_nombre: pText, producto_tipo_id: String(t.id), tipo_nombre: t.nombre });
                }
            });
            renderNpTabla();
        });
    }

    // Helper: re-renderizar tabla principal desde JSON sin recargar página
    function renderTablaPrincipal(estado) {
        const tbl = document.getElementById('peTablaPrincipal');
        const resSpan = document.getElementById('peResumenTabla');
        if (!tbl) return;
        if (resSpan) {
            resSpan.textContent = `${estado.filas.length} embarque(s) · ${estado.columnas.length} columna(s) · Guardado automático por JSON`;
        }

        let grpHtml = '<th rowspan="2">Empresa</th><th rowspan="2">Cliente</th><th rowspan="2">Referencia</th><th rowspan="2">Fecha</th><th rowspan="2">Flete / Custodia</th><th rowspan="2">Comentarios</th>';
        estado.grupos.forEach(g => { grpHtml += `<th colspan="${g.colspan}" class="text-center">${esc(g.nombre)}</th>`; });
        grpHtml += '<th rowspan="2"></th>';

        let subHtml = '';
        estado.columnas.forEach(col => {
            const sapHtml = col.sap_item_code ? `<div style="font-size:.66rem;color:#93c5fd;font-weight:500;">${esc(col.sap_item_code)}</div>` : '';
            subHtml += `<th><div class="d-flex align-items-center justify-content-center gap-1"><span>${esc(col.tipo)}</span><button type="button" class="btn btn-link text-danger p-0 ms-1 btn-del-col" data-col-id="${col.id}" title="Quitar columna" style="font-size:.7rem;line-height:1;"><i class="fa-solid fa-xmark"></i></button></div>${sapHtml}</th>`;
        });

        let bodyHtml = '';
        if (!estado.filas.length) {
            bodyHtml = `<tr><td colspan="${7 + estado.columnas.length}" class="text-center text-muted py-4">Agrega tu primer embarque arriba seleccionando Empresa → Cliente.</td></tr>`;
        } else {
            estado.filas.forEach(f => {
                bodyHtml += `<tr data-fila-id="${f.id}">
                    <td><span class="badge bg-light text-dark border">${esc(f.empresa)}</span></td>
                    <td class="fw-semibold">${esc(f.cliente_nombre)}</td>
                    <td class="text-muted">${esc(f.referencia)}</td>
                    <td>${esc(f.fecha)}</td>
                    <td>${esc(f.paga_flete_custodia)}</td>
                    <td style="max-width:200px;white-space:normal;">${esc(f.comentarios)}</td>`;
                estado.columnas.forEach(col => {
                    const val = f.cantidades && f.cantidades[col.id] !== undefined && f.cantidades[col.id] !== null ? f.cantidades[col.id] : '';
                    bodyHtml += `<td class="p-1 text-center"><input type="number" step="0.01" class="form-control form-control-sm pe-cell-input" data-fila-id="${f.id}" data-col-id="${col.id}" value="${val}"></td>`;
                });
                bodyHtml += `<td class="text-center"><button type="button" class="btn btn-outline-danger btn-sm py-0 px-1 btn-del-fila" data-fila-id="${f.id}" title="Eliminar fila"><i class="fa-solid fa-trash-can"></i></button></td></tr>`;
            });
        }

        let footHtml = '';
        if (estado.columnas.length) {
            footHtml = '<tfoot><tr class="table-light fw-bold"><td colspan="6" class="text-end">TOTALES</td>';
            estado.columnas.forEach(col => {
                const tot = Number(estado.totales[col.id] || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                footHtml += `<td class="text-end" id="total-col-${col.id}">${tot}</td>`;
            });
            footHtml += '<td></td></tr></tfoot>';
        }

        tbl.innerHTML = `<thead><tr class="pe-grp">${grpHtml}</tr><tr class="pe-sub">${subHtml}</tr></thead><tbody>${bodyHtml}</tbody>${footHtml}`;
        bindTablaEvents();
    }

    // 2) Tabla activa: Agregar columna (Producto -> Tipo con AJAX/JSON)
    const colProd = document.getElementById('colProducto');
    const colTipo = document.getElementById('colTipo');
    const btnAddCol = document.getElementById('btnAgregarCol');
    const btnAddAll = document.getElementById('btnAgregarTodosTipos');

    if (colProd && programaId) {
        colProd.addEventListener('change', () => cargarTipos(colProd, colTipo, btnAddCol, btnAddAll));
        colTipo.addEventListener('change', () => { btnAddCol.disabled = !colTipo.value; });

        async function postColumna(todos) {
            const body = {
                producto_id: colProd.value,
                producto_tipo_id: (!todos && !colTipo.disabled && colTipo.value) ? colTipo.value : null,
                agregar_todos_tipos: todos ? 1 : 0,
            };
            const res = await fetch(`{{ url('/programacion-embarques') }}/${programaId}/columnas`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify(body),
            });
            const data = await res.json();
            if (!res.ok) {
                alert(data.message || 'No se pudo agregar la columna');
                return;
            }
            if (data.estado) renderTablaPrincipal(data.estado);
        }

        btnAddCol.addEventListener('click', () => postColumna(false));
        btnAddAll.addEventListener('click', () => postColumna(true));
    }

    // 3) Empresa -> Buscador de Clientes (carga AJAX) y Agregar fila por JSON
    const selEmp = document.getElementById('filaEmpresa');
    const inpCliBusc = document.getElementById('filaClienteInput');
    const listCliBusc = document.getElementById('filaClienteList');
    const inpCliCod = document.getElementById('filaClienteCodigo');
    const inpCliNom = document.getElementById('filaClienteNombre');
    const formFila = document.getElementById('formAgregarFila');

    const filaBuscador = initClienteBuscador(selEmp, inpCliBusc, listCliBusc, (c) => {
        if (inpCliCod) inpCliCod.value = c ? c.codigo : '';
        if (inpCliNom) inpCliNom.value = c ? c.nombre : '';
    });

    if (formFila && programaId) {
        formFila.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (!inpCliNom.value) {
                const cli = await filaBuscador.resolver();
                if (!cli) {
                    alert('Selecciona primero empresa y escribe el nombre del cliente.');
                    return;
                }
            }
            const fd = new FormData(formFila);
            const payload = Object.fromEntries(fd.entries());
            const res = await fetch(formFila.action, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify(payload),
            });
            const data = await res.json();
            if (!res.ok) {
                alert(data.message || 'No se pudo agregar el embarque');
                return;
            }
            if (data.estado) renderTablaPrincipal(data.estado);
            formFila.querySelector('[name="referencia"]').value = '';
            formFila.querySelector('[name="comentarios"]').value = '';
            filaBuscador.resetSelection();
            if (inpCliBusc) inpCliBusc.focus();
        });
    }

    // 4 y 5) Eventos dinámicos de celdas, eliminar columna y eliminar fila
    function bindTablaEvents() {
        document.querySelectorAll('.pe-cell-input').forEach(inp => {
            inp.addEventListener('change', async () => {
                if (!programaId) return;
                inp.classList.add('pe-cell-saving');
                const res = await fetch(`{{ url('/programacion-embarques') }}/${programaId}/cantidades`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    body: JSON.stringify({
                        fila_id: inp.dataset.filaId,
                        columna_id: inp.dataset.colId,
                        cantidad: inp.value === '' ? null : inp.value,
                    }),
                });
                inp.classList.remove('pe-cell-saving');
                if (res.ok) {
                    const data = await res.json();
                    const tdTotal = document.getElementById('total-col-' + data.columna_id);
                    if (tdTotal) {
                        tdTotal.textContent = Number(data.total_columna).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                    }
                    inp.classList.add('pe-cell-saved');
                    setTimeout(() => inp.classList.remove('pe-cell-saved'), 900);
                }
            });
        });

        document.querySelectorAll('.btn-del-col').forEach(btn => {
            btn.addEventListener('click', async () => {
                if (!confirm('¿Quitar esta columna y sus cantidades de la tabla?')) return;
                const res = await fetch(`{{ url('/programacion-embarques') }}/${programaId}/columnas/${btn.dataset.colId}`, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                });
                const data = await res.json();
                if (res.ok && data.estado) renderTablaPrincipal(data.estado);
            });
        });

        document.querySelectorAll('.btn-del-fila').forEach(btn => {
            btn.addEventListener('click', async () => {
                if (!confirm('¿Eliminar este embarque?')) return;
                const res = await fetch(`{{ url('/programacion-embarques') }}/${programaId}/filas/${btn.dataset.filaId}`, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                });
                const data = await res.json();
                if (res.ok && data.estado) renderTablaPrincipal(data.estado);
            });
        });
    }
    bindTablaEvents();

    // 6) Catálogo completo con códigos SAP
    const modalCatEl = document.getElementById('modalCatalogo');
    const catTablaBody = document.getElementById('catTablaBody');
    const catFiltroTabla = document.getElementById('catFiltroTabla');
    const catResumenSap = document.getElementById('catResumenSap');
    const catSapPicker = document.getElementById('catSapPicker');
    const catSapTargetLabel = document.getElementById('catSapTargetLabel');
    const catSapSearchInput = document.getElementById('catSapSearchInput');
    const catSapManualCode = document.getElementById('catSapManualCode');
    const catSapManualSave = document.getElementById('catSapManualSave');
    const catSapResults = document.getElementById('catSapResults');
    const catSapPickerClose = document.getElementById('catSapPickerClose');

    let catData = [];
    let catTarget = null; // { kind: 'producto'|'tipo', id, label }
    let sapSearchTimer = null;

    function renderCatalogoTabla() {
        if (!catTablaBody) return;
        const term = (catFiltroTabla ? catFiltroTabla.value : '').trim().toLowerCase();
        const rows = [];
        let total = 0;
        let conSap = 0;

        catData.forEach(p => {
            if (!p.tipos || !p.tipos.length) {
                total++;
                if (p.sap_item_code) conSap++;
                rows.push({
                    kind: 'producto',
                    id: p.id,
                    producto: p.nombre,
                    tipo: '(Sin tipos)',
                    code: p.sap_item_code || '',
                    desc: p.sap_item_name || '',
                    sug: p.nombre,
                });
            } else {
                p.tipos.forEach(t => {
                    total++;
                    if (t.sap_item_code) conSap++;
                    rows.push({
                        kind: 'tipo',
                        id: t.id,
                        producto: p.nombre,
                        tipo: t.nombre,
                        code: t.sap_item_code || '',
                        desc: t.sap_item_name || '',
                        sug: `${p.nombre} ${t.nombre}`,
                    });
                });
            }
        });

        if (catResumenSap) {
            catResumenSap.textContent = `${conSap} de ${total} vinculados con código SAP`;
        }

        const filtradas = term === ''
            ? rows
            : rows.filter(r => (r.producto + ' ' + r.tipo + ' ' + r.code + ' ' + r.desc).toLowerCase().includes(term));

        if (!filtradas.length) {
            catTablaBody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-3">Sin resultados</td></tr>';
            return;
        }

        catTablaBody.innerHTML = filtradas.map(r => `
            <tr>
                <td class="fw-semibold">${esc(r.producto)}</td>
                <td>${esc(r.tipo)}</td>
                <td>${r.code ? `<span class="badge bg-primary">${esc(r.code)}</span>` : '<span class="text-muted small">Sin código</span>'}</td>
                <td class="small text-muted" style="max-width:260px;white-space:normal;">${esc(r.desc || '—')}</td>
                <td class="text-center">
                    <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 btn-vincular-sap"
                        data-kind="${r.kind}" data-id="${r.id}" data-label="${esc(r.producto + ' · ' + r.tipo)}"
                        data-code="${esc(r.code)}" data-sug="${esc(r.sug)}">
                        <i class="fa-solid fa-link me-1"></i>SAP
                    </button>
                </td>
            </tr>
        `).join('');

        catTablaBody.querySelectorAll('.btn-vincular-sap').forEach(btn => {
            btn.addEventListener('click', () => {
                catTarget = { kind: btn.dataset.kind, id: btn.dataset.id, label: btn.dataset.label };
                catSapTargetLabel.textContent = catTarget.label;
                catSapManualCode.value = btn.dataset.code || '';
                catSapSearchInput.value = btn.dataset.sug || '';
                catSapPicker.style.display = 'block';
                catSapSearchInput.focus();
                buscarSapArticulos(catSapSearchInput.value);
            });
        });
    }

    async function cargarCatalogo() {
        if (!catTablaBody) return;
        catTablaBody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-3">Cargando catálogo...</td></tr>';
        const res = await fetch(urlCatalogo, { headers: { 'Accept': 'application/json' } });
        catData = await res.json();
        renderCatalogoTabla();
    }

    async function guardarVinculoSap(code, name) {
        if (!catTarget) return;
        const url = catTarget.kind === 'producto'
            ? `{{ url('/programacion-embarques/catalogo/productos') }}/${catTarget.id}`
            : `{{ url('/programacion-embarques/catalogo/tipos') }}/${catTarget.id}`;
        const res = await fetch(url, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: JSON.stringify({ sap_item_code: code, sap_item_name: name }),
        });
        if (res.ok) {
            catSapPicker.style.display = 'none';
            catTarget = null;
            await cargarCatalogo();
        } else {
            alert('No se pudo guardar el código SAP.');
        }
    }

    async function buscarSapArticulos(q) {
        if (!catSapResults) return;
        const txt = (q || '').trim();
        if (txt.length < 2) {
            catSapResults.innerHTML = '<div class="p-2 small text-muted">Escribe al menos 2 letras para buscar en SAP...</div>';
            return;
        }
        catSapResults.innerHTML = '<div class="p-2 small text-muted">Buscando artículos SAP...</div>';
        const res = await fetch(urlArticulosSap + '?q=' + encodeURIComponent(txt), { headers: { 'Accept': 'application/json' } });
        const data = await res.json();
        const items = data.items || [];
        if (!items.length) {
            catSapResults.innerHTML = '<div class="p-2 small text-muted">Sin coincidencias en SAP. Puedes escribir el código manual arriba.</div>';
            return;
        }
        catSapResults.innerHTML = items.map(it => `
            <button type="button" class="list-group-item list-group-item-action py-1 px-2 d-flex justify-content-between align-items-center cat-sap-pick"
                data-code="${esc(it.codigo)}" data-name="${esc(it.nombre)}">
                <span class="small"><strong>${esc(it.codigo)}</strong> · ${esc(it.nombre)}</span>
                <span class="badge ${it.origen === 'sap' ? 'bg-info text-dark' : 'bg-light text-dark border'}">${it.origen === 'sap' ? 'SAP' : 'Catálogo'}</span>
            </button>
        `).join('');

        catSapResults.querySelectorAll('.cat-sap-pick').forEach(btn => {
            btn.addEventListener('click', () => guardarVinculoSap(btn.dataset.code, btn.dataset.name));
        });
    }

    if (modalCatEl) {
        modalCatEl.addEventListener('shown.bs.modal', cargarCatalogo);
    }
    if (catFiltroTabla) {
        catFiltroTabla.addEventListener('input', renderCatalogoTabla);
    }
    if (catSapPickerClose) {
        catSapPickerClose.addEventListener('click', () => { catSapPicker.style.display = 'none'; catTarget = null; });
    }
    if (catSapSearchInput) {
        catSapSearchInput.addEventListener('input', () => {
            clearTimeout(sapSearchTimer);
            sapSearchTimer = setTimeout(() => buscarSapArticulos(catSapSearchInput.value), 350);
        });
    }
    if (catSapManualSave) {
        catSapManualSave.addEventListener('click', () => guardarVinculoSap(catSapManualCode.value.trim(), null));
    }

    const btnCrearProd = document.getElementById('btnCrearProd');
    if (btnCrearProd) {
        btnCrearProd.addEventListener('click', async () => {
            const nombre = document.getElementById('catNuevoProd').value.trim();
            const sap_item_code = document.getElementById('catNuevoProdSap').value.trim();
            if (!nombre) return;
            const res = await fetch('{{ route('programacion-embarques.catalogo.producto') }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify({ nombre, sap_item_code }),
            });
            if (res.ok) window.location.reload();
        });
    }

    const btnCrearTipo = document.getElementById('btnCrearTipo');
    if (btnCrearTipo) {
        btnCrearTipo.addEventListener('click', async () => {
            const producto_id = document.getElementById('catProdParaTipo').value;
            const nombre = document.getElementById('catNuevoTipo').value.trim();
            const sap_item_code = document.getElementById('catNuevoTipoSap').value.trim();
            if (!producto_id || !nombre) return;
            const res = await fetch('{{ route('programacion-embarques.catalogo.tipo') }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify({ producto_id, nombre, sap_item_code }),
            });
            if (res.ok) window.location.reload();
        });
    }
})();
</script>
@endsection
