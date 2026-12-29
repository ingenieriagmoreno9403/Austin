@extends('layouts.app')
@section('content')
<link href="{{ asset('css/vistas.css') }}" rel="stylesheet">

<style>
    .anld-box, .anld-filters {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        padding: 1rem 1.1rem;
    }
    .anld-kpi {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        padding: .85rem 1rem;
        height: 100%;
    }
    .anld-kpi small {
        display: block;
        color: #64748b;
        font-size: .72rem;
        font-weight: 700;
        text-transform: uppercase;
    }
    .anld-kpi strong { font-size: 1.25rem; color: #0f172a; }
    .anld-table th, .anld-table td {
        font-size: .78rem;
        white-space: nowrap;
        vertical-align: middle;
    }
    .anld-neg { color: #b91c1c; font-weight: 700; }
    .anld-alert { background: #fff7ed; color: #9a3412; font-weight: 700; }
    .anld-note { color: #64748b; font-size: .82rem; }
    .anld-params {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: .75rem 1rem;
    }
    .anld-params label {
        display: block;
        margin-bottom: .25rem;
        font-size: .82rem;
        line-height: 1.2;
    }
    .anld-params .form-control { min-width: 0; width: 100%; }
</style>

@php
    $fmt = function ($valor) {
        if ($valor === null || $valor === '') {
            return '';
        }
        $valor = (float) $valor;
        return fmod($valor, 1.0) === 0.0 ? number_format($valor, 0) : number_format($valor, 2);
    };
    $programa = $reporte['programa'];
    $query = request()->only(['programa_id', 'desde', 'hasta']);
    $config = $reporte['config'];
@endphp

<div class="container-fluid format_page">
    <div class="row mb-3">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center header flex-wrap gap-2">
                <div class="d-flex align-items-center">
                    <div class="header-icon me-3">
                        <i class="fa-solid fa-boxes-stacked"></i>
                    </div>
                    <div>
                        <h2 class="mb-0 text-marino fw-bold">Abastecimiento de ANLD</h2>
                        <p class="text-muted mb-0">Nitrato de baja densidad para dinamita y venta de ANLD</p>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('reportes.abastecimiento.index') }}" class="btn btn-outline-secondary btn-sm">Reportes</a>
                    <a href="{{ route('reportes.abastecimiento.fcst', $query) }}" class="btn btn-outline-secondary btn-sm">Ventas-FCST</a>
                    <a href="{{ route('reportes.abastecimiento.ansol', $query) }}" class="btn btn-outline-secondary btn-sm">ANSOL</a>
                    <a href="{{ route('reportes.abastecimiento.anld.exportar', $query) }}" class="btn btn-outline-primary btn-sm">Exportar</a>
                </div>
            </div>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if (session('warning'))
        <div class="alert alert-warning">{{ session('warning') }}</div>
    @endif
    @if (isset($errors) && $errors->any())
        <div class="alert alert-warning">Revisa los parámetros de inventario.</div>
    @endif

    <form method="get" action="{{ route('reportes.abastecimiento.anld') }}" class="anld-filters mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label mb-1">Programa de embarques</label>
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
            <div class="col-md-3">
                <label class="form-label mb-1">Desde</label>
                <input type="date" name="desde" value="{{ $reporte['desde'] }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-3">
                <label class="form-label mb-1">Hasta</label>
                <input type="date" name="hasta" value="{{ $reporte['hasta'] }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-1">
                <button class="btn btn-primary btn-sm w-100" type="submit">Ver</button>
            </div>
        </div>
    </form>

    <form method="post" action="{{ route('reportes.abastecimiento.anld.guardar') }}" class="anld-box mb-3">
        @csrf
        <input type="hidden" name="programa_id" value="{{ $programa->id ?? '' }}">
        <input type="hidden" name="desde" value="{{ $reporte['desde'] }}">
        <input type="hidden" name="hasta" value="{{ $reporte['hasta'] }}">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
            <strong>Parámetros de inventario</strong>
            <button class="btn btn-primary btn-sm" type="submit">Guardar y recalcular</button>
        </div>
        <p class="anld-note">La demanda de dinamita sale de la producción diaria de ANFO. La demanda de venta sale del programa de embarques. Las llegadas y el tránsito toman solo carros marcados como ANLD o baja densidad.</p>
        <div class="anld-params">
            <div>
                <label>Saldo inicial al</label>
                <input type="date" name="fecha_inicio" value="{{ $reporte['fecha_inicio'] }}" class="form-control form-control-sm">
            </div>
            <div>
                <label>Inventario en planta</label>
                <input type="number" step="0.001" name="inventario_planta" value="{{ $config['inventario_planta'] }}" class="form-control form-control-sm">
            </div>
            <div>
                <label>kg / saco ANFO</label>
                <input type="number" step="0.001" name="factor_anfo" value="{{ $config['factor_anfo'] }}" class="form-control form-control-sm">
            </div>
            <div>
                <label>Bodega baja densidad</label>
                <input type="number" step="0.001" name="bodega" value="{{ $config['bodega'] }}" class="form-control form-control-sm">
            </div>
            <div>
                <label>Fuera de especificación</label>
                <input type="number" step="0.001" name="fuera_especificacion" value="{{ $config['fuera_especificacion'] }}" class="form-control form-control-sm">
            </div>
            <div>
                <label>FCST diario</label>
                <input type="number" step="0.001" name="fcst_diario" value="{{ $config['fcst_diario'] }}" class="form-control form-control-sm" placeholder="Promedio">
            </div>
        </div>
    </form>

    @if (! $programa)
        <div class="alert alert-warning">No hay programas de embarques capturados.</div>
    @else
        <div class="row g-3 mb-3">
            <div class="col-6 col-xl">
                <div class="anld-kpi">
                    <small>Consumo del periodo</small>
                    <strong>{{ $fmt($reporte['totales']['consumo']) }}</strong>
                    <span class="anld-note">toneladas de ANLD</span>
                </div>
            </div>
            <div class="col-6 col-xl">
                <div class="anld-kpi">
                    <small>Demanda dinamita</small>
                    <strong>{{ $fmt($reporte['totales']['demanda_dinamita']) }}</strong>
                    <span class="anld-note">{{ $fmt($reporte['sacos']) }} sacos de ANFO</span>
                </div>
            </div>
            <div class="col-6 col-xl">
                <div class="anld-kpi">
                    <small>Demanda venta</small>
                    <strong>{{ $fmt($reporte['totales']['demanda_venta']) }}</strong>
                    <span class="anld-note">toneladas del programa</span>
                </div>
            </div>
            <div class="col-6 col-xl">
                <div class="anld-kpi">
                    <small>Tránsito ANLD</small>
                    <strong>{{ $fmt($reporte['vagones']['transito_tons']) }}</strong>
                    <span class="anld-note">{{ $reporte['vagones']['transito_carros'] }} carros</span>
                </div>
            </div>
            <div class="col-6 col-xl">
                <div class="anld-kpi">
                    <small>Planta al cierre</small>
                    <strong class="{{ $reporte['inventario_final'] < 0 ? 'anld-neg' : '' }}">{{ $fmt($reporte['inventario_final']) }}</strong>
                    <span class="anld-note">toneladas</span>
                </div>
            </div>
        </div>

        <div class="anld-box mb-3">
            @if ((float) $config['inventario_planta'] == 0.0)
                <div class="alert alert-warning py-2">
                    El inventario en planta está en cero. Captúralo y guarda para que el saldo diario parta del nitrato que hay hoy.
                </div>
            @endif
            @if ($reporte['vagones']['nitrato_sin_densidad_carros'])
                <div class="alert alert-warning py-2">
                    Hay {{ $reporte['vagones']['nitrato_sin_densidad_carros'] }} carros de nitrato de amonio, {{ $fmt($reporte['vagones']['nitrato_sin_densidad_tons']) }} toneladas, sin marcar si son de alta o baja densidad. No se suman a ANLD para no repetir el tránsito de ANSOL.
                </div>
            @endif
            @if ($reporte['vagones']['sin_fecha_carros'])
                <div class="alert alert-warning py-2">
                    {{ $reporte['vagones']['sin_fecha_carros'] }} carros de ANLD ya llegaron y no tienen fecha. No se suman a un día.
                </div>
            @endif
            @if ($reporte['sin_clasificar'])
                <div class="alert alert-warning py-2">
                    Hay carros de ANLD sin estatus de viaje. No entran al tránsito ni a las llegadas hasta que logística los actualice.
                </div>
            @endif
            <div class="table-responsive">
                <table class="table table-sm anld-table mb-0">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Mes</th>
                            <th class="text-end">Total</th>
                            <th class="text-end">Tránsito</th>
                            <th class="text-end">Planta</th>
                            <th class="text-end">Prod. ANFO</th>
                            <th class="text-end">Demanda dinamita</th>
                            <th class="text-end">Demanda venta</th>
                            <th class="text-end">FCST venta</th>
                            <th class="text-end">Consumo</th>
                            <th class="text-end">Llegadas</th>
                            <th>Proveedor</th>
                            <th class="text-end">FCST diario</th>
                            <th class="text-end">Exactitud</th>
                            <th class="text-end">Bodega</th>
                            <th class="text-end">Fuera de especificación</th>
                            <th class="text-end">Carros</th>
                            <th>Comentario</th>
                            <th class="text-end">Planta al cierre</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($reporte['filas'] as $fila)
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($fila['fecha'])->format('d/m/Y') }}</td>
                                <td>{{ $fila['mes'] }}</td>
                                <td class="text-end">{{ $fmt($fila['total']) }}</td>
                                <td class="text-end">{{ $fmt($fila['transito']) }}</td>
                                <td class="text-end {{ $fila['planta'] < 0 ? 'anld-neg' : '' }}">{{ $fmt($fila['planta']) }}</td>
                                <td class="text-end">{{ $fmt($fila['produccion_anfo']) }}</td>
                                <td class="text-end">{{ $fmt($fila['demanda_dinamita']) }}</td>
                                <td class="text-end">{{ $fmt($fila['demanda_venta']) }}</td>
                                <td class="text-end">{{ $fmt($fila['fcst_venta']) }}</td>
                                <td class="text-end">{{ $fmt($fila['consumo']) }}</td>
                                <td class="text-end">{{ $fmt($fila['llegadas']) }}</td>
                                <td>
                                    @forelse ($fila['proveedores'] as $proveedor => $tons)
                                        <div>{{ $proveedor }} {{ $fmt($tons) }}</div>
                                    @empty
                                        —
                                    @endforelse
                                </td>
                                <td class="text-end">{{ $fmt($fila['fcst']) }}</td>
                                <td class="text-end">{{ $fmt($fila['accuracy'] * 100) }}%</td>
                                <td class="text-end">{{ $fmt($fila['bodega']) }}</td>
                                <td class="text-end">{{ $fmt($fila['fuera']) }}</td>
                                <td class="text-end {{ $fila['carros'] < 0 ? 'anld-neg' : '' }}">{{ $fmt($fila['carros']) }}</td>
                                <td class="{{ $fila['revisar'] ? 'anld-alert' : '' }}">{{ $fila['revisar'] ? 'Revise inventarios declarados' : '' }}</td>
                                <td class="text-end {{ $fila['planta_fin'] < 0 ? 'anld-neg' : '' }}">{{ $fmt($fila['planta_fin']) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="19">No hay días en el rango.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="5">Total</td>
                            <td class="text-end">{{ $fmt($reporte['totales']['produccion_anfo']) }}</td>
                            <td class="text-end">{{ $fmt($reporte['totales']['demanda_dinamita']) }}</td>
                            <td class="text-end">{{ $fmt($reporte['totales']['demanda_venta']) }}</td>
                            <td class="text-end">{{ $fmt($reporte['totales']['fcst_venta']) }}</td>
                            <td class="text-end">{{ $fmt($reporte['totales']['consumo']) }}</td>
                            <td class="text-end">{{ $fmt($reporte['totales']['llegadas']) }}</td>
                            <td colspan="8"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
