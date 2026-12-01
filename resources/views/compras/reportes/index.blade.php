@extends('layouts.app')
@section('content')
<link href="{{ asset('css/vistas.css') }}" rel="stylesheet">

<style>
    .cr-card {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        padding: 1rem 1.1rem;
        height: 100%;
        transition: box-shadow .15s ease, border-color .15s ease;
        text-decoration: none;
        color: inherit;
        display: block;
    }
    .cr-card:hover {
        border-color: #94a3b8;
        box-shadow: 0 8px 24px rgba(15, 23, 42, .08);
        color: inherit;
    }
    .cr-card i {
        font-size: 1.25rem;
        color: #1e3a5f;
    }
    .cr-card h3 {
        font-size: 1rem;
        font-weight: 700;
        color: #0f172a;
        margin: .55rem 0 .35rem;
    }
    .cr-card p {
        font-size: .85rem;
        color: #64748b;
        margin: 0;
    }
</style>

<div class="container-fluid format_page">
    <div class="row mb-3">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center header flex-wrap gap-2">
                <div class="d-flex align-items-center">
                    <div class="header-icon me-3">
                        <i class="fa-solid fa-chart-column"></i>
                    </div>
                    <div>
                        <h2 class="mb-0 text-marino fw-bold">Reportes de compras</h2>
                        <p class="text-muted mb-0">KPIs y reportes del módulo de compras</p>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('compras.historial_proveedores') }}" class="btn btn-outline-secondary btn-sm">Historial proveedores</a>
                    <a href="{{ route('compras.reporte_no_existencias.index') }}" class="btn btn-outline-secondary btn-sm">No existencias</a>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        @foreach($catalogo as $item)
            <div class="col-md-6 col-xl-4">
                <a class="cr-card" href="{{ route('compras.reportes.show', $item['clave']) }}">
                    <i class="fa-solid {{ $item['icono'] }}"></i>
                    <h3>{{ $item['titulo'] }}</h3>
                    <p>{{ $item['descripcion'] }}</p>
                </a>
            </div>
        @endforeach
    </div>
</div>
@endsection
