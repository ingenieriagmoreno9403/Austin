@extends('layouts.app')
@section('content')
<link href="{{ asset('css/vistas.css') }}" rel="stylesheet">

@php
    $c = $expediente['contadores'] ?? ['requisiciones'=>0,'licitaciones'=>0,'ordenes'=>0,'monto_oc'=>0];
@endphp

<div class="container-fluid format_page">
    <div class="row mb-3">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center header flex-wrap gap-2">
                <div class="d-flex align-items-center">
                    <div class="header-icon me-3">
                        <i class="fa-solid fa-folder-open"></i>
                    </div>
                    <div>
                        <div class="mb-1">
                            <a href="{{ route('compras.proyectos.index') }}" class="text-muted text-decoration-none fs-8">
                                <i class="fa-solid fa-chevron-left me-1"></i>Proyectos de compra
                            </a>
                        </div>
                        <h2 class="mb-0 text-marino fw-bold">{{ $proyecto->folio }} · {{ $proyecto->nombre }}</h2>
                        <p class="text-muted mb-0">Expediente de documentos relacionados</p>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <form action="{{ route('compras.proyectos.toggle', $proyecto->id) }}" method="post">
                        @csrf
                        <button type="submit" class="btn btn-sm {{ $proyecto->esta_activo ? 'btn-warning' : 'btn-success' }}">
                            {{ $proyecto->esta_activo ? 'Inactivar' : 'Activar' }}
                        </button>
                    </form>
                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalEditarProyecto">
                        <i class="fa-solid fa-pen me-1"></i> Editar
                    </button>
                </div>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success py-2">{{ session('success') }}</div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Requisiciones</div>
                    <div class="fs-3 fw-bold">{{ $c['requisiciones'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Licitaciones</div>
                    <div class="fs-3 fw-bold">{{ $c['licitaciones'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Órdenes de compra</div>
                    <div class="fs-3 fw-bold">{{ $c['ordenes'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Monto OC</div>
                    <div class="fs-4 fw-bold text-success">${{ number_format($c['monto_oc'], 2) }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <div class="row g-2 small">
                <div class="col-md-4"><strong>Estado:</strong>
                    <span class="badge {{ $proyecto->esta_activo ? 'bg-success' : 'bg-secondary' }}">{{ $proyecto->estado_label }}</span>
                </div>
                <div class="col-md-4"><strong>Responsable:</strong> {{ $proyecto->responsable->name ?? '—' }}</div>
                <div class="col-md-4"><strong>Periodo:</strong>
                    {{ optional($proyecto->fecha_inicio)->format('d/m/Y') ?: '—' }}
                    →
                    {{ optional($proyecto->fecha_fin)->format('d/m/Y') ?: '—' }}
                </div>
                @if($proyecto->descripcion)
                    <div class="col-12"><strong>Descripción:</strong> {{ $proyecto->descripcion }}</div>
                @endif
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white fw-semibold">Requisiciones</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead><tr><th>Folio</th><th>Estado</th><th>Prioridad</th><th>Solicitud</th><th>Requerida</th><th></th></tr></thead>
                    <tbody>
                        @forelse($expediente['requisiciones'] as $r)
                            <tr>
                                <td>{{ $r->folio }}</td>
                                <td>{{ $r->estado }}</td>
                                <td>{{ $r->prioridad }}</td>
                                <td>{{ $r->fecha_solicitud ? \Carbon\Carbon::parse($r->fecha_solicitud)->format('d/m/Y') : '—' }}</td>
                                <td>{{ $r->fecha_requerida ? \Carbon\Carbon::parse($r->fecha_requerida)->format('d/m/Y') : '—' }}</td>
                                <td class="text-end">
                                    <a href="{{ route('requisiciones.show', $r->id) }}" class="btn btn-sm btn-outline-primary">Ver</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-3">Sin requisiciones relacionadas</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white fw-semibold">Licitaciones</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead><tr><th>Folio</th><th>Nombre</th><th>Estado</th><th>Creación</th><th>Límite</th><th></th></tr></thead>
                    <tbody>
                        @forelse($expediente['licitaciones'] as $l)
                            <tr>
                                <td>{{ $l->folio }}</td>
                                <td>{{ $l->nombre }}</td>
                                <td>{{ $l->estado }}</td>
                                <td>{{ $l->fecha_creacion ? \Carbon\Carbon::parse($l->fecha_creacion)->format('d/m/Y') : '—' }}</td>
                                <td>{{ $l->fecha_limite ? \Carbon\Carbon::parse($l->fecha_limite)->format('d/m/Y') : '—' }}</td>
                                <td class="text-end">
                                    <a href="{{ route('licitaciones.editar', $l->id) }}" class="btn btn-sm btn-outline-primary">Ver</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-3">Sin licitaciones relacionadas</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white fw-semibold">Órdenes de compra</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead><tr><th>Folio</th><th>Nombre</th><th>Proveedor</th><th>Estado</th><th>Monto</th><th></th></tr></thead>
                    <tbody>
                        @forelse($expediente['ordenes'] as $o)
                            <tr>
                                <td>{{ $o->folio }}</td>
                                <td>{{ $o->nombre }}</td>
                                <td>{{ $o->proveedor ?: '—' }}</td>
                                <td>{{ $o->estado }}</td>
                                <td>${{ number_format((float) $o->monto, 2) }}</td>
                                <td class="text-end">
                                    <a href="{{ route('ordcompras.editar', $o->id) }}" class="btn btn-sm btn-outline-primary">Ver</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-3">Sin órdenes relacionadas</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalEditarProyecto" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="post" action="{{ route('compras.proyectos.update', $proyecto->id) }}">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title">Editar {{ $proyecto->folio }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Nombre <span class="text-danger">*</span></label>
                            <input type="text" name="nombre" class="form-control" required maxlength="160" value="{{ old('nombre', $proyecto->nombre) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Estado</label>
                            <select name="estado" class="form-select">
                                <option value="A" {{ $proyecto->estado === 'A' ? 'selected' : '' }}>Activo</option>
                                <option value="I" {{ $proyecto->estado === 'I' ? 'selected' : '' }}>Inactivo</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Responsable</label>
                            <select name="responsable_id" class="form-select">
                                <option value="">Sin asignar</option>
                                @foreach($usuarios as $u)
                                    <option value="{{ $u->id }}" {{ (int) $proyecto->responsable_id === (int) $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Inicio</label>
                            <input type="date" name="fecha_inicio" class="form-control" value="{{ old('fecha_inicio', optional($proyecto->fecha_inicio)->format('Y-m-d')) }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Fin</label>
                            <input type="date" name="fecha_fin" class="form-control" value="{{ old('fecha_fin', optional($proyecto->fecha_fin)->format('Y-m-d')) }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Descripción</label>
                            <textarea name="descripcion" class="form-control" rows="3" maxlength="5000">{{ old('descripcion', $proyecto->descripcion) }}</textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-baseColor">Guardar cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
