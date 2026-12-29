@extends('layouts.app')
@section('content')
<link href="{{ asset('css/vistas.css') }}" rel="stylesheet">

<style>
    .rd-kpi {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        padding: .9rem 1rem;
        height: 100%;
    }
    .rd-kpi small {
        display: block;
        color: #64748b;
        font-size: .72rem;
        font-weight: 700;
        letter-spacing: .03em;
        text-transform: uppercase;
    }
    .rd-kpi strong {
        display: block;
        margin-top: .2rem;
        font-size: 1.35rem;
        color: #0f172a;
    }
    .rd-kpi span { color: #64748b; font-size: .78rem; }
    .rd-filters, .rd-box {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        padding: 1rem 1.1rem;
    }
    .rd-table th, .rd-table td {
        font-size: .82rem;
        white-space: nowrap;
        vertical-align: middle;
    }
    .rd-table tfoot td { font-weight: 700; background: #f8fafc; }
    .rd-note { color: #64748b; font-size: .82rem; }
</style>

@php
    $fmt = function ($valor) {
        $valor = (float) $valor;
        return fmod($valor, 1.0) === 0.0
            ? number_format($valor, 0)
            : number_format($valor, 2);
    };
    $programa = $reporte['programa'];
    $queryExport = request()->query();
@endphp

<div class="container-fluid format_page">
    <div class="row mb-3">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center header flex-wrap gap-2">
                <div class="d-flex align-items-center">
                    <div class="header-icon me-3">
                        <i class="fa-solid fa-calendar-days"></i>
                    </div>
                    <div>
                        <h2 class="mb-0 text-marino fw-bold">Resumen diario</h2>
                        <p class="text-muted mb-0">Programa de venta por fecha</p>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('reportes.abastecimiento.index') }}" class="btn btn-outline-secondary btn-sm">Reportes</a>
                    <a href="{{ route('reportes.abastecimiento.resumen.exportar', $queryExport) }}" class="btn btn-outline-primary btn-sm">
                        <i class="fa-solid fa-file-csv"></i> Exportar
                    </a>
                </div>
            </div>
        </div>
    </div>

    <form method="get" action="{{ route('reportes.abastecimiento.resumen') }}" class="rd-filters mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label mb-1">Fuente</label>
                <select name="fuente" class="form-select form-select-sm" onchange="this.form.programa_id.value=''; this.form.submit();">
                    <option value="embarques" @if ($reporte['fuente'] === 'embarques') selected @endif>Embarques Ventas/Compras</option>
                    <option value="produccion" @if ($reporte['fuente'] === 'produccion') selected @endif>Producción explosivos</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label mb-1">Programa</label>
                <select name="programa_id" class="form-select form-select-sm">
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
            <div class="col-md-2">
                <label class="form-label mb-1">Desde</label>
                <input type="date" name="desde" value="{{ $reporte['desde'] }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-2">
                <label class="form-label mb-1">Hasta</label>
                <input type="date" name="hasta" value="{{ $reporte['hasta'] }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-1">
                <button class="btn btn-primary btn-sm w-100" type="submit">Ver</button>
            </div>
        </div>
    </form>

    @if (! $programa)
        <div class="alert alert-warning">No hay programas capturados en esta fuente.</div>
    @else
        <div class="row g-3 mb-3">
            @foreach ($columnas as $clave => $columna)
                <div class="col-6 col-xl">
                    <div class="rd-kpi">
                        <small>{{ $columna['etiqueta'] }}</small>
                        <strong>{{ $fmt($reporte['totales'][$clave]) }}</strong>
                        <span>{{ $columna['unidad'] }}</span>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="rd-box mb-3">
            <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                <strong>Totales por día</strong>
                <span class="rd-note">{{ $reporte['filas'] }} embarques en el rango</span>
            </div>
            <div class="table-responsive">
                <table class="table table-sm rd-table mb-0">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            @foreach ($columnas as $columna)
                                <th class="text-end">{{ $columna['etiqueta'] }}<br><span class="fw-normal text-muted">{{ $columna['unidad'] }}</span></th>
                            @endforeach
                            <th class="text-end">Clientes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($reporte['dias'] as $dia)
                            <tr>
                                <td>{{ $dia['fecha'] === 'sin-fecha' ? 'Sin fecha' : \Carbon\Carbon::parse($dia['fecha'])->format('d/m/Y') }}</td>
                                @foreach ($columnas as $clave => $columna)
                                    <td class="text-end">{{ $fmt($dia[$clave]) }}</td>
                                @endforeach
                                <td class="text-end">{{ $dia['clientes'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">No hay cantidades en este rango.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if (count($reporte['dias']))
                        <tfoot>
                            <tr>
                                <td>Total</td>
                                @foreach ($columnas as $clave => $columna)
                                    <td class="text-end">{{ $fmt($reporte['totales'][$clave]) }}</td>
                                @endforeach
                                <td class="text-end">{{ $reporte['filas'] }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>

        <div class="rd-box mb-3">
            <strong class="d-block mb-2">Detalle por cliente</strong>
            <div class="table-responsive">
                <table class="table table-sm rd-table mb-0">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Cliente</th>
                            @foreach ($columnas as $columna)
                                <th class="text-end">{{ $columna['etiqueta'] }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($reporte['detalle'] as $linea)
                            <tr>
                                <td>{{ $linea['fecha'] === 'sin-fecha' ? 'Sin fecha' : \Carbon\Carbon::parse($linea['fecha'])->format('d/m/Y') }}</td>
                                <td>{{ $linea['cliente'] }}</td>
                                @foreach ($columnas as $clave => $columna)
                                    <td class="text-end">{{ $fmt($linea[$clave]) }}</td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-3">Sin detalle.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <p class="rd-note mb-2">
            Empacado suma Hydromite, Emuline y Emulex. Bulk suma Hydrox S y Hydrox U. ANLD convierte los kilos de nitrato de amonio a toneladas.
        </p>

        @if (! empty($reporte['fuera']))
            <div class="rd-box">
                <strong class="d-block mb-2">Fuera de este resumen</strong>
                <p class="rd-note">Estas cantidades sí están en el programa, pero no entran en las cinco columnas del resumen diario.</p>
                <div class="table-responsive">
                    <table class="table table-sm rd-table mb-0">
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
