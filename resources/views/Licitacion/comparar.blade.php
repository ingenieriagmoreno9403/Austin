@extends('layouts.app')
@section('content')
 @php 
    $partidas = 0;
 @endphp

 @foreach($productos as $producto)
    @php 
        $partidas = $partidas + 1;
    @endphp
 @endforeach

<link href="{{ asset('css/vistas.css') }}" rel="stylesheet">

<div class="container-fluid format_page">
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center header flex-wrap gap-2">
                <div class="d-flex align-items-center">
                    <div class="header-icon me-3">
                        <i class="fas fa-chart-column"></i>
                    </div>
                    <div>
                        <div class="mb-1">
                            <a href="{{ route('licitaciones.index') }}" class="text-muted text-decoration-none small">
                                <i class="fa-solid fa-chevron-left me-1"></i>Licitaciones
                            </a>
                        </div>
                        <h2 class="mb-0 text-marino fw-bold">Resultados de Licitación</h2>
                        <p class="text-muted mb-0">{{ $licitacion->folio }}</p>
                    </div>
                </div>
                <div class="header-actions d-flex align-items-center gap-2">
                    <a href="{{ route('licitaciones.index') }}" class="btn btn-outline-secondary">
                        <i class="fa-solid fa-arrow-left me-1"></i> Volver
                    </a>
                </div>
            </div>
        </div>
    </div>

    @php
        $fechaLimite = \Carbon\Carbon::parse($licitacion->fecha_limite);
        $diasRestantes = now()->diffInDays($fechaLimite, false);
        $estadoDb = strtolower(trim((string) ($licitacion->estado ?? '')));
        $estadoEtiqueta = match ($estadoDb) {
            'cerrada' => 'Cerrada',
            'adjudicada' => 'Adjudicada',
            'borrador' => 'Borrador',
            'publicada' => 'Publicada',
            default => $estadoDb !== '' ? ucfirst($estadoDb) : 'Sin estado',
        };
        $estadoPill = match ($estadoDb) {
            'cerrada' => 'cmp-pill--bad',
            'adjudicada' => 'cmp-pill--info',
            'borrador' => 'cmp-pill--muted',
            'publicada' => 'cmp-pill--ok',
            default => 'cmp-pill--info',
        };
    @endphp

    <div class="cmp-info">
        <div class="cmp-info__head">
            <h3 class="cmp-info__title">Información de la licitación</h3>
            <span class="cmp-pill {{ $estadoPill }}">{{ $estadoEtiqueta }}</span>
        </div>
        <div class="cmp-info__grid">
            <div class="cmp-field">
                <div class="cmp-field__label">Nombre</div>
                <div class="cmp-field__value">{{ $licitacion->nombre }}</div>
            </div>
            <div class="cmp-field">
                <div class="cmp-field__label">Fecha de creación</div>
                <div class="cmp-field__value">{{ \Carbon\Carbon::parse($licitacion->fecha_creacion)->format('d/m/Y') }}</div>
            </div>
            <div class="cmp-field">
                <div class="cmp-field__label">Fecha límite</div>
                <div class="cmp-field__value">
                    {{ $fechaLimite->format('d/m/Y') }}
                    @if($diasRestantes < 0)
                        <span class="cmp-pill cmp-pill--bad">Vencida ({{ abs($diasRestantes) }} días)</span>
                    @elseif($diasRestantes <= 3)
                        <span class="cmp-pill cmp-pill--warn">{{ $diasRestantes }} días restantes</span>
                    @endif
                </div>
            </div>
            <div class="cmp-field cmp-field--wide">
                <div class="cmp-field__label">Descripción</div>
                <div class="cmp-field__value cmp-field__value--soft">{{ $licitacion->descripcion_detalle ?: '—' }}</div>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success py-2">{{ session('success') }}</div>
    @endif

    @php
        $totalesPorProveedor = $totalesPorProveedor ?? [];
        $paramPrecioId = $paramPrecioId ?? null;
        $precioDesdeCotizacion = !empty($precioDesdeCotizacion);
        $rankingPos = [];
        $posR = 1;
        foreach (($ranking ?? []) as $rid => $rscore) {
            $rankingPos[(int) $rid] = $posR++;
        }
        $normClass = function ($norm) {
            if ($norm === null) {
                return 'cmp-cell-empty';
            }
            $n = (float) $norm;
            if ($n >= 80) {
                return 'cmp-cell-best';
            }
            if ($n >= 45) {
                return 'cmp-cell-mid';
            }

            return 'cmp-cell-worst';
        };
        $maxScore = ! empty($ranking) ? (float) max($ranking) : 0;
        $minTotal = null;
        foreach ($totalesPorProveedor as $t) {
            if ($t > 0 && ($minTotal === null || $t < $minTotal)) {
                $minTotal = $t;
            }
        }
        $hayCotizaciones = false;
        foreach ($totalesPorProveedor as $t) {
            if ((float) $t > 0) {
                $hayCotizaciones = true;
                break;
            }
        }
    @endphp

    <style>
        .cmp-suggest {
            border: 1px solid #bbf7d0;
            background: linear-gradient(120deg, #ecfdf5 0%, #f0fdf4 55%, #fff 100%);
            border-radius: 14px;
            padding: 1rem 1.15rem;
        }
        .cmp-suggest__title { font-size: .78rem; font-weight: 800; letter-spacing: .04em; text-transform: uppercase; color: #047857; margin: 0 0 .35rem; }
        .cmp-suggest__name { font-size: 1.35rem; font-weight: 800; color: #064e3b; margin: 0; }
        .cmp-suggest__meta { color: #065f46; font-size: .9rem; }
        .cmp-card-prov {
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: .85rem 1rem;
            background: #fff;
            height: 100%;
            position: relative;
        }
        .cmp-card-prov.is-best { border-color: #86efac; box-shadow: 0 0 0 2px rgba(34,197,94,.15); }
        .cmp-card-prov.is-worst { border-color: #fecaca; }
        .cmp-card-prov .cmp-pos {
            position: absolute; top: .55rem; right: .7rem;
            font-size: .72rem; font-weight: 800; padding: .15rem .45rem; border-radius: 999px;
        }
        .cmp-bar { height: 8px; border-radius: 999px; background: #e5e7eb; overflow: hidden; margin-top: .45rem; }
        .cmp-bar > span { display: block; height: 100%; border-radius: 999px; background: #0f766e; }
        .cmp-cell-best { background: #dcfce7 !important; }
        .cmp-cell-mid { background: #fef9c3 !important; }
        .cmp-cell-worst { background: #fee2e2 !important; }
        .cmp-cell-empty { background: #f9fafb !important; }
        .cmp-norm {
            display: inline-block; margin-top: .25rem; font-size: .68rem; font-weight: 700;
            padding: .1rem .4rem; border-radius: 999px; background: rgba(15,23,42,.06);
        }
        .cmp-col-best { box-shadow: inset 0 0 0 2px #22c55e; }
        .cmp-section-label {
            font-size: .75rem; font-weight: 800; text-transform: uppercase; letter-spacing: .04em;
            color: #64748b; margin: 0 0 .65rem;
        }
        .cmp-info, .cmp-rules {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            box-shadow: 0 8px 20px rgba(15, 23, 42, .04);
            margin-bottom: 1rem;
            overflow: hidden;
        }
        .cmp-info__head, .cmp-rules__head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .75rem;
            padding: .9rem 1.15rem;
            border-bottom: 1px solid #eef2f7;
            background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
        }
        .cmp-info__title, .cmp-rules__title {
            margin: 0;
            font-size: 1rem;
            font-weight: 750;
            color: #0f172a;
        }
        .cmp-rules__sub {
            margin: .15rem 0 0;
            font-size: .78rem;
            color: #64748b;
            font-weight: 500;
        }
        .cmp-info__grid {
            display: grid;
            grid-template-columns: minmax(0, 1.5fr) minmax(160px, .7fr) minmax(180px, .8fr);
        }
        .cmp-field {
            padding: .95rem 1.15rem;
            border-right: 1px solid #f1f5f9;
            border-bottom: 1px solid #f1f5f9;
        }
        .cmp-field:last-child { border-bottom: 0; }
        .cmp-field--wide { grid-column: 1 / -1; border-right: 0; }
        .cmp-field__label {
            font-size: .68rem;
            font-weight: 700;
            letter-spacing: .04em;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: .25rem;
        }
        .cmp-field__value { color: #0f172a; font-weight: 650; line-height: 1.4; }
        .cmp-field__value--soft { font-weight: 500; color: #334155; }
        .cmp-pill {
            display: inline-flex;
            align-items: center;
            border-radius: 999px;
            padding: .15rem .55rem;
            font-size: .72rem;
            font-weight: 700;
            line-height: 1.3;
            margin-left: .35rem;
            vertical-align: middle;
        }
        .cmp-info__head .cmp-pill { margin-left: 0; }
        .cmp-pill--ok { background: #dcfce7; color: #166534; }
        .cmp-pill--warn { background: #fef3c7; color: #92400e; }
        .cmp-pill--bad { background: #fee2e2; color: #991b1b; }
        .cmp-pill--info { background: #e0f2fe; color: #075985; }
        .cmp-pill--muted { background: #f1f5f9; color: #475569; }
        .cmp-rules__body {
            display: grid;
            grid-template-columns: minmax(0, 1.45fr) minmax(260px, .8fr);
            min-height: 180px;
        }
        .cmp-rules__text { padding: .4rem 1.15rem 1rem; }
        .cmp-rule {
            display: flex;
            align-items: flex-start;
            gap: .7rem;
            padding: .7rem 0;
            border-bottom: 1px solid #f1f5f9;
        }
        .cmp-rule:last-child { border-bottom: 0; }
        .cmp-rule__n {
            width: 1.55rem;
            height: 1.55rem;
            border-radius: 999px;
            background: #eff6ff;
            color: #0369a1;
            font-size: .75rem;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 auto;
        }
        .cmp-rule__txt { color: #0f172a; line-height: 1.4; padding-top: .1rem; }
        .cmp-rules__provs {
            padding: .9rem;
            background: #f8fafc;
            border-left: 1px solid #eef2f7;
            display: flex;
            flex-direction: column;
            gap: .55rem;
        }
        .cmp-rules__provs-label {
            font-size: .68rem;
            font-weight: 700;
            letter-spacing: .04em;
            text-transform: uppercase;
            color: #64748b;
            margin: 0 0 .15rem;
        }
        .cmp-prov {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: .7rem .8rem;
        }
        .cmp-prov.is-ok { border-color: #86efac; background: #f0fdf4; }
        .cmp-prov.is-bad { border-color: #fecaca; background: #fff7f7; }
        .cmp-prov__name { font-weight: 700; color: #0f172a; margin-bottom: .3rem; }
        .cmp-prov__when { display: block; margin-top: .25rem; font-size: .75rem; color: #64748b; }
        .cmp-prov__motivo { display: block; margin-top: .25rem; font-size: .78rem; color: #991b1b; }
        .cmp-rules__empty { color: #64748b; font-size: .9rem; padding: .85rem 0; }
        .cmp-board {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            box-shadow: 0 8px 20px rgba(15, 23, 42, .04);
            margin-bottom: 1rem;
            overflow: hidden;
        }
        .cmp-board__head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .75rem;
            flex-wrap: wrap;
            padding: .9rem 1.15rem;
            border-bottom: 1px solid #eef2f7;
            background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
        }
        .cmp-board__body { padding: 1rem 1.15rem 1.15rem; }
        .cmp-charts {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: .85rem;
            margin-bottom: 1.15rem;
        }
        .cmp-charts--one { grid-template-columns: 1fr; }
        .cmp-chart {
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            background: #f8fafc;
            padding: .85rem .95rem .7rem;
            min-height: 240px;
        }
        .cmp-chart--wide { grid-column: 1 / -1; }
        .cmp-chart__title {
            margin: 0 0 .55rem;
            font-size: .68rem;
            font-weight: 700;
            letter-spacing: .04em;
            text-transform: uppercase;
            color: #64748b;
        }
        .cmp-chart canvas { width: 100% !important; max-height: 280px; }
        .cmp-note {
            background: #f8fafc;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            color: #475569;
            font-size: .84rem;
            padding: .7rem .85rem;
            margin-bottom: 1rem;
        }
        .cmp-step {
            display: flex;
            align-items: center;
            gap: .65rem;
            margin: 0 0 .65rem;
        }
        .cmp-step__n {
            width: 1.7rem;
            height: 1.7rem;
            border-radius: 8px;
            background: #0f172a;
            color: #fff;
            font-size: .78rem;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 auto;
        }
        .cmp-step__title { font-size: .92rem; font-weight: 750; color: #0f172a; line-height: 1.1; }
        .cmp-step__sub { font-size: .75rem; color: #64748b; }
        .cmp-table-wrap {
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            overflow: auto;
            background: #fff;
        }
        .cmp-grid {
            width: 100%;
            margin: 0;
            border-collapse: separate;
            border-spacing: 0;
            min-width: 760px;
        }
        .cmp-grid th, .cmp-grid td {
            border: 0 !important;
            border-bottom: 1px solid #f1f5f9 !important;
            padding: .72rem .75rem !important;
            vertical-align: middle;
        }
        .cmp-grid thead th {
            background: #f8fafc !important;
            color: #64748b !important;
            font-size: .68rem !important;
            font-weight: 700 !important;
            letter-spacing: .04em;
            text-transform: uppercase;
            white-space: nowrap;
        }
        .cmp-grid tbody tr:last-child td,
        .cmp-grid tfoot tr th { border-bottom: 0 !important; }
        .cmp-grid .cmp-cell-best { background: #f0fdf4 !important; }
        .cmp-grid .cmp-cell-mid { background: #fffbeb !important; }
        .cmp-grid .cmp-cell-worst { background: #fff1f2 !important; }
        .cmp-grid .cmp-cell-empty { background: #fafafa !important; }
        .cmp-col { text-align: center; }
        .cmp-col.is-best { box-shadow: inset 0 -3px 0 #059669; }
        .cmp-col__name {
            display: block;
            color: #0f172a;
            font-size: .78rem;
            font-weight: 800;
            letter-spacing: 0;
            text-transform: none;
            white-space: normal;
        }
        .cmp-param { font-weight: 750; color: #0f172a; line-height: 1.25; }
        .cmp-param span {
            display: block;
            margin-top: .15rem;
            font-size: .72rem;
            font-weight: 500;
            color: #94a3b8;
            letter-spacing: 0;
            text-transform: none;
        }
        .cmp-peso { font-weight: 800; color: #0f172a; font-variant-numeric: tabular-nums; }
        .cmp-input {
            border: 1px solid #e5e7eb !important;
            border-radius: 10px !important;
            min-height: 34px;
            text-align: center;
            font-weight: 700;
            color: #0f172a !important;
            background: #fff !important;
            box-shadow: none !important;
        }
        .cmp-input[readonly] { background: #f8fafc !important; }
        .cmp-val {
            font-size: 1rem;
            font-weight: 800;
            color: #0f172a;
            font-variant-numeric: tabular-nums;
            line-height: 1.1;
        }
        .cmp-meter {
            height: 5px;
            margin: .35rem auto .2rem;
            max-width: 88px;
            border-radius: 99px;
            background: #e5e7eb;
            overflow: hidden;
        }
        .cmp-meter span { display: block; height: 100%; border-radius: 99px; background: #0f766e; }
        .cmp-cell-best .cmp-meter span { background: #059669; }
        .cmp-cell-worst .cmp-meter span { background: #e11d48; }
        .cmp-cell-mid .cmp-meter span { background: #d97706; }
        .cmp-rank { font-size: .72rem; font-weight: 800; color: #047857; }
        .cmp-grid .badge { border-radius: 999px; font-weight: 700; font-size: .68rem; }
        .cmp-group th {
            background: #0f172a !important;
            color: #fff !important;
            text-transform: none !important;
            letter-spacing: 0 !important;
            font-size: .78rem !important;
            font-weight: 750 !important;
            border-bottom: 0 !important;
        }
        .cmp-group th + th { box-shadow: inset 1px 0 0 rgba(255,255,255,.12); }
        .cmp-sub th { background: #f8fafc !important; }
        .cmp-grid tfoot th {
            background: #f8fafc !important;
            color: #0f172a !important;
            font-size: .78rem !important;
            letter-spacing: .04em;
            text-transform: uppercase;
        }
        .cmp-grid tfoot th.cmp-cell-best { background: #ecfdf5 !important; color: #065f46 !important; }
        .cmp-grid tfoot th.cmp-cell-worst { background: #fff1f2 !important; color: #9f1239 !important; }
        .cmp-grid tfoot th.cmp-cell-mid { background: #fffbeb !important; color: #92400e !important; }
        .cmp-legend { display: flex; flex-wrap: wrap; gap: .4rem; align-items: center; color: #64748b; }
        @media (max-width: 992px) {
            .cmp-info__grid, .cmp-rules__body, .cmp-charts { grid-template-columns: 1fr; }
            .cmp-rules__provs { border-left: 0; border-top: 1px solid #eef2f7; }
            .cmp-field { border-right: 0; }
            .cmp-chart--wide { grid-column: auto; }
        }
    </style>

    {{-- Reglas de la licitación --}}
    @php
        $condicionesTexto = trim((string) ($condicionesTexto ?? $licitacion->condiciones ?? ''));
        $reglasLineas = [];
        if ($condicionesTexto !== '') {
            $reglasLineas = preg_split('/\r\n|\r|\n/', $condicionesTexto) ?: [];
            $reglasLineas = array_values(array_filter(array_map(function ($linea) {
                $linea = trim((string) $linea);
                $linea = preg_replace('/^[\-\x{2013}\x{2014}\*\x{2022}]+\s*/u', '', $linea);

                return trim((string) $linea);
            }, $reglasLineas)));
        }
    @endphp
    <div class="cmp-rules">
        <div class="cmp-rules__head">
            <div>
                <h3 class="cmp-rules__title"><i class="fa-solid fa-file-contract me-1"></i> Reglas / condiciones</h3>
                <p class="cmp-rules__sub">A la izquierda el texto. A la derecha, la respuesta de cada proveedor.</p>
            </div>
            <a href="{{ route('licitaciones.editar', $licitacion->id) }}" class="btn btn-sm btn-outline-secondary">Editar reglas</a>
        </div>
        <div class="cmp-rules__body">
            <div class="cmp-rules__text">
                @if($reglasLineas === [])
                    <p class="cmp-rules__empty">No hay reglas capturadas aún. Defínelas al editar la licitación.</p>
                @else
                    @foreach($reglasLineas as $i => $linea)
                        <div class="cmp-rule">
                            <span class="cmp-rule__n">{{ $i + 1 }}</span>
                            <div class="cmp-rule__txt">{{ $linea }}</div>
                        </div>
                    @endforeach
                @endif
            </div>
            <div class="cmp-rules__provs">
                <p class="cmp-rules__provs-label">Proveedores</p>
                @forelse($proveedores as $provReg)
                    @php
                        $acepto = !empty($provReg->condiciones_aceptadas);
                        $rechazo = !empty($provReg->condiciones_rechazadas);
                    @endphp
                    <div class="cmp-prov {{ $acepto ? 'is-ok' : ($rechazo ? 'is-bad' : '') }}">
                        <div class="cmp-prov__name">{{ $provReg->nombre }}</div>
                        @if($acepto)
                            <span class="cmp-pill cmp-pill--ok">Aceptó</span>
                            @if(!empty($provReg->condiciones_aceptadas_at))
                                <span class="cmp-prov__when">{{ \Carbon\Carbon::parse($provReg->condiciones_aceptadas_at)->format('d/m/Y H:i') }}</span>
                            @endif
                        @elseif($rechazo)
                            <span class="cmp-pill cmp-pill--bad">No aceptó</span>
                            @if(!empty($provReg->condiciones_rechazo_motivo))
                                <span class="cmp-prov__motivo">{{ $provReg->condiciones_rechazo_motivo }}</span>
                            @endif
                        @else
                            <span class="cmp-pill cmp-pill--muted">Sin respuesta</span>
                        @endif
                    </div>
                @empty
                    <p class="cmp-rules__empty">Esta licitación no tiene proveedores invitados.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Sugerencia del sistema --}}
    @if(!empty($sugerencia))
        <div class="cmp-suggest mb-3">
            <div class="row align-items-center g-3">
                <div class="col-lg-8">
                    <p class="cmp-suggest__title"><i class="fa-solid fa-lightbulb me-1"></i> Sugerencia del sistema (ponderación)</p>
                    <p class="cmp-suggest__name">{{ $sugerencia['nombre'] }}</p>
                    <p class="cmp-suggest__meta mb-0">
                        Mejor score ponderado:
                        <strong>{{ number_format($sugerencia['score'], 2) }} pts</strong>
                        @if(($sugerencia['total'] ?? 0) > 0)
                            · Total cotizado: <strong>${{ number_format($sugerencia['total'], 2) }}</strong>
                        @endif
                    </p>
                        </div>
                <div class="col-lg-4 text-lg-end">
                    <span class="badge bg-success fs-6 px-3 py-2">#1 recomendado</span>
                    </div>
                </div>
        </div>
    @endif

    {{-- Tarjetas resumen por proveedor --}}
    @if($proveedores->isNotEmpty())
        <div class="row g-3 mb-3">
            @foreach($proveedores as $prov)
                @php
                    $pid = (int) $prov->id;
                    $scoreP = $ranking[$pid] ?? null;
                    $posP = $rankingPos[$pid] ?? null;
                    $totalP = (float) ($totalesPorProveedor[$pid] ?? 0);
                    $isBest = $posP === 1;
                    $isWorst = !empty($rankingPos) && $posP === count($rankingPos);
                    $pctBar = ($maxScore > 0 && $scoreP !== null) ? max(4, min(100, ($scoreP / $maxScore) * 100)) : 0;
                    $totalCls = '';
                    if ($totalP > 0 && $minTotal !== null) {
                        if ($totalP == $minTotal) $totalCls = 'text-success fw-bold';
                        elseif ($totalP > $minTotal * 1.10) $totalCls = 'text-danger';
                        else $totalCls = 'text-warning';
                    }
                    $aceptoReglas = !empty($prov->condiciones_aceptadas);
                    $rechazoReglas = !empty($prov->condiciones_rechazadas);
                @endphp
                <div class="col-md-6 col-xl-4">
                    <div class="cmp-card-prov {{ $isBest ? 'is-best' : '' }} {{ $isWorst && !$isBest ? 'is-worst' : '' }}">
                        @if($posP)
                            <span class="cmp-pos {{ $isBest ? 'bg-success text-white' : ($isWorst ? 'bg-danger text-white' : 'bg-secondary text-white') }}">
                                #{{ $posP }}
                            </span>
                        @endif
                        <div class="fw-bold pe-5">{{ $prov->nombre }}</div>
                        <div class="mt-1">
                            @if($aceptoReglas)
                                <span class="badge bg-success">Reglas: aceptó</span>
                            @elseif($rechazoReglas)
                                <span class="badge bg-danger" title="{{ $prov->condiciones_rechazo_motivo ?? '' }}">Reglas: no aceptó</span>
                            @else
                                <span class="badge bg-secondary">Reglas: sin respuesta</span>
                            @endif
                        </div>
                        <div class="small text-muted mt-1">
                            Score:
                            <strong>{{ $scoreP !== null ? number_format($scoreP, 2).' pts' : '—' }}</strong>
                            · Cotización:
                            <span class="{{ $totalCls }}">{{ $totalP > 0 ? '$'.number_format($totalP, 2) : 'Sin precios' }}</span>
                        </div>
                        <div class="cmp-bar"><span style="width: {{ $pctBar }}%"></span></div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Comparativa integrada: parámetros + precios --}}
    <div class="cmp-board">
        <div class="cmp-board__head">
            <div>
                <h3 class="cmp-info__title">
                    <i class="fa-solid fa-chart-column me-1"></i> Comparativa integrada
                </h3>
                @if($licitacion->tipoParam)
                    <p class="cmp-rules__sub">{{ $licitacion->tipoParam->nombre }}</p>
                @endif
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <a href="{{ route('licitaciones.editar', $licitacion->id) }}#seccion-parametros" class="btn btn-sm btn-outline-secondary">
                    Configurar parámetros
                </a>
                <a href="/Comparativa/Cotizacion/{{ $licitacion->id }}" class="btn btn-sm btn-outline-secondary">
                    <i class="fa-solid fa-file-excel"></i> Descargar
                </a>
            </div>
        </div>
        <div class="cmp-board__body">
            @if(($parametrosEval ?? collect())->isEmpty())
                <div class="alert alert-info">
                    Esta licitación aún no tiene parámetros de evaluación.
                    <a href="{{ route('licitaciones.editar', $licitacion->id) }}#seccion-parametros">Aplica un tipo/familia</a>
                    para ponderar distribuidores.
                </div>
            @elseif($proveedores->isEmpty())
                <div class="alert alert-warning">Invita proveedores para comparar.</div>
            @else
                @php
                    $cmpPalette = ['#0f766e', '#0284c7', '#d97706', '#7c3aed', '#dc2626', '#334155', '#059669'];
                    $cmpChartProvs = [];
                    $cmpTieneScore = false;
                    $cmpTieneTotal = false;
                    $pi = 0;
                    foreach ($proveedores as $provChart) {
                        $pidChart = (int) $provChart->id;
                        $scoreChart = isset($ranking[$pidChart]) ? round((float) $ranking[$pidChart], 2) : 0;
                        $totalChart = round((float) ($totalesPorProveedor[$pidChart] ?? 0), 2);
                        if ($scoreChart > 0) {
                            $cmpTieneScore = true;
                        }
                        if ($totalChart > 0) {
                            $cmpTieneTotal = true;
                        }
                        $cmpChartProvs[] = [
                            'nombre' => $provChart->nombre,
                            'score' => $scoreChart,
                            'total' => $totalChart,
                            'color' => (($rankingPos[$pidChart] ?? null) === 1) ? '#059669' : $cmpPalette[$pi % count($cmpPalette)],
                        ];
                        $pi++;
                    }
                    $cmpCriterios = [];
                    $cmpTieneCriterio = false;
                    foreach (($parametrosEval ?? collect()) as $paramChart) {
                        $valoresChart = [];
                        foreach ($proveedores as $provChart) {
                            $srChart = $scoresMap[$paramChart->id.'-'.$provChart->id] ?? null;
                            $nChart = ($srChart && $srChart->score_normalizado !== null) ? round((float) $srChart->score_normalizado, 1) : 0;
                            if ($nChart > 0) {
                                $cmpTieneCriterio = true;
                            }
                            $valoresChart[] = $nChart;
                        }
                        $cmpCriterios[] = ['nombre' => $paramChart->nombre, 'valores' => $valoresChart];
                    }
                    $cmpCharts = ($cmpTieneScore ? 1 : 0) + ($cmpTieneTotal ? 1 : 0);
                @endphp

                @if($cmpTieneScore || $cmpTieneTotal || $cmpTieneCriterio)
                    <div class="cmp-charts {{ $cmpCharts === 1 && ! $cmpTieneCriterio ? 'cmp-charts--one' : '' }}">
                        @if($cmpTieneScore)
                            <div class="cmp-chart">
                                <p class="cmp-chart__title">Score ponderado</p>
                                <canvas id="cmpChartScore" height="220"></canvas>
                            </div>
                        @endif
                        @if($cmpTieneTotal)
                            <div class="cmp-chart">
                                <p class="cmp-chart__title">Cotización total</p>
                                <canvas id="cmpChartTotal" height="220"></canvas>
                            </div>
                        @endif
                        @if($cmpTieneCriterio)
                            <div class="cmp-chart cmp-chart--wide">
                                <p class="cmp-chart__title">Puntaje por criterio (0 a 100)</p>
                                <canvas id="cmpChartCrit" height="120"></canvas>
                            </div>
                        @endif
                    </div>
                    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
                    <script>
                        (function () {
                            var provs = @json($cmpChartProvs);
                            var criterios = @json($cmpCriterios);
                            var labels = provs.map(function (p) { return p.nombre; });
                            var colors = provs.map(function (p) { return p.color; });
                            var grid = { color: '#e5e7eb' };
                            var ticks = { color: '#64748b', font: { size: 11 } };
                            if (document.getElementById('cmpChartScore')) {
                                new Chart(document.getElementById('cmpChartScore'), {
                                    type: 'bar',
                                    data: {
                                        labels: labels,
                                        datasets: [{ data: provs.map(function (p) { return p.score; }), backgroundColor: colors, borderRadius: 8, barThickness: 18 }]
                                    },
                                    options: {
                                        indexAxis: 'y',
                                        plugins: { legend: { display: false } },
                                        scales: {
                                            x: { beginAtZero: true, grid: grid, ticks: ticks },
                                            y: { grid: { display: false }, ticks: ticks }
                                        }
                                    }
                                });
                            }
                            if (document.getElementById('cmpChartTotal')) {
                                new Chart(document.getElementById('cmpChartTotal'), {
                                    type: 'bar',
                                    data: {
                                        labels: labels,
                                        datasets: [{ data: provs.map(function (p) { return p.total; }), backgroundColor: colors, borderRadius: 8, barThickness: 28 }]
                                    },
                                    options: {
                                        plugins: {
                                            legend: { display: false },
                                            tooltip: { callbacks: { label: function (c) { return '$' + Number(c.raw).toLocaleString('es-MX', { minimumFractionDigits: 2 }); } } }
                                        },
                                        scales: {
                                            y: { beginAtZero: true, grid: grid, ticks: ticks },
                                            x: { grid: { display: false }, ticks: ticks }
                                        }
                                    }
                                });
                            }
                            if (document.getElementById('cmpChartCrit')) {
                                new Chart(document.getElementById('cmpChartCrit'), {
                                    type: 'bar',
                                    data: {
                                        labels: criterios.map(function (c) { return c.nombre; }),
                                        datasets: provs.map(function (p, i) {
                                            return {
                                                label: p.nombre,
                                                data: criterios.map(function (c) { return c.valores[i] || 0; }),
                                                backgroundColor: p.color,
                                                borderRadius: 6
                                            };
                                        })
                                    },
                                    options: {
                                        plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, color: '#334155' } } },
                                        scales: {
                                            y: { beginAtZero: true, max: 100, grid: grid, ticks: ticks },
                                            x: { grid: { display: false }, ticks: ticks }
                                        }
                                    }
                                });
                            }
                        })();
                    </script>
                @endif

                <div class="cmp-note">
                    <i class="fa-solid fa-arrow-down me-1"></i>
                    Captura los valores abajo (precio, entrega, garantía, soporte).
                    Las gráficas y los colores se calculan con esos datos y su ponderación.
                    @if($precioDesdeCotizacion)
                        El precio también se sincroniza desde las cotizaciones de producto.
                    @endif
                </div>

                <div class="cmp-step">
                    <span class="cmp-step__n">1</span>
                    <div>
                        <div class="cmp-step__title">Captura</div>
                        <div class="cmp-step__sub">Base de la comparación</div>
                    </div>
                </div>
                <form method="post" action="{{ route('licitaciones.parametros.scores', $licitacion->id) }}">
                    @csrf
                    <div class="cmp-table-wrap mb-3">
                        <table class="cmp-grid">
                            <thead>
                                <tr class="table-light">
                                    <th>Parámetro</th>
                                    <th class="text-center">Peso</th>
                                    <th class="text-center">Sentido</th>
                                    @foreach($proveedores as $prov)
                                        @php
                                            $isBestCol = ($rankingPos[(int)$prov->id] ?? null) === 1;
                                            $aceptoCol = !empty($prov->condiciones_aceptadas);
                                            $rechazoCol = !empty($prov->condiciones_rechazadas);
                                        @endphp
                                        <th class="cmp-col {{ $isBestCol ? 'is-best' : '' }}">
                                            <span class="cmp-col__name">{{ $prov->nombre }}</span>
                                            @if($isBestCol)<div class="cmp-rank">Mejor</div>@endif
                                            <div class="mt-1">
                                                @if($aceptoCol)
                                                    <span class="badge bg-success">Reglas OK</span>
                                                @elseif($rechazoCol)
                                                    <span class="badge bg-danger" title="{{ $prov->condiciones_rechazo_motivo ?? '' }}">Reglas NO</span>
                                                @else
                                                    <span class="badge bg-secondary">Sin resp.</span>
                                                @endif
                                            </div>
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @if($condicionesTexto !== '')
                                    <tr class="table-light">
                                        <td>
                                            <strong>Aceptación de reglas</strong>
                                            <div class="text-muted" style="font-size:.72rem">Obligatoria para cotizar</div>
                                        </td>
                                        <td class="text-center">—</td>
                                        <td class="text-center" style="font-size:.75rem">Sí / No</td>
                                        @foreach($proveedores as $prov)
                                            @php
                                                $aceptoCel = !empty($prov->condiciones_aceptadas);
                                                $rechazoCel = !empty($prov->condiciones_rechazadas);
                                            @endphp
                                            <td class="text-center {{ $aceptoCel ? 'cmp-cell-best' : ($rechazoCel ? 'cmp-cell-worst' : 'cmp-cell-empty') }}">
                                                @if($aceptoCel)
                                                    <span class="badge bg-success">Aceptó</span>
                                                    @if(!empty($prov->condiciones_aceptadas_at))
                                                        <div class="small text-muted mt-1">{{ \Carbon\Carbon::parse($prov->condiciones_aceptadas_at)->format('d/m/Y') }}</div>
                                                    @endif
                                                @elseif($rechazoCel)
                                                    <span class="badge bg-danger">No aceptó</span>
                                                    @if(!empty($prov->condiciones_rechazo_motivo))
                                                        <div class="small text-danger mt-1">{{ $prov->condiciones_rechazo_motivo }}</div>
                                                    @endif
                                                @else
                                                    <span class="badge bg-secondary">Pendiente</span>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endif
                                @foreach($parametrosEval as $param)
                                    @php $esPrecioAuto = $paramPrecioId && (int)$param->id === (int)$paramPrecioId && $precioDesdeCotizacion; @endphp
                                    <tr>
                                        <td>
                                            <div class="cmp-param">
                                                {{ $param->nombre }}
                                                <span>{{ $param->tipo_dato }}@if($esPrecioAuto) · desde cotizaciones @endif</span>
                                            </div>
                                        </td>
                                        <td class="text-center cmp-peso">{{ rtrim(rtrim(number_format($param->peso_pct, 2), '0'), '.') }}%</td>
                                        <td class="text-center" style="font-size:.75rem">
                                            {{ $param->sentido === 'menor_mejor' ? 'Menor mejor' : 'Mayor mejor' }}
                                        </td>
                                        @foreach($proveedores as $prov)
                                            @php
                                                $key = $param->id.'-'.$prov->id;
                                                $scoreRow = $scoresMap[$key] ?? null;
                                                $norm = $scoreRow->score_normalizado ?? null;
                                                $cellCls = $normClass($norm);
                                            @endphp
                                            <td class="{{ $cellCls }}">
                                                <input type="hidden" name="scores[{{ $param->id }}_{{ $prov->id }}][parametro_id]" value="{{ $param->id }}">
                                                <input type="hidden" name="scores[{{ $param->id }}_{{ $prov->id }}][proveedor_id]" value="{{ $prov->id }}">
                                                <input type="number" step="0.0001"
                                                       class="form-control form-control-sm cmp-input"
                                                       name="scores[{{ $param->id }}_{{ $prov->id }}][valor]"
                                                       value="{{ $scoreRow->valor ?? '' }}"
                                                       placeholder="Valor"
                                                       @if($esPrecioAuto) readonly @endif>
                                                @if($norm !== null)
                                                    <div class="text-center">
                                                        <span class="cmp-norm">{{ number_format($norm, 0) }}/100</span>
                                                    </div>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                                @if(!empty($ranking))
                                    <tr class="table-light fw-bold">
                                        <td colspan="3" class="text-end">Score ponderado</td>
                                        @foreach($proveedores as $prov)
                                            @php
                                                $pid = (int) $prov->id;
                                                $sc = $ranking[$pid] ?? null;
                                                $pos = $rankingPos[$pid] ?? null;
                                            @endphp
                                            <td class="text-center {{ $pos === 1 ? 'cmp-cell-best' : ($pos === count($rankingPos) ? 'cmp-cell-worst' : 'cmp-cell-mid') }}">
                                                <div class="cmp-val">{{ $sc !== null ? number_format($sc, 2) : '—' }}</div>
                                                @if($pos)<div class="cmp-rank">#{{ $pos }}</div>@endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                    <div class="text-end mb-4">
                        <button type="submit" class="btn btn-baseColor">
                            <i class="fa-solid fa-calculator me-1"></i> Guardar y recalcular sugerencia
                        </button>
                    </div>
                </form>
            @endif

            {{-- 2. Resultado visual SOLO a partir de lo capturado arriba --}}
            @if(($parametrosEval ?? collect())->isNotEmpty() && $proveedores->isNotEmpty())
                <div class="cmp-step">
                    <span class="cmp-step__n">2</span>
                    <div>
                        <div class="cmp-step__title">Resultado</div>
                        <div class="cmp-step__sub">Calculado con la captura y la ponderación</div>
                    </div>
                </div>
                <div class="cmp-table-wrap mb-3">
                    <table class="cmp-grid">
                        <thead>
                            <tr class="table-light">
                                <th>Criterio</th>
                                <th class="text-center">Peso</th>
                                @foreach($proveedores as $prov)
                                    @php $isBestCol = ($rankingPos[(int)$prov->id] ?? null) === 1; @endphp
                                    <th class="cmp-col {{ $isBestCol ? 'is-best' : '' }}"><span class="cmp-col__name">{{ $prov->nombre }}</span></th>
                                @endforeach
                                <th class="text-center">Mejor en este criterio</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($parametrosEval as $param)
                                @php
                                    $mejoresIds = [];
                                    $mejorNorm = null;
                                    foreach ($proveedores as $prov) {
                                        $sr = $scoresMap[$param->id.'-'.$prov->id] ?? null;
                                        if ($sr && $sr->score_normalizado !== null) {
                                            $n = (float) $sr->score_normalizado;
                                            if ($mejorNorm === null || $n > $mejorNorm) {
                                                $mejorNorm = $n;
                                                $mejoresIds = [(int) $prov->id];
                                            } elseif ($n === $mejorNorm) {
                                                $mejoresIds[] = (int) $prov->id;
                                            }
                                        }
                                    }
                                    $nombresMejor = $proveedores->whereIn('id', $mejoresIds)->pluck('nombre')->implode(', ');
                                @endphp
                                <tr>
                                    <td>
                                        <div class="cmp-param">
                                            {{ $param->nombre }}
                                            <span>{{ $param->sentido === 'menor_mejor' ? 'Menor es mejor' : 'Mayor es mejor' }}</span>
                                        </div>
                                    </td>
                                    <td class="text-center cmp-peso">{{ rtrim(rtrim(number_format($param->peso_pct, 2), '0'), '.') }}%</td>
                                    @foreach($proveedores as $prov)
                                        @php
                                            $sr = $scoresMap[$param->id.'-'.$prov->id] ?? null;
                                            $norm = $sr->score_normalizado ?? null;
                                            $val = $sr->valor ?? null;
                                            $cls = $normClass($norm);
                                            if ($norm !== null && $mejorNorm !== null && (float)$norm === (float)$mejorNorm) {
                                                $cls = 'cmp-cell-best';
                                            } elseif ($norm !== null && (float)$norm < 45) {
                                                $cls = 'cmp-cell-worst';
                                            }
                                        @endphp
                                        <td class="text-center {{ $cls }}">
                                            @if($val !== null && $val !== '')
                                                <div class="cmp-val">{{ is_numeric($val) ? number_format((float)$val, 2) : $val }}</div>
                                                <div class="cmp-meter" aria-hidden="true"><span style="width: {{ min(100, (float) $norm) }}%"></span></div>
                                                <span class="cmp-norm">{{ number_format((float)$norm, 0) }}/100</span>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                    @endforeach
                                    <td class="text-center small">
                                        @if($nombresMejor !== '')
                                            <span class="badge bg-success">{{ $nombresMejor }}</span>
                                        @else
                                            <span class="text-muted">Sin datos</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            @if(!empty($ranking))
                                <tr class="fw-bold">
                                    <td colspan="2" class="text-end">Resultado ponderado</td>
                                    @foreach($proveedores as $prov)
                                        @php
                                            $pid = (int) $prov->id;
                                            $sc = $ranking[$pid] ?? null;
                                            $pos = $rankingPos[$pid] ?? null;
                                        @endphp
                                        <td class="text-center {{ $pos === 1 ? 'cmp-cell-best' : ($pos === count($rankingPos) ? 'cmp-cell-worst' : 'cmp-cell-mid') }}">
                                            <div class="cmp-val">{{ $sc !== null ? number_format($sc, 2) : '—' }}</div>
                                            @if($pos)<div class="cmp-rank">#{{ $pos }}</div>@endif
                                        </td>
                                    @endforeach
                                    <td class="text-center">
                                        @if(!empty($sugerencia))
                                            <span class="badge bg-success">Sugerido: {{ $sugerencia['nombre'] }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
                <div class="cmp-legend small mb-3">
                    <strong>Colorimetría:</strong>
                    <span class="badge cmp-cell-best text-dark border">Mejor</span>
                    <span class="badge cmp-cell-mid text-dark border">Intermedio</span>
                    <span class="badge cmp-cell-worst text-dark border">Peor</span>
                </div>
            @endif

            {{-- Detalle de cotizaciones solo si ya hay precios capturados por producto --}}
            @if($hayCotizaciones)
                <div class="cmp-step">
                    <span class="cmp-step__n">3</span>
                    <div>
                        <div class="cmp-step__title">Cotizaciones</div>
                        <div class="cmp-step__sub">Precio, envío y marca por producto</div>
                    </div>
                </div>
                <div class="cmp-table-wrap">
                    <table class="cmp-grid">
                        <thead>
                            <tr class="cmp-group">
                                <th class="align-middle">Producto</th>
                                <th class="align-middle text-center">Cantidad</th>
                                <th class="align-middle text-center">Unidad</th>
                                @foreach($proveedores as $proveedor)
                                    <th class="text-center" colspan="4">{{ $proveedor->nombre }}</th>
                                @endforeach
                            </tr>
                            <tr class="cmp-sub">
                                <th colspan="3"></th>
                                @foreach($proveedores as $proveedor)
                                    <th class="text-center">Precio</th>
                                    <th class="text-center">Envío</th>
                                    <th class="text-center">Cost + Marg</th>
                                    <th class="text-center">Marca</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($productos as $producto)
                                <tr>
                                    <td>{{ $producto->nombre }}</td>
                                    <td class="text-center">{{ intval($producto->cantidad) }}</td>
                                    <td class="text-center">{{ $producto->unidad }}</td>
                                    @foreach($proveedores as $proveedor)
                                        @php
                                            $key = $producto->id . '-' . $proveedor->id;
                                            $cotizacion = $cotizaciones[$key] ?? null;
                                            $costo = $cotizacion ? (float) $cotizacion[0]->costo : 0;
                                            $marca = $cotizacion ? ($cotizacion[0]->marca ?: '—') : '—';
                                            $envio = $cotizacion ? (float) ($cotizacion[0]->envio ?? 0) : 0;
                                            $margen = $cotizacion ? (float) ($cotizacion[0]->margen ?? 0) : 0;
                                            $precioMasBajo = PHP_FLOAT_MAX;
                                            foreach ($proveedores as $p) {
                                                $k = $producto->id . '-' . $p->id;
                                                if (isset($cotizaciones[$k])) {
                                                    $c = (float) $cotizaciones[$k][0]->costo;
                                                    if ($c > 0 && $c < $precioMasBajo) {
                                                        $precioMasBajo = $c;
                                                    }
                                                }
                                            }
                                            $claseColumna = '';
                                            if ($costo > 0 && $precioMasBajo < PHP_FLOAT_MAX) {
                                                if ($costo == $precioMasBajo) $claseColumna = 'cmp-cell-best';
                                                elseif ($costo > $precioMasBajo * 1.10) $claseColumna = 'cmp-cell-worst';
                                                elseif ($costo > $precioMasBajo) $claseColumna = 'cmp-cell-mid';
                                            }
                                        @endphp
                                        <td class="text-end {{ $claseColumna }}">{{ $costo > 0 ? '$'.number_format($costo, 2) : '—' }}</td>
                                        <td class="text-end {{ $claseColumna }}">
                                            @if($envio > 0 && $partidas > 0 && $producto->cantidad > 0)
                                                ${{ number_format(($envio / $partidas) / $producto->cantidad, 2) }}
                                            @else — @endif
                                        </td>
                                         <td class="text-end {{ $claseColumna }}">
                                            @if($margen > 0 && $margen < 100)
                                                ${{ number_format(round($costo * round((100 / (100 - $margen)), 2), 2), 2) }}
                                            @else — @endif
                                        </td>
                                        <td class="text-center">{{ $marca }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="fw-bold">
                                <th colspan="3" class="text-end">TOTAL POR PROVEEDOR</th>
                                @foreach($proveedores as $proveedor)
                                    @php
                                        $total = (float) ($totalesPorProveedor[(int)$proveedor->id] ?? 0);
                                        $tCls = 'cmp-cell-empty';
                                        if ($total > 0 && $minTotal !== null) {
                                            if ($total == $minTotal) $tCls = 'cmp-cell-best';
                                            elseif ($total > $minTotal * 1.10) $tCls = 'cmp-cell-worst';
                                            else $tCls = 'cmp-cell-mid';
                                        }
                                    @endphp
                                    <th class="text-end {{ $tCls }}" colspan="4">
                                        {{ $total > 0 ? '$'.number_format($total, 2) : '—' }}
                                    </th>
                                @endforeach
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @else
                <div class="alert alert-secondary py-2 small mb-0">
                    Aún no hay precios por producto capturados. La comparación actual usa solo los valores de la sección 1
                    (incluye el campo <strong>Precio</strong> que capturaste arriba).
            </div>
            @endif
        </div>
            </div>

    <div class="mb-4">
                <a href="{{ route('licitaciones.index') }}" class="btn btn-baseColor-light btn-mode fs-8">
                    <i class="fa-solid fa-house"></i> Inicio
                </a>
                <a href="{{ route('licitaciones.editar', $licitacion->id) }}" class="btn btn-baseColor btn-mode fs-8 me-2">
                    <i class="fa-solid fa-pen"></i> Editar
                </a>
                
                @if($licitacion->estado != 'adjudicada')
                    <div class="float-end">
                        <button type="button" class="btn btn-success btn-mode fs-8" data-bs-toggle="modal" data-bs-target="#modalAdjudicarPorProducto">
                            <i class="fa-solid fa-check"></i> Adjudicar por Producto
                        </button>
                    </div>
                @else
                    <div class="float-end">
                        <div class="alert alert-success p-2 mb-0">
                            <i class="fa-solid fa-check-circle"></i> Licitación adjudicada
                        </div>
                    </div>
                    
                    @php
                        $adjudicaciones = DB::table('tbllicitacion_adjudicaciones as la')
                            ->join('tblprovedores as p', 'p.id', '=', 'la.proveedor_id')
                            ->join('tblproductos as pr', 'pr.id', '=', 'la.producto_id')
                            ->where('la.licitacion_id', $licitacion->id)
                            ->select('la.*', 'p.nombre as proveedor_nombre', 'pr.nombre as producto_nombre')
                            ->get();
                    @endphp
                    
                    @if($adjudicaciones->isNotEmpty())
                        <div class="mt-3">
                            <div class="card">
                                <div class="card-header bg-info text-white">
                                    <h6 class="mb-0">Resumen de Adjudicaciones</h6>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Producto</th>
                                                    <th>Proveedor</th>
                                                    <th>Cantidad</th>
                                                    <th>Precio Unitario</th>
                                                    <th>Subtotal</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($adjudicaciones as $adj)
                                                    <tr>
                                                        <td>{{ $adj->producto_nombre }}</td>
                                                        <td>{{ $adj->proveedor_nombre }}</td>
                                                        <td>{{ $adj->cantidad_adjudicada }}</td>
                                                        <td>${{ number_format($adj->precio_unitario, 2) }}</td>
                                                        <td>${{ number_format($adj->subtotal, 2) }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                            <tfoot>
                                                <tr class="table-info">
                                                    <th colspan="4">Total Adjudicado:</th>
                                                    <th>${{ number_format($adjudicaciones->sum('subtotal'), 2) }}</th>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                    <div class="mt-2">
                                        <small class="text-muted">
                                            <i class="fa-solid fa-info-circle"></i>
                                            Adjudicado el {{ \Carbon\Carbon::parse($adjudicaciones->first()->fecha_adjudicacion)->format('d/m/Y H:i') }}
                                            por {{ $adjudicaciones->first()->usuario_adjudicador }}
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                @endif
    </div>
</div>

<!-- Modal para adjudicar por producto -->
@if($licitacion->estado != 'adjudicada')
<div class="modal fade" id="modalAdjudicarPorProducto" tabindex="-1" aria-labelledby="modalAdjudicarPorProductoLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <form id="formAdjudicarProducto" action="{{ route('licitaciones.adjudicarPorProducto', $licitacion->id) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="modal-content">
                <div class="modal-header">
                    <div class="modal-title" id="modalAdjudicarPorProductoLabel">
                        <span class="adj-icon" aria-hidden="true"><i class="fa-solid fa-box-open"></i></span>
                        <div>
                            <div>Adjudicar por producto</div>
                            <p class="adj-sub">Asigna proveedor y cantidad a cada partida.</p>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    @php
                        $sugeridoId = !empty($sugerencia) ? (int) $sugerencia['proveedor_id'] : null;
                        $sugeridoNombre = $sugerencia['nombre'] ?? null;
                        $sugeridoScore = $sugerencia['score'] ?? null;
                    @endphp

                    @if($sugeridoId)
                        <div class="adj-suggest">
                            <i class="fa-solid fa-trophy" aria-hidden="true"></i>
                            <div>
                                <div class="adj-suggest__kicker">Mejor según ponderación</div>
                                <div class="adj-suggest__name">{{ $sugeridoNombre }}</div>
                                <div class="adj-suggest__meta">{{ number_format((float) $sugeridoScore, 2) }} pts. Queda preseleccionado en cada producto; puedes cambiarlo.</div>
                            </div>
                        </div>
                    @else
                        <div class="adj-note">Aún no hay ranking. Guarda la evaluación ponderada para ver el proveedor sugerido.</div>
                    @endif

                    <div class="adj-hints">
                        <span><i class="fa-solid fa-plus"></i> Divide un producto entre varios proveedores</span>
                        <span><i class="fa-solid fa-trash"></i> Quita una división</span>
                        <span><i class="fa-solid fa-scale-balanced"></i> La cantidad no puede pasar de lo solicitado</span>
                    </div>
                    
                    <div class="cmp-table-wrap">
                        <table class="cmp-grid adj-grid">
                            <thead>
                                <tr>
                                    <th>Producto</th>
                                    <th>Cantidad Solicitada</th>
                                    <th>Proveedor</th>
                                    <th>Cantidad a Adjudicar</th>
                                    <th>Precio Unitario</th>
                                    <th>Subtotal / Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="adjudicacionesTable">
                                                                                @foreach($productos as $producto)
                                                    <tr class="producto-row" data-producto-id="{{ $producto->id }}" data-producto-nombre="{{ $producto->nombre }}" data-cantidad-original="{{ $producto->cantidad }}">
                                                        <td class="producto-nombre">{{ $producto->nombre }}</td>
                                                        <td class="cantidad-solicitada">{{ $producto->cantidad }}</td>
                                                        <td>
                                                            <select class="form-select proveedor-select adj-control {{ $sugeridoId ? 'border-success' : '' }}" name="adjudicaciones[{{ $producto->id }}][0][proveedor_id]" data-producto-id="{{ $producto->id }}" data-fila-index="0">
                                                                <option value="">-- Seleccionar Proveedor --</option>
                                                                @foreach($proveedores as $proveedor)
                                                                    @php
                                                                        $pidOpt = (int) $proveedor->id;
                                                                        $esSugerido = $sugeridoId && $pidOpt === $sugeridoId;
                                                                        $scoreOpt = $ranking[$pidOpt] ?? null;
                                                                        $labelOpt = $proveedor->nombre;
                                                                        if ($esSugerido) {
                                                                            $labelOpt .= ' ★ #1 sugerido';
                                                                        }
                                                                        if ($scoreOpt !== null) {
                                                                            $labelOpt .= ' ('.number_format((float) $scoreOpt, 1).' pts)';
                                                                        }
                                                                    @endphp
                                                                    <option value="{{ $proveedor->id }}"
                                                                            @selected($esSugerido)
                                                                            @if($esSugerido) data-sugerido="1" @endif>
                                                                        {{ $labelOpt }}
                                                                    </option>
                                                                @endforeach
                                                            </select>
                                                            @if($sugeridoId)
                                                                <div class="adj-sug">Sugerido: {{ $sugeridoNombre }}</div>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            <input type="number" class="form-control cantidad-input adj-control" 
                                                                   name="adjudicaciones[{{ $producto->id }}][0][cantidad]" 
                                                                   min="1" max="{{ $producto->cantidad }}" 
                                                                   value="{{ $producto->cantidad }}"
                                                                   data-producto-id="{{ $producto->id }}" data-fila-index="0">
                                                        </td>
                                                        <td>
                                                            <input type="number" class="form-control precio-input adj-control" 
                                                                   name="adjudicaciones[{{ $producto->id }}][0][precio_unitario]" 
                                                                   min="0" step="0.01" readonly
                                                                   data-producto-id="{{ $producto->id }}" data-fila-index="0">
                                                        </td>
                                                        <td class="subtotal-cell">
                                                            <span class="subtotal-display" data-producto-id="{{ $producto->id }}" data-fila-index="0">$0.00</span>
                                                            <button type="button" class="btn btn-sm adj-split btn-dividir" data-producto-id="{{ $producto->id }}" title="Dividir entre proveedores">
                                                                <i class="fa-solid fa-plus"></i>
                                                            </button>
                                                        </td>
                                                    </tr>
                                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="adj-footline">
                        <div class="adj-alert" style="display: none;" id="alertCantidades">
                            <i class="fa-solid fa-triangle-exclamation"></i>
                            <span id="mensajeAlerta"></span>
                        </div>
                        <div class="adj-total">
                            <span>Total</span>
                            <strong id="totalAdjudicacion">$0.00</strong>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-baseColor">Adjudicar productos</button>
                </div>
            </div>
        </form>
    </div>
</div>

<style>
#modalAdjudicarPorProducto .modal-content {
    border: 1px solid #e5e7eb;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 18px 40px rgba(15, 23, 42, .14);
}
#modalAdjudicarPorProducto .modal-header {
    align-items: flex-start;
    border-bottom: 1px solid #eef2f7;
    padding: 1rem 1.15rem;
    background: linear-gradient(180deg, #fff 0%, #f8fafc 100%);
}
#modalAdjudicarPorProducto .modal-title {
    display: flex;
    align-items: center;
    gap: .75rem;
    font-size: 1.05rem;
    font-weight: 750;
    color: #0f172a;
}
.adj-icon {
    width: 40px;
    height: 40px;
    border-radius: 12px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: #ecfdf5;
    color: #059669;
    flex: 0 0 auto;
}
.adj-sub { margin: .15rem 0 0; font-size: .78rem; font-weight: 500; color: #64748b; }
#modalAdjudicarPorProducto .modal-body { padding: 1rem 1.15rem 1.15rem; }
#modalAdjudicarPorProducto .modal-footer {
    border-top: 1px solid #eef2f7;
    background: #f8fafc;
    padding: .85rem 1.15rem;
}
.adj-suggest {
    display: flex;
    gap: .75rem;
    align-items: flex-start;
    background: linear-gradient(120deg, #ecfdf5 0%, #f0fdf4 60%, #fff 100%);
    border: 1px solid #bbf7d0;
    border-radius: 14px;
    padding: .8rem .95rem;
    margin-bottom: .75rem;
    color: #065f46;
}
.adj-suggest > i { margin-top: .15rem; }
.adj-suggest__kicker { font-size: .68rem; font-weight: 800; letter-spacing: .04em; text-transform: uppercase; }
.adj-suggest__name { font-size: 1.05rem; font-weight: 800; color: #064e3b; }
.adj-suggest__meta { font-size: .8rem; }
.adj-note {
    background: #fffbeb;
    border: 1px solid #fde68a;
    color: #92400e;
    border-radius: 12px;
    padding: .7rem .85rem;
    margin-bottom: .75rem;
    font-size: .86rem;
}
.adj-hints {
    display: flex;
    flex-wrap: wrap;
    gap: .45rem;
    margin-bottom: .85rem;
}
.adj-hints span {
    display: inline-flex;
    align-items: center;
    gap: .35rem;
    background: #f8fafc;
    border: 1px solid #e5e7eb;
    border-radius: 999px;
    padding: .28rem .6rem;
    font-size: .75rem;
    color: #475569;
    font-weight: 600;
}
.adj-hints i { color: #0f172a; font-size: .7rem; }
.adj-grid { min-width: 860px; }
#modalAdjudicarPorProducto .adj-grid td { vertical-align: top; }
.adj-grid .producto-nombre,
.adj-grid .cantidad-solicitada {
    font-weight: 750;
    color: #0f172a;
    line-height: 38px;
}
.adj-grid .producto-nombre { min-width: 120px; }
.adj-grid .cantidad-solicitada { font-weight: 800; text-align: center; font-variant-numeric: tabular-nums; }
.adj-grid .producto-nombre small { display: block; line-height: 1.2; margin-bottom: .15rem; }
#modalAdjudicarPorProducto .adj-control {
    border: 1px solid #e5e7eb !important;
    border-radius: 10px !important;
    height: 38px;
    min-height: 38px;
    background: #fff !important;
    box-shadow: none !important;
}
#modalAdjudicarPorProducto .proveedor-select { min-width: 220px; }
#modalAdjudicarPorProducto .proveedor-select.border-success { border-color: #86efac !important; box-shadow: 0 0 0 3px rgba(5, 150, 105, .12) !important; }
#modalAdjudicarPorProducto .proveedor-select.border-warning { border-color: #fcd34d !important; }
.adj-sug { margin-top: .3rem; font-size: .72rem; font-weight: 700; color: #047857; line-height: 1.2; }
.subtotal-cell { min-width: 140px; white-space: nowrap; }
.subtotal-display {
    display: inline-flex;
    align-items: center;
    height: 38px;
    font-weight: 800;
    color: #0f172a;
    font-variant-numeric: tabular-nums;
    vertical-align: top;
}
.adj-split, .btn-eliminar-fila {
    width: 38px;
    height: 38px;
    padding: 0;
    border-radius: 10px;
    margin-left: .4rem;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    vertical-align: top;
}
.adj-split { border: 1px solid #bbf7d0; background: #ecfdf5; color: #047857; }
.btn-eliminar-fila { border: 1px solid #fecaca; background: #fff1f2; color: #be123c; }
#modalAdjudicarPorProducto .producto-row.table-secondary td { background: #f8fafc !important; }
#modalAdjudicarPorProducto .producto-row.table-danger td { background: #fff1f2 !important; }
.producto-nombre small { font-size: .72rem; color: #94a3b8; }
.adj-footline {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: .75rem;
    margin-top: .9rem;
}
.adj-alert {
    background: #fff7ed;
    border: 1px solid #fed7aa;
    color: #9a3412;
    border-radius: 12px;
    padding: .55rem .75rem;
    font-size: .82rem;
    font-weight: 600;
}
.adj-total { margin-left: auto; text-align: right; }
.adj-total span {
    display: block;
    font-size: .68rem;
    font-weight: 700;
    letter-spacing: .04em;
    text-transform: uppercase;
    color: #64748b;
}
.adj-total strong { font-size: 1.35rem; color: #0f172a; font-variant-numeric: tabular-nums; }
</style>

<script>
// Datos de cotizaciones para JavaScript
const cotizacionesData = @json($cotizaciones);
const proveedoresData = @json($proveedores);
const rankingData = @json($ranking ?? new \stdClass());
const sugeridoProveedorId = @json($sugeridoId ?? null);

function etiquetaProveedor(p) {
    const sid = Number(p.id);
    const score = rankingData[sid] ?? rankingData[String(sid)];
    const esSug = sugeridoProveedorId && sid === Number(sugeridoProveedorId);
    let label = p.nombre || '';
    if (esSug) label += ' ★ #1 sugerido';
    if (score != null && score !== '') label += ' (' + Number(score).toFixed(1) + ' pts)';
    return label;
}

function opcionesProveedoresHtml(selectedId) {
    return proveedoresData.map(function (p) {
        const sid = Number(p.id);
        const esSug = sugeridoProveedorId && sid === Number(sugeridoProveedorId);
        const sel = selectedId && sid === Number(selectedId) ? ' selected' : '';
        const sugAttr = esSug ? ' data-sugerido="1"' : '';
        return '<option value="' + p.id + '"' + sel + sugAttr + '>' + etiquetaProveedor(p) + '</option>';
    }).join('');
}

// Función para obtener el precio del producto por proveedor
function obtenerPrecioProducto(productoId, proveedorId) {
    const key = productoId + '-' + proveedorId;
    return cotizacionesData[key] ? cotizacionesData[key][0].costo : 0;
}

function aplicarPrecioYEstilo(selectEl) {
    const productoId = selectEl.getAttribute('data-producto-id');
    const filaIndex = selectEl.getAttribute('data-fila-index');
    const proveedorId = selectEl.value;
        const precioInput = document.querySelector(`input[data-producto-id="${productoId}"][data-fila-index="${filaIndex}"].precio-input`);
    const opt = selectEl.options[selectEl.selectedIndex];
    const esSugerido = opt && opt.getAttribute('data-sugerido') === '1';

    selectEl.classList.toggle('border-success', !!esSugerido);
    selectEl.classList.toggle('border-warning', !!(proveedorId && !esSugerido));
        
        if (proveedorId) {
            const precio = obtenerPrecioProducto(productoId, proveedorId);
        if (precio > 0) {
            precioInput.value = Number(precio).toFixed(2);
            precioInput.readOnly = true;
        } else {
            // Sin cotización por producto: permitir captura manual
            if (!precioInput.value) precioInput.value = '';
            precioInput.readOnly = false;
            precioInput.placeholder = 'Capturar precio';
        }
        } else {
            precioInput.value = '';
        precioInput.readOnly = true;
        }
        
        calcularSubtotal(productoId, filaIndex);
        validarCantidadesProducto(productoId);
}

// Evento cuando cambia el proveedor
document.addEventListener('change', function(e) {
    if (e.target.classList.contains('proveedor-select')) {
        aplicarPrecioYEstilo(e.target);
    }
});

document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('#adjudicacionesTable .proveedor-select').forEach(function (sel) {
        if (sel.value) aplicarPrecioYEstilo(sel);
    });
});

// Evento cuando cambia la cantidad o el precio manual
document.addEventListener('input', function(e) {
    if (e.target.classList.contains('cantidad-input') || e.target.classList.contains('precio-input')) {
        const productoId = e.target.getAttribute('data-producto-id');
        const filaIndex = e.target.getAttribute('data-fila-index');
        calcularSubtotal(productoId, filaIndex);
        if (e.target.classList.contains('cantidad-input')) {
        validarCantidadesProducto(productoId);
        }
    }
});

// Evento para botones de dividir producto
document.addEventListener('click', function(e) {
    if (e.target.closest('.btn-dividir')) {
        const productoId = e.target.closest('.btn-dividir').getAttribute('data-producto-id');
        agregarFilaDivision(productoId);
    }
    
    if (e.target.closest('.btn-eliminar-fila')) {
        const fila = e.target.closest('tr');
        const productoId = fila.getAttribute('data-producto-id');
        fila.remove();
        validarCantidadesProducto(productoId);
        calcularTotal();
    }
});

// Función para calcular subtotal de una fila específica
function calcularSubtotal(productoId, filaIndex) {
    const cantidadInput = document.querySelector(`input[data-producto-id="${productoId}"][data-fila-index="${filaIndex}"].cantidad-input`);
    const precioInput = document.querySelector(`input[data-producto-id="${productoId}"][data-fila-index="${filaIndex}"].precio-input`);
    const subtotalDisplay = document.querySelector(`span[data-producto-id="${productoId}"][data-fila-index="${filaIndex}"].subtotal-display`);
    
    const cantidad = parseFloat(cantidadInput.value) || 0;
    const precio = parseFloat(precioInput.value) || 0;
    const subtotal = cantidad * precio;
    
    subtotalDisplay.textContent = '$' + subtotal.toFixed(2);
    
    calcularTotal();
}

// Función para calcular el total
function calcularTotal() {
    let total = 0;
    document.querySelectorAll('.subtotal-display').forEach(function(element) {
        const subtotal = parseFloat(element.textContent.replace('$', '')) || 0;
        total += subtotal;
    });
    
    document.getElementById('totalAdjudicacion').textContent = '$' + total.toFixed(2);
}

// Función para agregar una fila de división
function agregarFilaDivision(productoId) {
    const filaOriginal = document.querySelector(`tr[data-producto-id="${productoId}"]`);
    const productoNombre = filaOriginal.getAttribute('data-producto-nombre');
    const cantidadOriginal = filaOriginal.getAttribute('data-cantidad-original');
    
    // Encontrar el índice más alto para este producto
    const filasExistentes = document.querySelectorAll(`tr[data-producto-id="${productoId}"]`);
    let maxIndex = 0;
    filasExistentes.forEach(function(fila) {
        const inputs = fila.querySelectorAll('input, select');
        inputs.forEach(function(input) {
            const filaIndex = parseInt(input.getAttribute('data-fila-index') || 0);
            if (filaIndex > maxIndex) maxIndex = filaIndex;
        });
    });
    
    const nuevoIndex = maxIndex + 1;
    
    // Crear nueva fila
    const nuevaFila = document.createElement('tr');
    nuevaFila.className = 'producto-row table-secondary';
    nuevaFila.setAttribute('data-producto-id', productoId);
    nuevaFila.setAttribute('data-producto-nombre', productoNombre);
    nuevaFila.setAttribute('data-cantidad-original', cantidadOriginal);
    
    // Calcular cantidad restante
    let cantidadAsignada = 0;
    filasExistentes.forEach(function(fila) {
        const cantidadInput = fila.querySelector('.cantidad-input');
        if (cantidadInput) {
            cantidadAsignada += parseFloat(cantidadInput.value) || 0;
        }
    });
    
    const cantidadRestante = Math.max(1, cantidadOriginal - cantidadAsignada);
    
    nuevaFila.innerHTML = `
        <td class="producto-nombre">
            <small class="text-muted">↳ División de:</small><br>
            ${productoNombre}
        </td>
        <td class="cantidad-solicitada">${cantidadOriginal}</td>
        <td>
            <select class="form-select proveedor-select adj-control" name="adjudicaciones[${productoId}][${nuevoIndex}][proveedor_id]" data-producto-id="${productoId}" data-fila-index="${nuevoIndex}">
                <option value="">-- Seleccionar Proveedor --</option>
                ${opcionesProveedoresHtml(null)}
            </select>
        </td>
        <td>
            <input type="number" class="form-control cantidad-input adj-control" 
                   name="adjudicaciones[${productoId}][${nuevoIndex}][cantidad]" 
                   min="1" max="${cantidadRestante}" 
                   value="${cantidadRestante}"
                   data-producto-id="${productoId}" data-fila-index="${nuevoIndex}">
        </td>
        <td>
            <input type="number" class="form-control precio-input adj-control" 
                   name="adjudicaciones[${productoId}][${nuevoIndex}][precio_unitario]" 
                   min="0" step="0.01" readonly
                   data-producto-id="${productoId}" data-fila-index="${nuevoIndex}">
        </td>
        <td class="subtotal-cell">
            <span class="subtotal-display" data-producto-id="${productoId}" data-fila-index="${nuevoIndex}">$0.00</span>
            <button type="button" class="btn btn-sm btn-eliminar-fila" title="Eliminar división">
                <i class="fa-solid fa-trash"></i>
            </button>
        </td>
    `;
    
    // Insertar después de la última fila de este producto
    let ultimaFila = filaOriginal;
    filasExistentes.forEach(function(fila) {
        if (fila.compareDocumentPosition(ultimaFila) & Node.DOCUMENT_POSITION_FOLLOWING) {
            ultimaFila = fila;
        }
    });
    
    ultimaFila.parentNode.insertBefore(nuevaFila, ultimaFila.nextSibling);
    
    // Actualizar la cantidad de la fila original si es necesario
    const cantidadInputOriginal = filaOriginal.querySelector('.cantidad-input');
    if (cantidadAsignada >= cantidadOriginal) {
        cantidadInputOriginal.value = Math.max(1, cantidadOriginal - cantidadRestante);
    }
    
    validarCantidadesProducto(productoId);
}

// Función para validar que las cantidades no excedan lo solicitado
function validarCantidadesProducto(productoId) {
    const filasProducto = document.querySelectorAll(`tr[data-producto-id="${productoId}"]`);
    const cantidadOriginal = parseInt(filasProducto[0].getAttribute('data-cantidad-original'));
    
    let cantidadTotal = 0;
    filasProducto.forEach(function(fila) {
        const cantidadInput = fila.querySelector('.cantidad-input');
        if (cantidadInput) {
            cantidadTotal += parseFloat(cantidadInput.value) || 0;
        }
    });
    
    const alertDiv = document.getElementById('alertCantidades');
    const mensajeSpan = document.getElementById('mensajeAlerta');
    
    if (cantidadTotal > cantidadOriginal) {
        alertDiv.style.display = 'block';
        mensajeSpan.textContent = `La cantidad total adjudicada (${cantidadTotal}) excede la solicitada (${cantidadOriginal}) para el producto.`;
        
        // Resaltar filas con error
        filasProducto.forEach(function(fila) {
            fila.classList.add('table-danger');
        });
    } else {
        // Verificar si hay otros productos con problemas
        let hayOtrosErrores = false;
        document.querySelectorAll('.producto-row').forEach(function(fila) {
            const prodId = fila.getAttribute('data-producto-id');
            if (prodId !== productoId) {
                const filasOtroProducto = document.querySelectorAll(`tr[data-producto-id="${prodId}"]`);
                const cantidadOriginalOtro = parseInt(filasOtroProducto[0].getAttribute('data-cantidad-original'));
                
                let cantidadTotalOtro = 0;
                filasOtroProducto.forEach(function(filaOtra) {
                    const cantidadInputOtro = filaOtra.querySelector('.cantidad-input');
                    if (cantidadInputOtro) {
                        cantidadTotalOtro += parseFloat(cantidadInputOtro.value) || 0;
                    }
                });
                
                if (cantidadTotalOtro > cantidadOriginalOtro) {
                    hayOtrosErrores = true;
                }
            }
        });
        
        if (!hayOtrosErrores) {
            alertDiv.style.display = 'none';
        }
        
        // Quitar resaltado de error
        filasProducto.forEach(function(fila) {
            fila.classList.remove('table-danger');
        });
    }
}

// Validación antes de enviar el formulario
document.getElementById('formAdjudicarProducto').addEventListener('submit', function(e) {
    let hayErrores = false;
    
    // Validar todas las cantidades
    const productosUnicos = [...new Set(Array.from(document.querySelectorAll('.producto-row')).map(fila => fila.getAttribute('data-producto-id')))];
    
    productosUnicos.forEach(function(productoId) {
        const filasProducto = document.querySelectorAll(`tr[data-producto-id="${productoId}"]`);
        const cantidadOriginal = parseInt(filasProducto[0].getAttribute('data-cantidad-original'));
        
        let cantidadTotal = 0;
        let tieneProveedorSeleccionado = false;
        
        filasProducto.forEach(function(fila) {
            const cantidadInput = fila.querySelector('.cantidad-input');
            const proveedorSelect = fila.querySelector('.proveedor-select');
            
            if (cantidadInput && proveedorSelect.value) {
                cantidadTotal += parseFloat(cantidadInput.value) || 0;
                tieneProveedorSeleccionado = true;
            }
        });
        
        if (cantidadTotal > cantidadOriginal) {
            hayErrores = true;
            alert(`Error: La cantidad total adjudicada (${cantidadTotal}) excede la solicitada (${cantidadOriginal}) para un producto.`);
        }
        
        if (tieneProveedorSeleccionado && cantidadTotal === 0) {
            hayErrores = true;
            alert('Error: Hay productos con proveedor seleccionado pero sin cantidad.');
        }
    });
    
    if (hayErrores) {
        e.preventDefault();
    }
});
</script>
@endif

@endsection 