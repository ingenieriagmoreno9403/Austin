@extends('layouts.app')
@section('content')
<link href="{{ asset('css/vistas.css') }}" rel="stylesheet">

<style>
    .ansol-box, .ansol-filters {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        padding: 1rem 1.1rem;
    }
    .ansol-kpi {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        padding: .85rem 1rem;
        height: 100%;
    }
    .ansol-kpi small {
        display: block;
        color: #64748b;
        font-size: .72rem;
        font-weight: 700;
        text-transform: uppercase;
    }
    .ansol-kpi strong { font-size: 1.25rem; color: #0f172a; }
    .ansol-table th, .ansol-table td {
        font-size: .78rem;
        white-space: nowrap;
        vertical-align: middle;
    }
    .ansol-neg { color: #b91c1c; font-weight: 700; }
    .ansol-note { color: #64748b; font-size: .82rem; }
    .ansol-params {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: .75rem 1rem;
    }
    .ansol-params label {
        display: block;
        margin-bottom: .25rem;
        font-size: .82rem;
        line-height: 1.2;
    }
    .ansol-params .form-control { min-width: 0; width: 100%; }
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
                        <i class="fa-solid fa-warehouse"></i>
                    </div>
                    <div>
                        <h2 class="mb-0 text-marino fw-bold">Abastecimiento de ANSOL</h2>
                        <p class="text-muted mb-0">Demanda de nitrato, tránsito, llegadas e inventario de planta</p>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('reportes.abastecimiento.index') }}" class="btn btn-outline-secondary btn-sm">Reportes</a>
                    <a href="{{ route('reportes.abastecimiento.fcst', $query) }}" class="btn btn-outline-secondary btn-sm">Ventas-FCST</a>
                    <a href="{{ route('reportes.abastecimiento.ansol.exportar', $query) }}" class="btn btn-outline-primary btn-sm">Exportar</a>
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

    <form method="get" action="{{ route('reportes.abastecimiento.ansol') }}" class="ansol-filters mb-3">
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

    <form method="post" action="{{ route('reportes.abastecimiento.ansol.guardar') }}" class="ansol-box mb-3">
        @csrf
        <input type="hidden" name="programa_id" value="{{ $programa->id ?? '' }}">
        <input type="hidden" name="desde" value="{{ $reporte['desde'] }}">
        <input type="hidden" name="hasta" value="{{ $reporte['hasta'] }}">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
            <strong>Parámetros de inventario</strong>
            <button class="btn btn-primary btn-sm" type="submit">Guardar y recalcular</button>
        </div>
        <p class="ansol-note">La demanda sale de la producción diaria de Ventas-FCST. Las llegadas y el tránsito salen de logística de vagones. El inventario de planta se recorre día con día a partir del saldo inicial.</p>
        <div class="ansol-params">
            <div>
                <label>Saldo inicial al</label>
                <input type="date" name="fecha_inicio" value="{{ $reporte['fecha_inicio'] }}" class="form-control form-control-sm">
            </div>
            <div>
                <label>Inventario en planta</label>
                <input type="number" step="0.001" name="inventario_planta" value="{{ $config['inventario_planta'] }}" class="form-control form-control-sm">
            </div>
            <div>
                <label>kg / saco</label>
                <input type="number" step="0.001" name="factor_smd" value="{{ $config['factor_smd'] }}" class="form-control form-control-sm">
            </div>
            <div>
                <label>kg / caja</label>
                <input type="number" step="0.001" name="factor_empacado" value="{{ $config['factor_empacado'] }}" class="form-control form-control-sm">
            </div>
            <div>
                <label>Factor bulk</label>
                <input type="number" step="0.001" name="factor_bulk" value="{{ $config['factor_bulk'] }}" class="form-control form-control-sm">
            </div>
            <div>
                <label>Bodega</label>
                <input type="number" step="0.001" name="bodega" value="{{ $config['bodega'] }}" class="form-control form-control-sm">
            </div>
            <div>
                <label>Tanques</label>
                <input type="number" step="0.001" name="tanques" value="{{ $config['tanques'] }}" class="form-control form-control-sm">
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
                <div class="ansol-kpi">
                    <small>Consumo del periodo</small>
                    <strong>{{ $fmt($reporte['totales']['consumo']) }}</strong>
                    <span class="ansol-note">toneladas de ANSOL</span>
                </div>
            </div>
            <div class="col-6 col-xl">
                <div class="ansol-kpi">
                    <small>Llegadas con fecha</small>
                    <strong>{{ $fmt($reporte['totales']['llegadas']) }}</strong>
                    <span class="ansol-note">toneladas en el rango</span>
                </div>
            </div>
            <div class="col-6 col-xl">
                <div class="ansol-kpi">
                    <small>Tránsito actual</small>
                    <strong>{{ $fmt($reporte['vagones']['transito_tons']) }}</strong>
                    <span class="ansol-note">{{ $reporte['vagones']['transito_carros'] }} carros</span>
                </div>
            </div>
            <div class="col-6 col-xl">
                <div class="ansol-kpi">
                    <small>Planta al cierre</small>
                    <strong class="{{ $reporte['inventario_final'] < 0 ? 'ansol-neg' : '' }}">{{ $fmt($reporte['inventario_final']) }}</strong>
                    <span class="ansol-note">toneladas</span>
                </div>
            </div>
            <div class="col-6 col-xl">
                <div class="ansol-kpi">
                    <small>FCST diario</small>
                    <strong>{{ $fmt($reporte['fcst_diario']) }}</strong>
                    <span class="ansol-note">toneladas</span>
                </div>
            </div>
        </div>

        <div class="ansol-box mb-3">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                <strong>Equivalente de la demanda</strong>
                <span class="ansol-note">
                    SMD {{ $fmt($reporte['equivalentes']['smd']) }} sacos ·
                    Empacado {{ $fmt($reporte['equivalentes']['empacado']) }} cajas ·
                    Bulk {{ $fmt($reporte['equivalentes']['bulk']) }} tons
                </span>
            </div>
            @if ((float) $config['inventario_planta'] == 0.0)
                <div class="alert alert-warning py-2">
                    El inventario en planta está en cero. Captúralo y guarda para que el saldo diario parta del nitrato que hay hoy.
                </div>
            @endif
            @if ($reporte['vagones']['sin_fecha_carros'])
                <div class="alert alert-warning py-2">
                    {{ $reporte['vagones']['sin_fecha_carros'] }} carros ya llegaron, con {{ $fmt($reporte['vagones']['sin_fecha_tons']) }} toneladas, y no tienen fecha de descarga, situado ni ETA. No se suman a un día.
                </div>
            @endif
            @if ($reporte['sin_clasificar'])
                <div class="alert alert-warning py-2">
                    Hay carros de nitrato sin estatus de viaje. No entran al tránsito ni a las llegadas hasta que logística los actualice.
                </div>
            @endif
            <div class="table-responsive">
                <table class="table table-sm ansol-table mb-0">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Mes</th>
                            <th class="text-end">Total planta + tránsito</th>
                            <th class="text-end">Tránsito</th>
                            <th class="text-end">Planta</th>
                            <th class="text-end">Prod. SMD</th>
                            <th class="text-end">Demanda SMD</th>
                            <th class="text-end">Prod. PHE</th>
                            <th class="text-end">Demanda empacado</th>
                            <th class="text-end">Prod. bulk</th>
                            <th class="text-end">Demanda bulk</th>
                            <th class="text-end">Consumo</th>
                            <th class="text-end">Llegadas</th>
                            <th>Proveedor</th>
                            <th class="text-end">FCST</th>
                            <th class="text-end">Exactitud</th>
                            <th class="text-end">Bodega</th>
                            <th class="text-end">Tanques</th>
                            <th class="text-end">Carros</th>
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
                                <td class="text-end {{ $fila['planta'] < 0 ? 'ansol-neg' : '' }}">{{ $fmt($fila['planta']) }}</td>
                                <td class="text-end">{{ $fmt($fila['produccion_smd']) }}</td>
                                <td class="text-end">{{ $fmt($fila['demanda_smd']) }}</td>
                                <td class="text-end">{{ $fmt($fila['produccion_phe']) }}</td>
                                <td class="text-end">{{ $fmt($fila['demanda_empacado']) }}</td>
                                <td class="text-end">{{ $fmt($fila['produccion_bulk']) }}</td>
                                <td class="text-end">{{ $fmt($fila['demanda_bulk']) }}</td>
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
                                <td class="text-end">{{ $fila['accuracy'] === null ? '—' : $fmt($fila['accuracy'] * 100) . '%' }}</td>
                                <td class="text-end">{{ $fmt($fila['bodega']) }}</td>
                                <td class="text-end">{{ $fmt($fila['tanques']) }}</td>
                                <td class="text-end">{{ $fmt($fila['carros']) }}</td>
                                <td class="text-end {{ $fila['planta_fin'] < 0 ? 'ansol-neg' : '' }}">{{ $fmt($fila['planta_fin']) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="20">No hay días en el rango.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="5">Total</td>
                            <td class="text-end">{{ $fmt($reporte['totales']['produccion_smd']) }}</td>
                            <td class="text-end">{{ $fmt($reporte['totales']['demanda_smd']) }}</td>
                            <td class="text-end">{{ $fmt($reporte['totales']['produccion_phe']) }}</td>
                            <td class="text-end">{{ $fmt($reporte['totales']['demanda_empacado']) }}</td>
                            <td class="text-end">{{ $fmt($reporte['totales']['produccion_bulk']) }}</td>
                            <td class="text-end">{{ $fmt($reporte['totales']['demanda_bulk']) }}</td>
                            <td class="text-end">{{ $fmt($reporte['totales']['consumo']) }}</td>
                            <td class="text-end">{{ $fmt($reporte['totales']['llegadas']) }}</td>
                            <td colspan="7"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
