@extends('layouts.app')
@section('content')
<link href="{{ asset('css/vistas.css') }}" rel="stylesheet">

<style>
    .rpe-kpi, .rpe-filters, .rpe-box {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 14px;
    }
    .rpe-kpi { padding: .9rem 1rem; height: 100%; }
    .rpe-kpi small {
        display: block;
        color: #64748b;
        font-size: .72rem;
        font-weight: 700;
        text-transform: uppercase;
    }
    .rpe-kpi strong { display: block; margin-top: .2rem; font-size: 1.3rem; color: #0f172a; }
    .rpe-kpi span { color: #64748b; font-size: .78rem; }
    .rpe-filters, .rpe-box { padding: 1rem 1.1rem; }
    .rpe-table th, .rpe-table td {
        font-size: .82rem;
        white-space: nowrap;
        vertical-align: middle;
    }
    .rpe-table tfoot td { font-weight: 700; background: #f8fafc; }
    .rpe-note { color: #64748b; font-size: .82rem; }
</style>

@php
    $fmt = function ($valor) {
        $valor = (float) $valor;
        return fmod($valor, 1.0) === 0.0 ? number_format($valor, 0) : number_format($valor, 2);
    };
    $programa = $reporte['programa'];
    $query = request()->only(['programa_id', 'desde', 'hasta']);
@endphp

<div class="container-fluid format_page">
    <div class="row mb-3">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center header flex-wrap gap-2">
                <div class="d-flex align-items-center">
                    <div class="header-icon me-3">
                        <i class="fa-solid fa-table-list"></i>
                    </div>
                    <div>
                        <h2 class="mb-0 text-marino fw-bold">Resumen de programa de embarque</h2>
                        <p class="text-muted mb-0">Venta programada por fecha: SMD, empacado, Austinite, bulk y ANLD</p>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('programacion-embarques.index', $programa ? ['programa_id' => $programa->id] : []) }}" class="btn btn-outline-secondary btn-sm">Embarques</a>
                    <a href="{{ route('resumen.programa.embarque.exportar', $query) }}" class="btn btn-outline-primary btn-sm">Exportar</a>
                </div>
            </div>
        </div>
    </div>

    <form method="get" action="{{ route('resumen.programa.embarque') }}" class="rpe-filters mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label mb-1">Programa</label>
                <select name="programa_id" class="form-select form-select-sm" onchange="this.form.desde.value=''; this.form.hasta.value=''; this.form.submit();">
                    @forelse ($reporte['programas'] as $item)
                        <option value="{{ $item->id }}" @if ($programa && (int) $programa->id === (int) $item->id) selected @endif>
                            {{ $item->nombre }}
                            @if ($item->mes && $item->anio)
                                ({{ str_pad((string) $item->mes, 2, '0', STR_PAD_LEFT) }}/{{ $item->anio }})
                            @endif
                        </option>
                    @empty
                        <option value="">Sin programas</option>
                    @endforelse
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label mb-1">Desde</label>
                <input type="date" name="desde" value="{{ $reporte['desde'] }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-3">
                <label class="form-label mb-1">Hasta</label>
                <input type="date" name="hasta" value="{{ $reporte['hasta'] }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-2">
                <button class="btn btn-primary btn-sm w-100" type="submit">Filtrar</button>
            </div>
        </div>
    </form>

    @if (! $programa)
        <div class="alert alert-warning">No hay programas de embarques capturados.</div>
    @else
        <div class="row g-3 mb-3">
            <div class="col-6 col-xl">
                <div class="rpe-kpi">
                    <small>Venta SMD</small>
                    <strong>{{ $fmt($reporte['totales']['smd']) }}</strong>
                    <span>sacos</span>
                </div>
            </div>
            <div class="col-6 col-xl">
                <div class="rpe-kpi">
                    <small>Venta Austinite</small>
                    <strong>{{ $fmt($reporte['totales']['austinite']) }}</strong>
                    <span>sacos</span>
                </div>
            </div>
            <div class="col-6 col-xl">
                <div class="rpe-kpi">
                    <small>Venta empacado</small>
                    <strong>{{ $fmt($reporte['totales']['empacado']) }}</strong>
                    <span>cajas</span>
                </div>
            </div>
            <div class="col-6 col-xl">
                <div class="rpe-kpi">
                    <small>Venta bulk</small>
                    <strong>{{ $fmt($reporte['totales']['bulk']) }}</strong>
                    <span>kg</span>
                </div>
            </div>
            <div class="col-6 col-xl">
                <div class="rpe-kpi">
                    <small>Venta ANLD</small>
                    <strong>{{ $fmt($reporte['totales']['anld']) }}</strong>
                    <span>{{ $fmt($reporte['totales']['anld_kg']) }} kg</span>
                </div>
            </div>
        </div>

        <div class="rpe-box mb-3">
            <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                <strong>Totales por fecha</strong>
                <span class="rpe-note">{{ $reporte['filas'] }} embarques en el rango</span>
            </div>
            <div class="table-responsive">
                <table class="table table-sm rpe-table mb-0">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th class="text-end">SMD SM01-01<br><span class="fw-normal text-muted">Sacos</span></th>
                            <th class="text-end">Empacado<br><span class="fw-normal text-muted">Cajas</span></th>
                            <th class="text-end">Austinite AUSCA-001<br><span class="fw-normal text-muted">Sacos</span></th>
                            <th class="text-end">Bulk<br><span class="fw-normal text-muted">Kg</span></th>
                            <th class="text-end">ANLD<br><span class="fw-normal text-muted">Ton</span></th>
                            <th class="text-end">Clientes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($reporte['dias'] as $dia)
                            <tr>
                                <td>{{ $dia['fecha'] === 'sin-fecha' ? 'Sin fecha' : \Carbon\Carbon::parse($dia['fecha'])->format('d/m/Y') }}</td>
                                <td class="text-end">{{ $fmt($dia['smd']) }}</td>
                                <td class="text-end">{{ $fmt($dia['empacado']) }}</td>
                                <td class="text-end">{{ $fmt($dia['austinite']) }}</td>
                                <td class="text-end">{{ $fmt($dia['bulk']) }}</td>
                                <td class="text-end">{{ $fmt($dia['anld']) }}</td>
                                <td class="text-end">{{ $dia['clientes'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">No hay embarques en este rango de fechas.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if (count($reporte['dias']))
                        <tfoot>
                            <tr>
                                <td>Total</td>
                                <td class="text-end">{{ $fmt($reporte['totales']['smd']) }}</td>
                                <td class="text-end">{{ $fmt($reporte['totales']['empacado']) }}</td>
                                <td class="text-end">{{ $fmt($reporte['totales']['austinite']) }}</td>
                                <td class="text-end">{{ $fmt($reporte['totales']['bulk']) }}</td>
                                <td class="text-end">{{ $fmt($reporte['totales']['anld']) }}</td>
                                <td class="text-end">{{ $reporte['filas'] }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>

        <div class="rpe-box mb-3">
            <strong class="d-block mb-2">Detalle por cliente</strong>
            <div class="table-responsive">
                <table class="table table-sm rpe-table mb-0">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Cliente</th>
                            <th class="text-end">SMD</th>
                            <th class="text-end">Empacado</th>
                            <th class="text-end">Austinite</th>
                            <th class="text-end">Bulk kg</th>
                            <th class="text-end">ANLD ton</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($reporte['detalle'] as $linea)
                            <tr>
                                <td>{{ $linea['fecha'] === 'sin-fecha' ? 'Sin fecha' : \Carbon\Carbon::parse($linea['fecha'])->format('d/m/Y') }}</td>
                                <td>{{ $linea['cliente'] }}</td>
                                <td class="text-end">{{ $fmt($linea['smd']) }}</td>
                                <td class="text-end">{{ $fmt($linea['empacado']) }}</td>
                                <td class="text-end">{{ $fmt($linea['austinite']) }}</td>
                                <td class="text-end">{{ $fmt($linea['bulk']) }}</td>
                                <td class="text-end">{{ $fmt($linea['anld']) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-3">Sin detalle en este rango.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <p class="rpe-note mb-2">
            Las cantidades salen del programa de embarques. Empacado suma Hydromite, Emuline y Emulex. Bulk suma Hydrox S y Hydrox U. ANLD convierte los kilos de nitrato de amonio a toneladas.
        </p>

        @if (! empty($reporte['fuera']))
            <div class="rpe-box">
                <strong class="d-block mb-2">Fuera de este resumen</strong>
                <p class="rpe-note">Estas cantidades están en el programa, pero no entran en las cinco columnas del resumen.</p>
                <div class="table-responsive">
                    <table class="table table-sm rpe-table mb-0">
                        <thead>
                            <tr>
                                <th>Producto</th>
                                <th class="text-end">Cantidad</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($reporte['fuera'] as $producto => $cantidad)
                                <tr>
                                    <td>{{ $producto }}</td>
                                    <td class="text-end">{{ $fmt($cantidad) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    @endif
</div>
@endsection
