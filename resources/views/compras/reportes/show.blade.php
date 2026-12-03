@extends('layouts.app')
@section('content')
<link href="{{ asset('css/vistas.css') }}" rel="stylesheet">

<style>
    .cr-kpi {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        padding: .85rem 1rem;
        height: 100%;
    }
    .cr-kpi small {
        display: block;
        color: #6b7280;
        font-size: .72rem;
        font-weight: 700;
        letter-spacing: .04em;
        text-transform: uppercase;
    }
    .cr-kpi strong { font-size: 1.2rem; }
    .cr-kpi.ok strong { color: #15803d; }
    .cr-kpi.warn strong { color: #a16207; }
    .cr-kpi.bad strong { color: #b91c1c; }
    .cr-filters {
        background: #f9fafb;
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        padding: .75rem .9rem;
    }
    .pareto-bar-wrap {
        height: 10px;
        background: #eef2f7;
        border-radius: 999px;
        overflow: hidden;
        min-width: 120px;
    }
    .pareto-bar {
        height: 100%;
        background: #16a34a;
        border-radius: 999px;
    }
    .pareto-80 {
        display: inline-flex;
        align-items: center;
        gap: .25rem;
        background: #e0f2fe;
        color: #0369a1;
        border-radius: 999px;
        padding: .1rem .45rem;
        font-size: .72rem;
        font-weight: 700;
        margin-left: .35rem;
    }
    .pareto-foot {
        font-size: .8rem;
        color: #64748b;
    }
</style>

@php
    $meta = $reporte['meta'] ?? [];
    $sinPeriodo = !empty($reporte['sin_periodo']);
    $kpis = $reporte['kpis'] ?? [];
    $columnas = $reporte['columnas'] ?? [];
    $filas = $reporte['filas'] ?? [];
    $esPareto = ($reporte['vista'] ?? '') === 'pareto';
    $pareto = $reporte['pareto'] ?? [];
@endphp

<div class="container-fluid format_page">
    <div class="row mb-3">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 header">
                <div>
                    <a href="{{ route('compras.reportes.index') }}" class="text-muted text-decoration-none small">
                        ← Reportes de compras
                    </a>
                    <h2 class="mb-1 text-marino fw-bold">{{ $meta['titulo'] ?? 'Reporte' }}</h2>
                    <p class="text-muted mb-0">
                        @if($esPareto)
                            Gasto del periodo; la marca indica el 80 % acumulado
                        @else
                            {{ $meta['descripcion'] ?? '' }}
                        @endif
                    </p>
                </div>
                @if($esPareto && !empty($reporte['toggle_url']))
                    <a href="{{ $reporte['toggle_url'] }}?desde={{ urlencode($desde) }}&hasta={{ urlencode($hasta) }}" class="fw-semibold text-success text-decoration-none">
                        {{ $reporte['toggle_label'] ?? 'Cambiar vista' }} →
                    </a>
                @endif
            </div>
        </div>
    </div>

    @unless($sinPeriodo)
        <form method="get" class="cr-filters mb-3">
            <div class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small mb-1">Desde</label>
                    <input type="date" name="desde" class="form-control form-control-sm" value="{{ $desde }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1">Hasta</label>
                    <input type="date" name="hasta" class="form-control form-control-sm" value="{{ $hasta }}">
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-baseColor btn-sm">Aplicar periodo</button>
                </div>
            </div>
        </form>
    @endunless

    @if(!empty($reporte['nota']) && !$esPareto)
        <div class="alert alert-info py-2 small">{{ $reporte['nota'] }}</div>
    @endif

    @if($kpis)
        <div class="row g-2 mb-3">
            @foreach($kpis as $k)
                <div class="col-6 col-md-3">
                    <div class="cr-kpi {{ $k['tone'] ?? 'neutral' }}">
                        <small>{{ $k['label'] }}</small>
                        <strong>{{ $k['value'] }}</strong>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <div class="card shadow-sm">
        <div class="card-body">
            @if($esPareto)
                @if(empty($pareto))
                    <div class="text-muted small mb-0">Sin datos para este reporte en el periodo.</div>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr class="table-light">
                                    <th>{{ ($reporte['dimension'] ?? '') === 'proveedor' ? 'Proveedor' : 'Categoría' }}</th>
                                    <th class="text-end">Gasto (MXN)</th>
                                    <th style="min-width:180px">Proporción</th>
                                    <th class="text-end">% acumulado</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($pareto as $row)
                                    <tr>
                                        <td class="fw-semibold">{{ $row['nombre'] }}</td>
                                        <td class="text-end">${{ number_format($row['gasto'], 2) }}</td>
                                        <td>
                                            <div class="pareto-bar-wrap" title="{{ $row['pct'] }}%">
                                                <div class="pareto-bar" style="width: {{ $row['bar'] }}%"></div>
                                            </div>
                                        </td>
                                        <td class="text-end">
                                            {{ number_format($row['acum'], 1) }}%
                                            @if(!empty($row['marca_80']))
                                                <span class="pareto-80" title="Aquí se alcanza el 80% acumulado">
                                                    <i class="fa-solid fa-circle-info"></i> 80%
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="table-light">
                                    <th>Total del periodo</th>
                                    <th class="text-end">${{ number_format($reporte['total'] ?? 0, 2) }}</th>
                                    <th></th>
                                    <th class="text-end">100%</th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <div class="pareto-foot mt-3">
                        Actualizado: {{ $reporte['actualizado_at'] ?? '—' }} (hora de Monterrey)
                        · Fuente: ERP · conciliado con órdenes de compra
                    </div>
                @endif
            @elseif(empty($filas))
                <div class="text-muted small mb-0">Sin datos para este reporte en el periodo.</div>
            @else
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0" id="tablaKpi">
                        <thead>
                            <tr class="table-light">
                                @foreach($columnas as $col)
                                    <th>{{ $col }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($filas as $fila)
                                <tr>
                                    @foreach($fila as $celda)
                                        <td>{{ $celda }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
