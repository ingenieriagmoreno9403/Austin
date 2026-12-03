@extends('layouts.app')
@section('content')
<link href="{{ asset('css/vistas.css') }}" rel="stylesheet">

<div class="container-fluid format_page">
    <div class="row mb-3">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center header flex-wrap gap-2">
                <div class="d-flex align-items-center">
                    <div class="header-icon me-3">
                        <i class="fa-solid fa-diagram-project"></i>
                    </div>
                    <div>
                        <h2 class="mb-0 text-marino fw-bold">Proyectos de compra</h2>
                        <p class="text-muted mb-0">Catálogo y expediente de requisiciones, licitaciones y OC relacionadas</p>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('compras.dashboard') }}" class="btn btn-outline-secondary btn-sm">Dashboard</a>
                    <button type="button" class="btn btn-baseColor btn-sm" data-bs-toggle="modal" data-bs-target="#modalNuevoProyecto">
                        <i class="fa-solid fa-plus me-1"></i> Nuevo proyecto
                    </button>
                </div>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success py-2">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger py-2">
            <ul class="mb-0 ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle" id="tablaProyectosCompra">
                    <thead class="table-dark">
                        <tr>
                            <th>Folio</th>
                            <th>Nombre</th>
                            <th>Responsable</th>
                            <th>Fechas</th>
                            <th>Reqs</th>
                            <th>Lics</th>
                            <th>OCs</th>
                            <th>Monto OC</th>
                            <th>Estado</th>
                            <th class="text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($proyectos as $p)
                            @php $c = $resumen[$p->id] ?? ['requisiciones'=>0,'licitaciones'=>0,'ordenes'=>0,'monto_oc'=>0]; @endphp
                            <tr class="{{ $p->esta_activo ? '' : 'table-secondary' }}">
                                <td><span class="badge bg-secondary">{{ $p->folio }}</span></td>
                                <td class="fw-semibold">{{ $p->nombre }}</td>
                                <td>{{ $p->responsable->name ?? '—' }}</td>
                                <td class="small text-muted">
                                    {{ optional($p->fecha_inicio)->format('d/m/Y') ?: '—' }}
                                    →
                                    {{ optional($p->fecha_fin)->format('d/m/Y') ?: '—' }}
                                </td>
                                <td>{{ $c['requisiciones'] }}</td>
                                <td>{{ $c['licitaciones'] }}</td>
                                <td>{{ $c['ordenes'] }}</td>
                                <td class="text-nowrap">${{ number_format($c['monto_oc'], 2) }}</td>
                                <td>
                                    <span class="badge {{ $p->esta_activo ? 'bg-success' : 'bg-secondary' }}">
                                        {{ $p->estado_label }}
                                    </span>
                                </td>
                                <td class="text-center text-nowrap">
                                    <a href="{{ route('compras.proyectos.show', $p->id) }}" class="btn btn-sm btn-outline-primary" title="Expediente">
                                        <i class="fa-solid fa-folder-open"></i>
                                    </a>
                                    <form action="{{ route('compras.proyectos.toggle', $p->id) }}" method="post" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm {{ $p->esta_activo ? 'btn-warning' : 'btn-success' }}"
                                                title="{{ $p->esta_activo ? 'Inactivar' : 'Activar' }}">
                                            <i class="fa-solid {{ $p->esta_activo ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center text-muted py-4">
                                    Aún no hay proyectos. Crea el primero para empezar a relacionar documentos.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalNuevoProyecto" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="post" action="{{ route('compras.proyectos.store') }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Nuevo proyecto de compra</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Nombre <span class="text-danger">*</span></label>
                            <input type="text" name="nombre" class="form-control" required maxlength="160" value="{{ old('nombre') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Estado</label>
                            <select name="estado" class="form-select">
                                <option value="A" selected>Activo</option>
                                <option value="I">Inactivo</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Responsable</label>
                            <select name="responsable_id" class="form-select">
                                <option value="">Sin asignar</option>
                                @foreach($usuarios as $u)
                                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Inicio</label>
                            <input type="date" name="fecha_inicio" class="form-control" value="{{ old('fecha_inicio') }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Fin</label>
                            <input type="date" name="fecha_fin" class="form-control" value="{{ old('fecha_fin') }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Descripción</label>
                            <textarea name="descripcion" class="form-control" rows="3" maxlength="5000">{{ old('descripcion') }}</textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-baseColor">Guardar proyecto</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
