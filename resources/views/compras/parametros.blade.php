@extends('layouts.app')
@section('content')
<link href="{{ asset('css/vistas.css') }}" rel="stylesheet">

<style>
    .cp-group {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        padding: 1.1rem 1.25rem;
        margin-bottom: 1rem;
    }
    .cp-group h3 {
        font-size: 1.05rem;
        font-weight: 700;
        color: #0f172a;
        margin: 0 0 .85rem;
    }
    .cp-help {
        font-size: .8rem;
        color: #64748b;
    }
</style>

<div class="container-fluid format_page">
    <div class="row mb-3">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center header flex-wrap gap-2">
                <div class="d-flex align-items-center">
                    <div class="header-icon me-3">
                        <i class="fa-solid fa-sliders"></i>
                    </div>
                    <div>
                        <h2 class="mb-0 text-marino fw-bold">Parámetros de compras</h2>
                        <p class="text-muted mb-0">Metas, semáforos y alertas del dashboard (editables por Compras)</p>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('compras.dashboard') }}" class="btn btn-outline-secondary btn-sm">Dashboard</a>
                    <a href="{{ route('compras.reportes.index') }}" class="btn btn-outline-secondary btn-sm">Reportes</a>
                </div>
            </div>
        </div>
    </div>

    @if(session('successBD'))
        <div class="alert alert-success">{{ session('successBD') }}</div>
    @endif

    @if(empty($grupos))
        <div class="alert alert-warning">No hay parámetros cargados. Ejecuta las migraciones de compras.</div>
    @else
        <form method="post" action="{{ route('compras.parametros.update') }}">
            @csrf
            @foreach($grupos as $grupo => $items)
                <div class="cp-group">
                    <h3>{{ $grupo }}</h3>
                    <div class="row g-3">
                        @foreach($items as $p)
                            <div class="col-md-6 col-xl-4">
                                <label class="form-label fw-semibold" for="p_{{ $p->clave }}">{{ $p->etiqueta }}</label>
                                <div class="input-group">
                                    @if($p->tipo === 'money')
                                        <span class="input-group-text">MXN</span>
                                    @endif
                                    <input
                                        type="number"
                                        step="{{ $p->tipo === 'integer' ? '1' : '0.01' }}"
                                        class="form-control"
                                        id="p_{{ $p->clave }}"
                                        name="params[{{ $p->clave }}]"
                                        value="{{ $p->valor }}"
                                    >
                                    @if($p->tipo === 'percent')
                                        <span class="input-group-text">%</span>
                                    @elseif($p->tipo === 'integer' && str_contains($p->clave, 'dia'))
                                        <span class="input-group-text">días</span>
                                    @elseif($p->tipo === 'integer' && str_contains($p->clave, 'polling'))
                                        <span class="input-group-text">seg</span>
                                    @elseif($p->tipo === 'integer' && str_contains($p->clave, 'ciclo'))
                                        <span class="input-group-text">días</span>
                                    @endif
                                </div>
                                @if(!empty($p->ayuda))
                                    <div class="cp-help mt-1">{{ $p->ayuda }}</div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach

            <div class="d-flex justify-content-end gap-2 mb-4">
                <a href="{{ route('compras.dashboard') }}" class="btn btn-outline-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Guardar parámetros
                </button>
            </div>
        </form>
    @endif
</div>
@endsection
