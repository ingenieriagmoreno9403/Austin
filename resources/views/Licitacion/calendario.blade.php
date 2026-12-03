@extends('layouts.app')
@section('content')
<link href="{{ asset('css/vistas.css') }}" rel="stylesheet">
<style>
    .pl-wrap { background:#fff; border:1px solid #e5e7eb; border-radius:14px; padding:1rem; }
    .pl-scroll { overflow-x:auto; }
    .pl-table { border-collapse:separate; border-spacing:0; min-width:100%; }
    .pl-table th, .pl-table td { border:1px solid #eef2f7; vertical-align:middle; }
    .pl-table thead th { background:#f8fafc; font-size:.72rem; font-weight:700; color:#475569; text-align:center; padding:.35rem .2rem; }
    .pl-year { background:#ecfdf5 !important; color:#166534 !important; font-size:.85rem !important; }
    .pl-cat-col { min-width:220px; max-width:260px; text-align:left !important; padding:.55rem .7rem !important; position:sticky; left:0; background:#fff; z-index:2; }
    .pl-group td { background:#ecfdf5; font-weight:800; color:#166534; }
    .pl-month { width:34px; min-width:34px; height:46px; text-align:center; padding:0 !important; position:relative; }
    .pl-month.hoy { background:#dcfce7; box-shadow: inset 0 0 0 2px #22c55e; }
    .pl-hoy-mark { color:#16a34a; font-size:.65rem; display:block; line-height:1; }
    .pl-cell-icons { display:flex; gap:2px; justify-content:center; align-items:center; min-height:28px; }
    .pl-ico {
        width:18px; height:18px; border-radius:4px; display:inline-flex; align-items:center; justify-content:center;
        font-size:.65rem; text-decoration:none; border:1px solid transparent;
    }
    .pl-ico.bad { background:#ef4444; color:#fff; }
    .pl-ico.ok { background:#fff; color:#16a34a; border-color:#86efac; }
    .pl-ico.info { background:#3b82f6; color:#fff; }
    .pl-ico.neutral { background:#fff; color:#94a3b8; border-color:#cbd5e1; }
    .pl-ico.cancel { background:#fff; color:#64748b; border-color:#94a3b8; }
    .pl-badge {
        display:inline-flex; align-items:center; gap:.3rem; border-radius:999px; padding:.1rem .45rem;
        font-size:.68rem; font-weight:700; margin-top:.25rem;
    }
    .pl-badge.bad { background:#fee2e2; color:#b91c1c; }
    .pl-badge.ok { background:#dcfce7; color:#166534; }
    .pl-badge.info { background:#dbeafe; color:#1d4ed8; }
    .pl-badge.neutral { background:#f1f5f9; color:#64748b; }
    .pl-code { font-weight:700; color:#0f172a; text-decoration:underline; text-underline-offset:2px; }
    .pl-kpi { background:#fff; border:1px solid #e5e7eb; border-radius:12px; padding:.85rem 1rem; }
    .pl-kpi .n { font-size:1.4rem; font-weight:800; }
    .pl-kpi .l { font-size:.8rem; color:#64748b; }
    .pl-legend { font-size:.78rem; color:#64748b; }
    .pl-legend span { margin-right:1rem; white-space:nowrap; }
</style>

<div class="container-fluid format_page">
    <div class="row mb-3">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center header flex-wrap gap-2">
                <div class="d-flex align-items-center">
                    <div class="header-icon me-3"><i class="fa-solid fa-calendar-days"></i></div>
                    <div>
                        <h2 class="mb-0 text-marino fw-bold">Calendario plurianual de licitaciones</h2>
                        <p class="text-muted mb-0">
                            {{ $anioInicio }} a {{ $anioFin }}. La columna resaltada es el mes de hoy.
                        </p>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('licitaciones.index') }}" class="btn btn-outline-secondary btn-sm">Volver</a>
                    <button type="button" class="btn btn-baseColor btn-sm" data-bs-toggle="modal" data-bs-target="#modalPlan">
                        <i class="fa-solid fa-plus"></i> Programar mes
                    </button>
                </div>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success py-2">{{ session('success') }}</div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-md-4"><div class="pl-kpi"><div class="n text-danger">{{ $resumen['critico'] }}</div><div class="l">Categorías en crítico (falta por hacer)</div></div></div>
        <div class="col-md-4"><div class="pl-kpi"><div class="n text-primary">{{ $resumen['curso'] }}</div><div class="l">En curso</div></div></div>
        <div class="col-md-4"><div class="pl-kpi"><div class="n text-success">{{ $resumen['ok'] }}</div><div class="l">En tiempo / hechas</div></div></div>
    </div>

    <div class="pl-wrap mb-3">
        <div class="d-flex justify-content-between flex-wrap gap-2 mb-2 pl-legend">
            <div>
                <span><i class="fa-solid fa-play pl-ico bad" style="width:14px;height:14px;font-size:.55rem;"></i> Crítico / vencida</span>
                <span><i class="fa-solid fa-play pl-ico info" style="width:14px;height:14px;font-size:.55rem;"></i> En curso</span>
                <span><i class="fa-solid fa-play pl-ico ok" style="width:14px;height:14px;font-size:.55rem;"></i> En tiempo / hecha</span>
                <span><i class="fa-regular fa-square pl-ico neutral" style="width:14px;height:14px;font-size:.55rem;"></i> Planeada</span>
                <span><i class="fa-solid fa-xmark pl-ico cancel" style="width:14px;height:14px;font-size:.55rem;"></i> Cancelada</span>
            </div>
            <form method="get" class="d-flex gap-2 align-items-center">
                <label class="small mb-0">Desde</label>
                <input type="number" name="desde" class="form-control form-control-sm" style="width:90px" value="{{ $anioInicio }}">
                <label class="small mb-0">Hasta</label>
                <input type="number" name="hasta" class="form-control form-control-sm" style="width:90px" value="{{ $anioFin }}">
                <button class="btn btn-sm btn-outline-secondary">Ver</button>
            </form>
        </div>

        <div class="pl-scroll">
            <table class="pl-table">
                <thead>
                    <tr>
                        <th class="pl-cat-col" rowspan="2">Categoría</th>
                        @foreach($anios as $y)
                            <th class="pl-year" colspan="12">{{ $y }}</th>
                        @endforeach
                    </tr>
                    <tr>
                        @foreach($anios as $y)
                            @foreach($meses as $i => $letra)
                                @php
                                    $m = $i + 1;
                                    $esHoy = ((int)$hoy->year === (int)$y && (int)$hoy->month === $m);
                                @endphp
                                <th class="pl-month {{ $esHoy ? 'hoy' : '' }}">
                                    @if($esHoy)<span class="pl-hoy-mark">◆</span>@endif
                                    {{ $letra }}
                                </th>
                            @endforeach
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($filas as $fila)
                        @if($fila['tipo'] === 'grupo')
                            <tr class="pl-group">
                                <td class="pl-cat-col">{{ $fila['codigo'] }} {{ $fila['nombre'] }}</td>
                                <td colspan="{{ count($anios) * 12 }}"></td>
                            </tr>
                        @else
                            <tr>
                                <td class="pl-cat-col">
                                    <div class="pl-code">{{ $fila['codigo'] }} {{ $fila['nombre'] }}</div>
                                    <span class="pl-badge {{ $fila['badge']['tone'] }}">
                                        <i class="fa-solid {{ $fila['badge']['icon'] }}"></i>
                                        {{ $fila['badge']['label'] }}
                                    </span>
                                </td>
                                @foreach($anios as $y)
                                    @for($m = 1; $m <= 12; $m++)
                                        @php
                                            $esHoy = ((int)$hoy->year === (int)$y && (int)$hoy->month === $m);
                                            $evs = $fila['celdas'][$y][$m] ?? [];
                                        @endphp
                                        <td class="pl-month {{ $esHoy ? 'hoy' : '' }}">
                                            <div class="pl-cell-icons">
                                                @foreach($evs as $ev)
                                                    @php
                                                        $cls = 'pl-ico '.$ev->tone;
                                                        $icon = match($ev->icon) {
                                                            'x' => 'fa-solid fa-xmark',
                                                            'check' => 'fa-solid fa-check',
                                                            'square' => 'fa-regular fa-square',
                                                            default => 'fa-solid fa-play',
                                                        };
                                                    @endphp
                                                    @if($ev->url)
                                                        <a class="{{ $cls }}" href="{{ $ev->url }}" title="{{ $ev->title }}">
                                                            <i class="{{ $icon }}"></i>
                                                        </a>
                                                    @else
                                                        <span class="{{ $cls }}" title="{{ $ev->title }}">
                                                            <i class="{{ $icon }}"></i>
                                                        </span>
                                                    @endif
                                                @endforeach
                                            </div>
                                        </td>
                                    @endfor
                                @endforeach
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="{{ 1 + count($anios)*12 }}" class="text-muted p-3">
                                No hay categorías/licitaciones para armar el calendario plurianual.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@php
    $catsHijas = collect($filas)->where('tipo', 'item')->values();
@endphp
<div class="modal fade" id="modalPlan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="{{ route('licitaciones.calendario.plan') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Programar mes de licitación</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Categoría</label>
                    <select name="categoria_id" class="form-select" required>
                        @foreach($catsHijas as $c)
                            <option value="{{ $c['id'] }}">{{ $c['codigo'] }} {{ $c['nombre'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label">Año</label>
                        <input type="number" name="anio" class="form-control" value="{{ $hoy->year }}" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label">Mes</label>
                        <select name="mes" class="form-select" required>
                            @foreach(['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'] as $i => $nom)
                                <option value="{{ $i+1 }}" @selected($hoy->month === $i+1)>{{ $nom }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="mt-3">
                    <label class="form-label">Etiqueta (opcional)</label>
                    <input type="text" name="etiqueta" class="form-control" maxlength="120" placeholder="Ej. Ronda Q2">
                </div>
                <p class="small text-muted mt-2 mb-0">Queda como casilla planeada (□). Si ya existe licitación del tipo de esa categoría en ese mes, se muestra el ícono de estado real.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar</button>
            </div>
        </form>
    </div>
</div>
@endsection
