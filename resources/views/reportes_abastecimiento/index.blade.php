@extends('layouts.app')
@section('content')
<link href="{{ asset('css/vistas.css') }}" rel="stylesheet">

<style>
    .reportes-abast-page .reporte-card {
        display: flex;
        flex-direction: column;
        height: 100%;
        min-height: 178px;
        text-decoration: none;
        color: inherit;
        border: 1px solid var(--card-border, rgba(17, 24, 39, 0.09));
        border-radius: 14px;
        background: #fff;
        box-shadow: 0 2px 12px rgba(17, 24, 39, 0.06);
        transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
    }
    .reportes-abast-page a.reporte-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 22px rgba(17, 24, 39, 0.1);
        color: inherit;
    }
    .reportes-abast-page .reporte-card.is-disabled {
        opacity: .62;
        cursor: not-allowed;
    }
    .reportes-abast-page .reporte-card-body {
        padding: 1.25rem;
        display: flex;
        flex-direction: column;
        flex-grow: 1;
        gap: .85rem;
    }
    .reportes-abast-page .reporte-card-top {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
    }
    .reportes-abast-page .reporte-icon {
        width: 52px;
        height: 52px;
        border-radius: 14px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #fff;
        font-size: 1.3rem;
    }
    .reportes-abast-page .reporte-title {
        font-size: 1.05rem;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
    }
    .reportes-abast-page .reporte-desc {
        color: #64748b;
        font-size: .85rem;
        margin: 0;
        line-height: 1.45;
        flex-grow: 1;
    }
    .reportes-abast-page .reporte-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .5rem;
        font-size: .78rem;
        font-weight: 600;
    }
</style>

@php
    $disponibles = collect($reportes)->where('activo', true)->count();
@endphp

<div class="container-fluid format_page reportes-abast-page">
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center header flex-wrap gap-2">
                <div class="d-flex align-items-center">
                    <div class="header-icon me-3">
                        <i class="fa-solid fa-chart-column"></i>
                    </div>
                    <div>
                        <h2 class="mb-0 text-marino fw-bold">Reportes de abastecimiento</h2>
                        <p class="text-muted mb-0">
                            Programa de venta, producción y nitrato — {{ $disponibles }} de {{ count($reportes) }} disponibles
                        </p>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a class="btn btn-outline-secondary btn-sm" href="{{ route('programacion-embarques.index') }}">Embarques</a>
                    <a class="btn btn-outline-secondary btn-sm" href="{{ route('resumen.programa.embarque') }}">Resumen de embarque</a>
                    <a class="btn btn-outline-secondary btn-sm" href="{{ route('programa-produccion.index') }}">Producción</a>
                </div>
            </div>
        </div>
    </div>

    @if (session('warning'))
        <div class="alert alert-warning">{{ session('warning') }}</div>
    @endif

    <div class="row g-3 g-lg-4">
        @foreach ($reportes as $reporte)
            <div class="col-md-6 col-xl-3">
                @if (!empty($reporte['activo']) && !empty($reporte['ruta']))
                    <a href="{{ $reporte['ruta'] }}" class="reporte-card">
                @else
                    <div class="reporte-card is-disabled" title="Próximamente">
                @endif
                        <div class="reporte-card-body">
                            <div class="reporte-card-top">
                                <span class="reporte-icon" style="background: {{ $reporte['color'] }};">
                                    <i class="fa-solid {{ $reporte['icono'] }}"></i>
                                </span>
                            </div>
                            <h3 class="reporte-title">{{ $reporte['titulo'] }}</h3>
                            <p class="reporte-desc">{{ $reporte['descripcion'] }}</p>
                            <div class="reporte-footer">
                                @if (!empty($reporte['activo']))
                                    <span class="text-primary">Abrir reporte</span>
                                    <span class="badge bg-success">Disponible</span>
                                @else
                                    <span class="text-muted">Siguiente etapa</span>
                                    <span class="badge bg-secondary">En construcción</span>
                                @endif
                            </div>
                        </div>
                @if (!empty($reporte['activo']) && !empty($reporte['ruta']))
                    </a>
                @else
                    </div>
                @endif
            </div>
        @endforeach
    </div>
</div>
@endsection
