@extends('layouts.app')
@section('content')
<link href="{{ asset('css/vistas.css') }}" rel="stylesheet">

<style>
    .fcst-box, .fcst-filters {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        padding: 1rem 1.1rem;
    }
    .fcst-kpi {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        padding: .85rem 1rem;
        height: 100%;
    }
    .fcst-kpi small {
        display: block;
        color: #64748b;
        font-size: .72rem;
        font-weight: 700;
        text-transform: uppercase;
    }
    .fcst-kpi strong { font-size: 1.25rem; color: #0f172a; }
    .fcst-table th, .fcst-table td {
        font-size: .78rem;
        white-space: nowrap;
        vertical-align: middle;
    }
    .fcst-table input.form-control, .fcst-table input.form-check-input { min-width: 0; }
    .fcst-neg { color: #b91c1c; font-weight: 700; }
    .fcst-alert { background: #fff7ed; color: #9a3412; font-weight: 700; }
    .fcst-note { color: #64748b; font-size: .82rem; }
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
    $query = request()->only(['fuente', 'programa_id', 'desde', 'hasta']);
@endphp

<div class="container-fluid format_page">
    <div class="row mb-3">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center header flex-wrap gap-2">
                <div class="d-flex align-items-center">
                    <div class="header-icon me-3">
                        <i class="fa-solid fa-industry"></i>
                    </div>
                    <div>
                        <h2 class="mb-0 text-marino fw-bold">Ventas-FCST-Producción</h2>
                        <p class="text-muted mb-0">Capacidad, turnos, programa de venta e inventario diario</p>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('reportes.abastecimiento.index') }}" class="btn btn-outline-secondary btn-sm">Reportes</a>
                    <a href="{{ route('reportes.abastecimiento.resumen', $query) }}" class="btn btn-outline-secondary btn-sm">Resumen diario</a>
                    <a href="{{ route('reportes.abastecimiento.fcst.exportar', $query) }}" class="btn btn-outline-primary btn-sm">Exportar</a>
                </div>
            </div>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <form method="get" action="{{ route('reportes.abastecimiento.fcst') }}" class="fcst-filters mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label mb-1">Fuente del programa de venta</label>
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
        <form method="post" action="{{ route('reportes.abastecimiento.fcst.guardar') }}">
            @csrf
            <input type="hidden" name="fuente" value="{{ $reporte['fuente'] }}">
            <input type="hidden" name="programa_id" value="{{ $programa->id }}">
            <input type="hidden" name="desde" value="{{ $reporte['desde'] }}">
            <input type="hidden" name="hasta" value="{{ $reporte['hasta'] }}">

            <div class="fcst-box mb-3">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                    <strong>Parámetros de línea</strong>
                    <button class="btn btn-primary btn-sm" type="submit">Guardar plan</button>
                </div>
                <div class="row g-2 align-items-end mb-3">
                    <div class="col-md-3">
                        <label class="form-label mb-1">Inventario inicial al</label>
                        <input type="date" name="fecha_inicio" value="{{ $reporte['fecha_inicio'] }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-9">
                        <p class="fcst-note mb-0">Al guardar, los turnos de la línea se aplican a los días de abajo. La producción diaria es capacidad por turnos. El programa de venta sale de embarques.</p>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm fcst-table mb-0">
                        <thead>
                            <tr>
                                <th>Línea</th>
                                <th>Capacidad por turno</th>
                                <th>Turnos</th>
                                <th>Inventario inicial</th>
                                <th>FCST de venta</th>
                                <th>Unidad</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($reporte['lineas'] as $linea)
                                <tr>
                                    <td>{{ $linea['nombre'] }}</td>
                                    <td><input type="number" step="0.001" name="lineas[{{ $linea['clave'] }}][capacidad]" value="{{ $linea['capacidad'] }}" class="form-control form-control-sm"></td>
                                    <td><input type="number" min="0" max="9" name="lineas[{{ $linea['clave'] }}][turnos_activo]" value="{{ $linea['turnos_activo'] }}" class="form-control form-control-sm"></td>
                                    <td><input type="number" step="0.001" name="lineas[{{ $linea['clave'] }}][inventario_inicial]" value="{{ $linea['inventario_inicial'] }}" class="form-control form-control-sm"></td>
                                    <td><input type="number" step="0.001" name="lineas[{{ $linea['clave'] }}][fcst_venta]" value="{{ $linea['fcst_venta'] }}" class="form-control form-control-sm"></td>
                                    <td>{{ $linea['unidad'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="row g-3 mb-3">
                @foreach ($reporte['bloques'] as $bloque)
                    <div class="col-6 col-xl">
                        <div class="fcst-kpi">
                            <small>{{ $bloque['linea']['nombre'] }}</small>
                            <strong>{{ $fmt($bloque['totales']['produccion']) }}</strong>
                            <span class="fcst-note">producción / venta {{ $fmt($bloque['totales']['venta']) }} {{ $bloque['linea']['unidad'] }}</span>
                            @if ($bloque['totales']['alertas'])
                                <div class="text-danger small fw-bold">{{ $bloque['totales']['alertas'] }} días para activar</div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            @foreach ($reporte['bloques'] as $clave => $bloque)
                @php $conInventario = $bloque['inventario_final'] !== null; @endphp
                <div class="fcst-box mb-3">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                        <strong>{{ $bloque['linea']['nombre'] }}</strong>
                        <span class="fcst-note">
                            {{ $bloque['linea']['unidad'] }}
                            @if ($conInventario)
                                · inventario final {{ $fmt($bloque['inventario_final']) }}
                            @endif
                        </span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm fcst-table mb-0">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Notas</th>
                                    <th>Mes</th>
                                    <th>Activado</th>
                                    @if ($conInventario)
                                        <th class="text-end">Capacidad</th>
                                        <th>Turnos</th>
                                        <th class="text-end">Producción diaria</th>
                                    @else
                                        <th class="text-end">FCST de venta</th>
                                    @endif
                                    <th class="text-end">Programa de venta</th>
                                    @if ($conInventario)
                                        <th class="text-end">Inventario al fin del día</th>
                                        <th>Recomendación</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($bloque['filas'] as $fila)
                                    <tr>
                                        <td>{{ \Carbon\Carbon::parse($fila['fecha'])->format('d/m/Y') }}</td>
                                        <td>
                                            <input type="text" name="dias[{{ $fila['fecha'] }}][{{ $clave }}][notas]" value="{{ $fila['notas'] }}" class="form-control form-control-sm" maxlength="180">
                                        </td>
                                        <td>{{ $fila['mes'] }}</td>
                                        <td class="text-center">
                                            <input type="hidden" name="dias[{{ $fila['fecha'] }}][{{ $clave }}][activado]" value="0">
                                            <input type="checkbox" class="form-check-input fcst-activado" name="dias[{{ $fila['fecha'] }}][{{ $clave }}][activado]" value="1" data-turnos="{{ $bloque['linea']['turnos_activo'] }}" @if ($fila['activado']) checked @endif>
                                        </td>
                                        @if ($conInventario)
                                            <td class="text-end">{{ $fmt($fila['capacidad']) }}</td>
                                            <td>
                                                <input type="number" min="0" max="9" name="dias[{{ $fila['fecha'] }}][{{ $clave }}][turnos]" value="{{ $fila['turnos'] }}" class="form-control form-control-sm fcst-turnos">
                                            </td>
                                            <td class="text-end">{{ $fmt($fila['produccion']) }}</td>
                                        @else
                                            <td class="text-end">{{ $fmt($fila['fcst']) }}</td>
                                        @endif
                                        <td class="text-end">{{ $fmt($fila['venta']) }}</td>
                                        @if ($conInventario)
                                            <td class="text-end {{ $fila['inventario'] < 0 ? 'fcst-neg' : '' }}">{{ $fmt($fila['inventario']) }}</td>
                                            <td class="{{ $fila['recomendacion'] ? 'fcst-alert' : '' }}">{{ $fila['recomendacion'] }}</td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="4">Total</td>
                                    @if ($conInventario)
                                        <td></td>
                                        <td class="text-end">{{ $bloque['totales']['turnos'] }}</td>
                                        <td class="text-end">{{ $fmt($bloque['totales']['produccion']) }}</td>
                                    @else
                                        <td class="text-end">{{ $fmt($bloque['totales']['fcst']) }}</td>
                                    @endif
                                    <td class="text-end">{{ $fmt($bloque['totales']['venta']) }}</td>
                                    @if ($conInventario)
                                        <td></td>
                                        <td></td>
                                    @endif
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            @endforeach

            <div class="d-flex justify-content-end mb-4">
                <button class="btn btn-primary" type="submit">Guardar plan</button>
            </div>
        </form>
    @endif
</div>

<script>
    document.querySelectorAll('.fcst-activado').forEach(function (check) {
        check.addEventListener('change', function () {
            var fila = check.closest('tr');
            var turnos = fila ? fila.querySelector('.fcst-turnos') : null;
            if (!turnos) return;
            turnos.value = check.checked ? check.dataset.turnos : 0;
        });
    });
</script>
@endsection
