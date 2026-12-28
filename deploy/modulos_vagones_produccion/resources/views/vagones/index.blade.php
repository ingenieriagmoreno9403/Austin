@extends('layouts.app')
@section('content')
<link href="{{ asset('css/vistas.css') }}" rel="stylesheet">

<style>
    .vg-card {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        padding: 1rem 1.1rem;
        height: 100%;
    }
    .vg-card .vg-label { font-size: .78rem; color: #64748b; font-weight: 600; text-transform: uppercase; }
    .vg-card .vg-value { font-size: 1.7rem; font-weight: 800; color: #0f172a; line-height: 1.1; }
    .vg-badge-transito { background: #dbeafe; color: #1d4ed8; }
    .vg-badge-industria { background: #dcfce7; color: #166534; }
    .vg-badge-otro { background: #fef3c7; color: #92400e; }
    .vg-badge-remitidos { background: #f3e8ff; color: #6b21a8; }
    .vg-est-transito { background: #dbeafe; color: #1d4ed8; border: 1px solid #bfdbfe; }
    .vg-est-llegada { background: #ccfbf1; color: #0f766e; border: 1px solid #99f6e4; }
    .vg-est-completo { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
    .vg-est-alerta { background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }
    .vg-est-neutro { background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; }
    .vg-table td, .vg-table th { font-size: .82rem; vertical-align: middle; white-space: nowrap; }
    .vg-table td.vg-edit { cursor: cell; }
    .vg-table td.vg-edit:hover { outline: 1px dashed #94a3b8; outline-offset: -2px; }
    .vg-table td.vg-edited { background: #fef9c3 !important; }
    .vg-table td.vg-saving { background: #e0f2fe !important; }
    .vg-table td.vg-edit input { min-width: 120px; }
    .vg-import {
        background: #fff;
        border: 1px dashed #cbd5e1;
        border-radius: 14px;
        padding: 1rem 1.15rem;
    }
    .vg-hist-item {
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: .75rem .9rem;
        margin-bottom: .65rem;
        background: #fff;
    }
    .vg-hist-item.vg-hist-estatus { border-left: 4px solid #2563eb; background: #f8fbff; }
    .vg-hist-item.vg-hist-manual { border-left: 4px solid #ca8a04; }
    .vg-hist-item.vg-hist-import { border-left: 4px solid #16a34a; }
    .vg-hist-meta { font-size: .78rem; color: #64748b; }
    .vg-hist-cambios { font-size: .82rem; margin: .4rem 0 0; padding-left: 1rem; }
    .vg-hist-cambios li { margin-bottom: .15rem; }
    .vg-arrow { color: #94a3b8; margin: 0 .35rem; }
</style>

<div class="container-fluid format_page">
    <div class="row mb-3">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center header flex-wrap gap-2">
                <div class="d-flex align-items-center">
                    <div class="header-icon me-3">
                        <i class="fa-solid fa-train"></i>
                    </div>
                    <div>
                        <h2 class="mb-0 text-marino fw-bold">Logística de vagones</h2>
                        <p class="text-muted mb-0">Importa el archivo Ferromex y consulta en vivo dónde vienen / están los vagones</p>
                    </div>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalEstatus">
                        <i class="fa-solid fa-list-check me-1"></i> Catálogo de estatus
                    </button>
                    <button type="button" class="btn btn-outline-dark btn-sm" data-bs-toggle="modal" data-bs-target="#modalColumnas">
                        <i class="fa-solid fa-table-columns me-1"></i> Configurar columnas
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

    @if(!($tablaLista ?? true))
        <div class="alert alert-warning">Falta correr la migración de vagones.</div>
    @endif

    <div class="vg-import mb-3">
        <form method="post" action="{{ route('vagones.importar') }}" enctype="multipart/form-data" class="row g-2 align-items-end">
            @csrf
            <div class="col-md-7">
                <label class="form-label fw-semibold">Importar archivo Ferromex (CSV / Excel)</label>
                <input type="file" name="archivo" class="form-control" accept=".csv,.txt,.xlsx,.xls" required>
                <div class="form-text">Se pueden importar las veces que se necesite (p. ej. cada 4 horas). Solo se actualizan vagones con cambios.</div>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-baseColor w-100">
                    <i class="fa-solid fa-file-import me-1"></i> Importar
                </button>
            </div>
        </form>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-md-2">
            <div class="vg-card">
                <div class="vg-label">Total</div>
                <div class="vg-value">{{ $resumen['total'] ?? 0 }}</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="vg-card">
                <div class="vg-label">En tránsito</div>
                <div class="vg-value text-primary">{{ $resumen['en_transito'] ?? 0 }}</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="vg-card">
                <div class="vg-label">Otro FFCC</div>
                <div class="vg-value" style="color:#b45309">{{ $resumen['en_otro_ffcc'] ?? 0 }}</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="vg-card">
                <div class="vg-label">En industria</div>
                <div class="vg-value text-success">{{ $resumen['en_industria'] ?? 0 }}</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="vg-card">
                <div class="vg-label">Remitidos</div>
                <div class="vg-value" style="color:#7e22ce">{{ $resumen['remitidos'] ?? 0 }}</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="vg-card">
                <div class="vg-label">Actualizados hoy</div>
                <div class="vg-value">{{ $resumen['actualizados_hoy'] ?? 0 }}</div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <form method="get" class="row g-2 align-items-end">
                <div class="col-md-2">
                    <label class="form-label small mb-0">Equipo</label>
                    <input type="text" name="equipo" class="form-control form-control-sm" value="{{ $filtros['equipo'] ?? '' }}" placeholder="GATX…">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-0">Estación</label>
                    <select name="estacion" class="form-select form-select-sm">
                        <option value="">Todas</option>
                        @foreach($estaciones as $e)
                            <option value="{{ $e }}" {{ ($filtros['estacion'] ?? '') === $e ? 'selected' : '' }}>{{ $e }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-0">Tipo embarque</label>
                    <select name="tipo_embarque" class="form-select form-select-sm">
                        <option value="">Todos</option>
                        @foreach($tipos as $t)
                            <option value="{{ $t }}" {{ ($filtros['tipo_embarque'] ?? '') === $t ? 'selected' : '' }}>{{ $t }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-0">Estatus viaje</label>
                    <select name="estatus_viaje" class="form-select form-select-sm">
                        <option value="">Todos</option>
                        @foreach($estatus as $es)
                            <option value="{{ $es }}" {{ ($filtros['estatus_viaje'] ?? '') === $es ? 'selected' : '' }}>{{ $es }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-0">Mostrar</label>
                    <select name="alcance" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="ultima" {{ ($filtros['alcance'] ?? 'ultima') === 'ultima' ? 'selected' : '' }}>Última importación</option>
                        <option value="todos" {{ ($filtros['alcance'] ?? 'ultima') === 'todos' ? 'selected' : '' }}>Todo el histórico</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-0">Buscar</label>
                    <input type="text" name="q" class="form-control form-control-sm" value="{{ $filtros['q'] ?? '' }}" placeholder="Origen, destino, guía…">
                </div>
                <div class="col-12 d-flex gap-1 justify-content-end">
                    <button class="btn btn-sm btn-dark" type="submit">Filtrar</button>
                    <a href="{{ route('vagones.index') }}" class="btn btn-sm btn-outline-secondary">Limpiar</a>
                </div>
            </form>
        </div>
    </div>

    @php
        $colsVista = $columnasVista ?? [];
        $primerTotal = null;
        foreach ($colsVista as $i => $c) {
            if ($c['total']) { $primerTotal = $i; break; }
        }
    @endphp

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <span class="fw-semibold">Vista en vivo</span>
            <span class="text-muted small">
                {{ method_exists($vagones, 'total') ? $vagones->total() : $vagones->count() }} registro(s)
                · Doble clic en una celda amarilla/editable para cambiarla a mano
            </span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped table-hover mb-0 vg-table">
                    <thead class="table-dark">
                        <tr>
                            <th style="width:70px;">Detalle</th>
                            @foreach($colsVista as $c)
                                <th class="{{ $c['total'] ? 'text-end' : '' }}">{{ $c['etiqueta'] }}{{ $c['editable'] ? ' ✎' : '' }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($vagones as $v)
                            @php $manuales = (array) ($v->campos_manuales ?? []); @endphp
                            <tr>
                                <td>
                                    <button type="button"
                                            class="btn btn-sm btn-outline-primary vg-btn-detalle"
                                            data-id="{{ $v->id }}"
                                            data-equipo="{{ $v->equipo }}"
                                            title="Ver historial de cambios">
                                        <i class="fa-solid fa-clock-rotate-left"></i>
                                    </button>
                                </td>
                                @foreach($colsVista as $c)
                                    @php
                                        $raw = $v->{$c['clave']};
                                        $txt = \App\Support\VagonColumnas::formatear($c['tipo'], $raw);
                                        $clase = \App\Support\VagonColumnas::claseBadge($c['clave'], $raw);
                                        $valIn = \App\Support\VagonColumnas::valorParaInput($c['tipo'], $raw);
                                        $cls = trim(
                                            ($c['negrita'] ? 'fw-semibold ' : '')
                                            .($c['alerta'] && $raw ? 'text-danger fw-semibold ' : '')
                                            .($c['total'] ? 'text-end ' : '')
                                            .($c['editable'] ? 'vg-edit ' : '')
                                            .(in_array($c['clave'], $manuales, true) ? 'vg-edited' : '')
                                        );
                                    @endphp
                                    <td class="{{ $cls }}"
                                        @if($c['editable'])
                                            data-id="{{ $v->id }}"
                                            data-campo="{{ $c['clave'] }}"
                                            data-tipo="{{ $c['tipo'] }}"
                                            data-valor="{{ $valIn }}"
                                            title="Doble clic para editar"
                                        @endif>
                                        @if($clase)
                                            <span class="badge {{ $clase }}">{{ $txt }}</span>
                                        @else
                                            {{ $txt }}
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ max(1, count($colsVista) + 1) }}" class="text-center text-muted py-4">
                                    Aún no hay vagones. Importa el archivo Ferromex para verlos aquí.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if($primerTotal !== null && $vagones->count() > 0)
                        <tfoot>
                            <tr class="table-light fw-bold">
                                <td colspan="{{ $primerTotal + 1 }}" class="text-end">
                                    TOTALES ({{ method_exists($vagones, 'total') ? $vagones->total() : $vagones->count() }} vagones)
                                </td>
                                @foreach(array_slice($colsVista, $primerTotal) as $c)
                                    @if($c['total'])
                                        <td class="text-end">{{ number_format($totales[$c['clave']] ?? 0, 2) }}</td>
                                    @else
                                        <td></td>
                                    @endif
                                @endforeach
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
            @if(method_exists($vagones, 'links'))
                <div class="p-3">{{ $vagones->links() }}</div>
            @endif
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">Últimas importaciones</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Archivo</th>
                            <th>Usuario</th>
                            <th>Leídas</th>
                            <th>Nuevos</th>
                            <th>Actualizados</th>
                            <th>Sin cambio</th>
                            <th>Errores</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($importaciones as $imp)
                            <tr>
                                <td>{{ optional($imp->created_at)->format('d/m/Y H:i') }}</td>
                                <td>{{ $imp->archivo_nombre }}</td>
                                <td>{{ optional($imp->usuario)->name ?: '—' }}</td>
                                <td>{{ $imp->filas_leidas }}</td>
                                <td>{{ $imp->insertados }}</td>
                                <td>{{ $imp->actualizados }}</td>
                                <td>{{ $imp->sin_cambio }}</td>
                                <td>{{ $imp->errores }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-3">Sin importaciones aún</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Modal: Catálogo de estatus --}}
@php
    $catTodos = $estatusCatalogoTodos ?? collect();
    $catActivos = $estatusCatalogo ?? collect();
    $clasesEst = $estatusClases ?? \App\Models\VagonEstatus::CLASES;
@endphp
<div class="modal fade" id="modalEstatus" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold mb-0">Catálogo de estatus</h5>
                    <small class="text-muted">Estos valores aparecen en el select al editar la columna Estatus.</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form method="post" action="{{ route('vagones.estatus.guardar') }}" class="row g-2 align-items-end mb-3 pb-3 border-bottom">
                    @csrf
                    <div class="col-md-5">
                        <label class="form-label small mb-0">Nombre del estatus</label>
                        <input type="text" name="nombre" class="form-control form-control-sm" maxlength="80" required placeholder="Ej. En Tránsito">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small mb-0">Color</label>
                        <select name="clase" class="form-select form-select-sm" required>
                            @foreach($clasesEst as $clase => $label)
                                <option value="{{ $clase }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-0">Orden</label>
                        <input type="number" name="orden" class="form-control form-control-sm" min="0" value="{{ ($catTodos->max('orden') ?? 0) + 1 }}">
                    </div>
                    <div class="col-md-1">
                        <button type="submit" class="btn btn-sm btn-baseColor w-100" title="Agregar">
                            <i class="fa-solid fa-plus"></i>
                        </button>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Vista</th>
                                <th>Nombre</th>
                                <th>Color</th>
                                <th style="width:80px;">Orden</th>
                                <th class="text-center">Activo</th>
                                <th style="width:100px;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($catTodos as $est)
                                <tr>
                                    <td><span class="badge {{ $est->clase }}">{{ $est->nombre }}</span></td>
                                    <td>
                                        <input type="text" form="frmEst{{ $est->id }}" name="nombre" class="form-control form-control-sm" value="{{ $est->nombre }}" maxlength="80" required>
                                    </td>
                                    <td>
                                        <select form="frmEst{{ $est->id }}" name="clase" class="form-select form-select-sm">
                                            @foreach($clasesEst as $clase => $label)
                                                <option value="{{ $clase }}" {{ $est->clase === $clase ? 'selected' : '' }}>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <input type="number" form="frmEst{{ $est->id }}" name="orden" class="form-control form-control-sm" value="{{ $est->orden }}" min="0">
                                    </td>
                                    <td class="text-center">
                                        <input type="hidden" form="frmEst{{ $est->id }}" name="activo" value="0">
                                        <input type="checkbox" form="frmEst{{ $est->id }}" class="form-check-input" name="activo" value="1" {{ $est->activo ? 'checked' : '' }}>
                                    </td>
                                    <td class="text-nowrap">
                                        <button type="submit" form="frmEst{{ $est->id }}" class="btn btn-sm btn-outline-primary" title="Guardar">
                                            <i class="fa-solid fa-floppy-disk"></i>
                                        </button>
                                        <button type="submit" form="frmEstDel{{ $est->id }}" class="btn btn-sm btn-outline-danger" title="Eliminar" onclick="return confirm('¿Eliminar este estatus del catálogo?');">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-3">Sin estatus aún. Agrega el primero arriba.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @foreach($catTodos as $est)
                    <form method="post" action="{{ route('vagones.estatus.actualizar', $est->id) }}" id="frmEst{{ $est->id }}" class="d-none">@csrf</form>
                    <form method="post" action="{{ route('vagones.estatus.eliminar', $est->id) }}" id="frmEstDel{{ $est->id }}" class="d-none">@csrf @method('DELETE')</form>
                @endforeach
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

{{-- Modal: Detalle / historial del vagón --}}
<div class="modal fade" id="modalHistorial" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold mb-0">Detalle del vagón <span id="vgHistEquipo"></span></h5>
                    <small class="text-muted">La línea actual es una sola; aquí queda cada actualización y cambio de estatus.</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="vgHistResumen" class="mb-3 small text-muted"></div>
                <div class="d-flex gap-2 mb-3 flex-wrap">
                    <button type="button" class="btn btn-sm btn-outline-secondary active" data-filtro="todos">Todos</button>
                    <button type="button" class="btn btn-sm btn-outline-primary" data-filtro="estatus">Solo estatus</button>
                    <button type="button" class="btn btn-sm btn-outline-success" data-filtro="importacion">Solo Excel</button>
                    <button type="button" class="btn btn-sm btn-outline-warning" data-filtro="manual">Solo manual</button>
                </div>
                <div id="vgHistLista" class="text-muted small">Cargando…</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

{{-- Modal: Configurar columnas (catálogo de visibilidad / edición) --}}
<div class="modal fade" id="modalColumnas" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form method="post" action="{{ route('vagones.columnas.guardar') }}" class="modal-content">
            @csrf
            <input type="hidden" name="alcance" value="{{ $filtros['alcance'] ?? 'ultima' }}">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold mb-0">Configurar columnas</h5>
                    <small class="text-muted">Elige qué se ve, qué se puede editar a mano y en qué orden.</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-2">
                    Las celdas editadas a mano se marcan en amarillo y <strong>no se sobrescriben</strong> cuando importas un archivo nuevo.
                </p>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Columna</th>
                                <th class="text-center">Ver</th>
                                <th class="text-center">Editable</th>
                                <th style="width:90px;">Orden</th>
                                <th>Nombre en tabla</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach(($columnasTodas ?? []) as $c)
                                <tr>
                                    <td class="small">{{ $c['etiqueta_default'] }} <span class="text-muted">({{ $c['clave'] }})</span></td>
                                    <td class="text-center">
                                        <input type="checkbox" class="form-check-input" name="cfg[{{ $c['clave'] }}][visible]" value="1" {{ $c['visible'] ? 'checked' : '' }}>
                                    </td>
                                    <td class="text-center">
                                        <input type="checkbox" class="form-check-input" name="cfg[{{ $c['clave'] }}][editable]" value="1" {{ $c['editable'] ? 'checked' : '' }}>
                                    </td>
                                    <td>
                                        <input type="number" min="0" class="form-control form-control-sm" name="cfg[{{ $c['clave'] }}][orden]" value="{{ $c['orden'] }}">
                                    </td>
                                    <td>
                                        <input type="text" maxlength="80" class="form-control form-control-sm" name="cfg[{{ $c['clave'] }}][etiqueta]" value="{{ $c['etiqueta'] }}">
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-baseColor btn-sm">Guardar columnas</button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    const csrf = '{{ csrf_token() }}';
    const urlCelda = '{{ url('/vagones') }}';
    const estatusOpciones = @json(($estatusCatalogo ?? collect())->map(fn ($e) => ['nombre' => $e->nombre, 'clase' => $e->clase])->values());
    let histEventos = [];
    let histFiltro = 'todos';

    function badgeHtml(texto, clase) {
        if (!texto) return '<span class="text-muted">—</span>';
        if (clase) return `<span class="badge ${clase}">${texto}</span>`;
        return texto;
    }

    function renderHistorial() {
        const lista = document.getElementById('vgHistLista');
        let items = histEventos;
        if (histFiltro === 'estatus') items = items.filter(e => e.cambio_estatus);
        else if (histFiltro === 'importacion') items = items.filter(e => e.origen === 'importacion');
        else if (histFiltro === 'manual') items = items.filter(e => e.origen === 'manual');

        if (!items.length) {
            lista.innerHTML = '<div class="text-center text-muted py-4">Sin eventos en este filtro.</div>';
            return;
        }

        lista.innerHTML = items.map(e => {
            const cls = e.cambio_estatus ? 'vg-hist-estatus'
                : (e.origen === 'manual' ? 'vg-hist-manual' : 'vg-hist-import');
            let estatusBlock = '';
            if (e.cambio_estatus) {
                const parts = [];
                if ((e.estatus_viaje_anterior || '') !== (e.estatus_viaje_nuevo || '')) {
                    parts.push(`Estatus: ${badgeHtml(e.estatus_viaje_anterior || '—', e.estatus_viaje_anterior_clase)}
                        <span class="vg-arrow">→</span>
                        ${badgeHtml(e.estatus_viaje_nuevo || '—', e.estatus_viaje_nuevo_clase)}`);
                }
                if ((e.tipo_embarque_anterior || '') !== (e.tipo_embarque_nuevo || '')) {
                    parts.push(`Tipo: ${badgeHtml(e.tipo_embarque_anterior || '—', e.tipo_embarque_anterior_clase)}
                        <span class="vg-arrow">→</span>
                        ${badgeHtml(e.tipo_embarque_nuevo || '—', e.tipo_embarque_nuevo_clase)}`);
                }
                if (parts.length) {
                    estatusBlock = `<div class="mt-2">${parts.join('<br>')}</div>`;
                }
            }
            // Estatus/tipo ya se muestran arriba cuando hay cambio_estatus
            const cambiosVisibles = (e.cambios || []).filter(c => {
                if (e.cambio_estatus && (c.campo === 'estatus_viaje' || c.campo === 'tipo_embarque')) return false;
                return true;
            });
            const listaCambios = cambiosVisibles.length
                ? `<ul class="vg-hist-cambios">${cambiosVisibles.map(c =>
                    `<li><strong>${c.etiqueta}:</strong> ${c.anterior_txt || '—'} <span class="vg-arrow">→</span> ${c.nuevo_txt || '—'}</li>`
                ).join('')}</ul>`
                : '';

            return `<div class="vg-hist-item ${cls}" data-origen="${e.origen}" data-estatus="${e.cambio_estatus ? 1 : 0}">
                <div class="d-flex justify-content-between gap-2 flex-wrap">
                    <div>
                        <strong>${e.origen_txt}</strong>
                        ${e.cambio_estatus ? ' <span class="badge bg-primary">Cambio de estatus</span>' : ''}
                    </div>
                    <div class="vg-hist-meta">${e.fecha}</div>
                </div>
                <div class="vg-hist-meta mt-1">
                    ${e.archivo ? 'Archivo: ' + e.archivo + ' · ' : ''}
                    ${e.usuario ? 'Usuario: ' + e.usuario : (e.origen === 'importacion' ? 'Importación' : '')}
                </div>
                ${estatusBlock}
                ${listaCambios}
            </div>`;
        }).join('');
    }

    document.querySelectorAll('#modalHistorial [data-filtro]').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('#modalHistorial [data-filtro]').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            histFiltro = btn.dataset.filtro;
            renderHistorial();
        });
    });

    document.querySelectorAll('.vg-btn-detalle').forEach(btn => {
        btn.addEventListener('click', async () => {
            const id = btn.dataset.id;
            const equipo = btn.dataset.equipo;
            document.getElementById('vgHistEquipo').textContent = equipo || '';
            document.getElementById('vgHistResumen').textContent = '';
            document.getElementById('vgHistLista').innerHTML = '<div class="text-center text-muted py-4">Cargando historial…</div>';
            histFiltro = 'todos';
            document.querySelectorAll('#modalHistorial [data-filtro]').forEach(b => {
                b.classList.toggle('active', b.dataset.filtro === 'todos');
            });

            const modalEl = document.getElementById('modalHistorial');
            const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
            modal.show();

            try {
                const res = await fetch(`${urlCelda}/${id}/historial`, {
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                });
                const data = await res.json();
                if (!res.ok || !data.ok) {
                    document.getElementById('vgHistLista').innerHTML = '<div class="text-danger">No se pudo cargar el historial.</div>';
                    return;
                }
                const v = data.vagon || {};
                document.getElementById('vgHistResumen').textContent =
                    `Actual: ${v.tipo_embarque || '—'} · ${v.estatus_viaje || '—'} · Estación ${v.estacion || '—'} · Últ. act. ${v.ultima_actualizacion || '—'}`;
                histEventos = data.eventos || [];
                if (!histEventos.length) {
                    document.getElementById('vgHistLista').innerHTML =
                        '<div class="text-center text-muted py-4">Aún no hay historial. Se irá llenando cuando el Excel traiga cambios o edites a mano.</div>';
                    return;
                }
                renderHistorial();
            } catch (e) {
                document.getElementById('vgHistLista').innerHTML = '<div class="text-danger">Error de conexión al cargar el detalle.</div>';
            }
        });
    });

    document.querySelectorAll('td.vg-edit').forEach(td => {
        td.addEventListener('dblclick', () => {
            if (td.querySelector('input, select')) return;

            const tipo = td.dataset.tipo;
            const id = td.dataset.id;
            const campo = td.dataset.campo;
            const original = td.dataset.valor || '';
            const prevHtml = td.innerHTML;
            const prevClass = td.className;
            let terminado = false;

            let input;
            if (tipo === 'select_estatus' || campo === 'estatus_viaje') {
                input = document.createElement('select');
                input.className = 'form-select form-select-sm';
                const empty = document.createElement('option');
                empty.value = '';
                empty.textContent = '— Sin estatus —';
                input.appendChild(empty);
                (estatusOpciones || []).forEach(op => {
                    const o = document.createElement('option');
                    o.value = op.nombre;
                    o.textContent = op.nombre;
                    if (op.nombre === original) o.selected = true;
                    input.appendChild(o);
                });
                if (original && !Array.from(input.options).some(o => o.value === original)) {
                    const o = document.createElement('option');
                    o.value = original;
                    o.textContent = original + ' (fuera de catálogo)';
                    o.selected = true;
                    input.appendChild(o);
                }
            } else {
                input = document.createElement('input');
                input.className = 'form-control form-control-sm';
                input.type = tipo === 'fecha' ? 'datetime-local' : (tipo === 'numero' ? 'number' : 'text');
                if (tipo === 'numero') input.step = '0.01';
                input.value = original;
            }

            td.innerHTML = '';
            td.appendChild(input);
            input.focus();

            const cancelar = () => {
                if (terminado) return;
                terminado = true;
                td.innerHTML = prevHtml;
                td.className = prevClass;
            };

            const guardar = async () => {
                if (terminado) return;
                if (input.value === original) return cancelar();
                terminado = true;
                td.classList.add('vg-saving');
                try {
                    const res = await fetch(`${urlCelda}/${id}/celda`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                        body: JSON.stringify({ campo, valor: input.value }),
                    });
                    const data = await res.json();
                    if (!res.ok || !data.ok) {
                        alert(data.message || 'No se pudo guardar la celda.');
                        td.innerHTML = prevHtml;
                        td.className = prevClass;
                        return;
                    }
                    td.dataset.valor = data.valor_input || '';
                    const txt = data.texto;
                    td.innerHTML = data.clase
                        ? `<span class="badge ${data.clase}"></span>`
                        : '';
                    if (data.clase) {
                        td.querySelector('span').textContent = txt;
                    } else {
                        td.textContent = txt;
                    }
                    td.classList.remove('vg-saving');
                    td.classList.add('vg-edited');
                } catch (e) {
                    alert('Error de conexión al guardar la celda.');
                    td.innerHTML = prevHtml;
                    td.className = prevClass;
                }
            };

            input.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') { e.preventDefault(); input.blur(); }
                if (e.key === 'Escape') { e.preventDefault(); cancelar(); }
            });
            if (input.tagName === 'SELECT') {
                input.addEventListener('change', guardar);
            } else {
                input.addEventListener('blur', guardar);
            }
        });
    });
})();
</script>
@endsection
