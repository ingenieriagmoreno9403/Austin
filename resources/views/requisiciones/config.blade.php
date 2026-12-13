@extends('layouts.app')

@section('content')
<link href="{{ asset('css/vistas.css') }}" rel="stylesheet">
<style>
    .req-config { width: 100%; max-width: none; }
    .req-card { background:#fff; border:1px solid #e5e7eb; border-radius:14px; padding:1rem; margin-bottom:.9rem; }
    .req-card h3 { font-size:.95rem; font-weight:800; margin:0 0 .75rem; }
    .req-config .req-field-end {
        display: flex;
        align-items: center;
        min-height: 38px;
    }
    .req-config .req-field-end--sm { min-height: 31px; }
    .req-config .req-field-end .form-check { margin: 0; }
</style>

<div class="container-fluid format_page req-config">
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center header flex-wrap gap-2">
                <div class="d-flex align-items-center">
                    <div class="header-icon me-3">
                        <i class="fa-solid fa-route"></i>
                    </div>
                    <div>
                        <div class="mb-1">
                            <a href="{{ route('requisiciones.index') }}" class="text-muted text-decoration-none small">
                                <i class="fa-solid fa-chevron-left me-1"></i>Requisiciones
                            </a>
                        </div>
                        <h2 class="mb-0 text-marino fw-bold">Plantilla de rutas</h2>
                        <p class="text-muted mb-0">
                            Aplica al enviar una requisición nueva. La obligatoriedad de una ya en curso se ajusta en su detalle.
                        </p>
                    </div>
                </div>
                <div class="header-actions d-flex align-items-center gap-2">
                    <a href="{{ route('requisiciones.index') }}" class="btn btn-outline-secondary">
                        <i class="fa-solid fa-arrow-left me-1"></i> Volver
                    </a>
                </div>
            </div>
        </div>
    </div>

    @if(session('success')) <div class="alert alert-success py-2">{{ session('success') }}</div> @endif
    <div class="alert alert-info py-2">
        Para quitar un nivel obligatorio de una requisición concreta (ej. REQ-AUTH…), abre esa requisición y usa
        <strong>Niveles de esta requisición</strong>. Si con eso ya queda autorizada, pasa a Licitaciones.
    </div>

    <div class="req-card">
        <h3>Nueva ruta</h3>
        <form method="post" action="{{ route('requisiciones.config.rutas.store') }}" class="row g-2 align-items-end">
            @csrf
            <div class="col-md-4">
                <label class="form-label">Nombre</label>
                <input type="text" name="nombre" class="form-control" required placeholder="Ej. Ruta Mantenimiento">
            </div>
            <div class="col-md-3">
                <label class="form-label">Departamento (opcional)</label>
                <input type="text" name="departamento" class="form-control" placeholder="Vacío = genérica">
            </div>
            <div class="col-md-2">
                <div class="req-field-end">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="es_default" value="1" id="es_default">
                        <label class="form-check-label" for="es_default">Default</label>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <button class="btn btn-dark">Crear ruta</button>
            </div>
        </form>
    </div>

    @foreach($rutas as $ruta)
        <div class="req-card">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h3 class="mb-0">{{ $ruta->nombre }}
                    @if($ruta->es_default)<span class="badge bg-dark ms-1">Default</span>@endif
                    @if($ruta->departamento)<span class="badge bg-secondary ms-1">{{ $ruta->departamento }}</span>@endif
                </h3>
                <span class="text-muted" style="font-size:.8rem">{{ $ruta->activo ? 'Activa' : 'Inactiva' }}</span>
            </div>

            @foreach($ruta->niveles as $nivel)
                <form method="post" action="{{ route('requisiciones.config.niveles.update', $nivel->id) }}" class="border rounded-3 p-2 mb-2">
                    @csrf
                    @method('PUT')
                    <div class="row g-2 align-items-end">
                        <div class="col-md-1"><strong>{{ $nivel->orden }}</strong></div>
                        <div class="col-md-3">
                            <label class="form-label">Nivel</label>
                            <input type="text" name="nombre_nivel" class="form-control form-control-sm" value="{{ $nivel->nombre_nivel }}" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Responsable</label>
                            <select name="responsable_user_id" class="form-select form-select-sm">
                                <option value="">— Sin asignar —</option>
                                @foreach($users as $u)
                                    <option value="{{ $u->id }}" {{ (int) $nivel->responsable_user_id === (int) $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Suplente</label>
                            <select name="suplente_user_id" class="form-select form-select-sm">
                                <option value="">—</option>
                                @foreach($users as $u)
                                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-1">
                            <div class="req-field-end req-field-end--sm">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="obligatorio" value="1" id="ob-{{ $nivel->id }}" {{ $nivel->obligatorio ? 'checked' : '' }}>
                                    <label class="form-check-label" for="ob-{{ $nivel->id }}">Oblig.</label>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <button class="btn btn-sm btn-outline-dark">Guardar</button>
                        </div>
                    </div>
                    @if($nivel->suplentes->count())
                        <div class="mt-1 text-muted" style="font-size:.75rem">
                            Suplentes: {{ $nivel->suplentes->map(function ($s) { return optional($s->usuario)->name; })->filter()->implode(', ') }}
                        </div>
                    @endif
                </form>
            @endforeach
        </div>
    @endforeach
</div>
@endsection
