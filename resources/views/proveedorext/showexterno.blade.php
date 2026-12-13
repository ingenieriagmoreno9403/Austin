@extends('layouts.app')
@section('content')

    @php
        $esPortal = strtolower((string) optional(auth()->user())->tipo) === 'ext';
        $urlVolver = $esPortal
            ? route('ext_licitaciones')
            : route('licitaciones.editar', [$licitacion->id]);
    @endphp

    <div class="container-fluid format_page">
        <div class="row mb-4">
            <div class="col-md-8">
                <h3 class="mt-1 animate_animated animate_backInLeft">
                    Responder a Licitación &nbsp;
                    <span class="badge bg-orange fs-6"> Folio: {{ $licitacion->folio }}</span>
                </h3>
                <p class="text-muted fs-8">Captura costos por producto y los parámetros de evaluación de esta licitación.</p>
            </div>
            <div class="col-md-4 text-md-end">
                <a href="{{ $urlVolver }}" class="btn btn-baseColor-light">
                    <i class="fa-solid fa-arrow-left"></i> Volver
                </a>
            </div>
        </div>

        <div class="row">
            <div class="col-md-12">
                <div class="card mb-4">
                    <div class="card-header bg-light text-white">
                        <h6 class="text-dark mb-0">Información de la Licitación</h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-3 pb-3 border-bottom">
                            <div class="text-muted small fw-semibold text-uppercase">Proveedor</div>
                            <h2 class="mb-0 text-marino fw-bold">{{ $proveedorNombre ?: '—' }}</h2>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <p class="fs-8">
                                        <b>Nombre de la Licitación </b><br>
                                        {{ $licitacion->nombre }}
                                    </p>
                                </div>
                                <div class="mb-3">
                                    <p class="fs-8">
                                        <b>Descripción</b><br>
                                        {{ $licitacion->descripcion_detalle }}
                                    </p>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <p class="fs-8">
                                                <b>Fecha de Creación</b><br>
                                                {{ \Carbon\Carbon::parse($licitacion->fecha_creacion)->format('d/m/Y') }}
                                            </p>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3 fs-8">
                                            <b>Fecha Límite</b><br>
                                            <p class="{{ \Carbon\Carbon::parse($licitacion->fecha_limite)->isPast() ? 'text-danger' : '' }}">
                                                {{ \Carbon\Carbon::parse($licitacion->fecha_limite)->format('d/m/Y') }}
                                                @php
                                                    $fechaLimite = \Carbon\Carbon::parse($licitacion->fecha_limite);
                                                    $diasRestantes = now()->diffInDays($fechaLimite, false);
                                                @endphp
                                                
                                                @if($diasRestantes < 0)
                                                    <span class="badge bg-danger">Vencida ({{ abs($diasRestantes) }} días)</span>
                                                @elseif($diasRestantes <= 3)
                                                    <span class="badge bg-warning text-dark">{{ $diasRestantes }} días restantes</span>
                                                @endif
                                            </p>
                                        </div>
                                    </div>
                                </div>
                                <div class="mb-3 fs-8">
                                    <b class="fw-bold">Estado Adjudicación</b>
                                    @php
                                        $estado = DB::table('tbllicitacion_proveedor')
                                            ->where('licitacion_id', $licitacion->id)
                                            ->where('proveedor_id', $proveedor_id)
                                            ->value('estado_provext');
                                            
                                        // Verificar si la licitación está adjudicada a este proveedor
                                        $isAdjudicada = ($licitacion->estado == 'adjudicada');
                                        $isAdjudicadaToThisProvider = $isAdjudicada && 
                                            ($licitacion->proveedor_adjudicado == $proveedor_id);
                                    @endphp
                                    <p class="fs-8">
                                        @if($estado == 'Enviada')
                                            <span class="badge bg-success">Enviada</span>
                                        @else
                                            <span class="badge bg-primary">Pendiente</span>
                                        @endif
                                        
                                        @if($isAdjudicadaToThisProvider)
                                            <span class="badge bg-success">Adjudicada a tu empresa</span>
                                        @elseif($isAdjudicada)
                                            <span class="badge bg-secondary">Adjudicada a otro proveedor</span>
                                        @endif
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @php
            $condicionesTexto = trim((string) ($condicionesTexto ?? $licitacion->condiciones ?? ''));
            $condicionesAceptadas = !empty($condicionesAceptadas);
            $condicionesRechazadas = !empty($condicionesRechazadas);
            $bloqueoPrecios = $condicionesTexto !== '' && ! $condicionesAceptadas;
            $lineasCond = [];
            if ($condicionesTexto !== '') {
                foreach (preg_split('/\r\n|\r|\n/', $condicionesTexto) ?: [] as $linea) {
                    $linea = trim((string) preg_replace('/^[\-\x{2013}\x{2014}\*\x{2022}]+\s*/u', '', trim((string) $linea)));
                    if ($linea !== '') {
                        $lineasCond[] = $linea;
                    }
                }
            }
        @endphp

        <style>
            .cond-card {
                background: #fff;
                border: 1px solid #e5e7eb;
                border-radius: 16px;
                box-shadow: 0 8px 20px rgba(15, 23, 42, 0.04);
                padding: 1.15rem 1.25rem 1.25rem;
                margin-bottom: 1.15rem;
            }
            .cond-card__head {
                display: flex;
                align-items: flex-start;
                gap: 0.75rem;
                padding-bottom: 0.9rem;
                margin-bottom: 0.95rem;
                border-bottom: 1px solid #eef2f7;
            }
            .cond-card__icon {
                width: 40px;
                height: 40px;
                flex: 0 0 40px;
                border-radius: 12px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                background: #fff7ed;
                color: #c2410c;
                font-size: 0.95rem;
            }
            .cond-card__title {
                margin: 0;
                font-size: 1.05rem;
                font-weight: 700;
                color: #0f172a;
                line-height: 1.25;
            }
            .cond-card__sub {
                margin: 0.2rem 0 0;
                font-size: 0.82rem;
                color: #64748b;
            }
            .cond-card__pill {
                margin-left: auto;
                align-self: center;
                display: inline-flex;
                align-items: center;
                gap: 0.35rem;
                padding: 0.28rem 0.65rem;
                border-radius: 999px;
                font-size: 0.72rem;
                font-weight: 700;
                white-space: nowrap;
                background: #fff7ed;
                color: #c2410c;
                border: 1px solid #fed7aa;
            }
            .cond-card__pill.is-ok {
                background: #ecfdf5;
                color: #047857;
                border-color: #a7f3d0;
            }
            .cond-card__pill.is-no {
                background: #fef2f2;
                color: #b91c1c;
                border-color: #fecaca;
            }
            .cond-rules {
                list-style: none;
                margin: 0;
                padding: 0;
                display: flex;
                flex-direction: column;
                gap: 0.55rem;
            }
            .cond-rules li {
                display: flex;
                align-items: flex-start;
                gap: 0.7rem;
                background: #f8fafc;
                border: 1px solid #eef2f7;
                border-radius: 12px;
                padding: 0.75rem 0.9rem;
                color: #1e293b;
                font-size: 0.88rem;
                line-height: 1.45;
            }
            .cond-rules__n {
                width: 22px;
                height: 22px;
                flex: 0 0 22px;
                margin-top: 0.05rem;
                border-radius: 999px;
                background: #fff;
                border: 1px solid #e2e8f0;
                color: #64748b;
                font-size: 0.72rem;
                font-weight: 700;
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }
            .cond-note {
                margin-top: 0.75rem;
                font-size: 0.8rem;
                color: #64748b;
            }
            .cond-body {
                display: grid;
                grid-template-columns: minmax(0, 1.4fr) minmax(280px, 0.85fr);
                gap: 1rem;
                align-items: stretch;
            }
            .cond-choice {
                display: flex;
                flex-direction: column;
                gap: 0.75rem;
                height: 100%;
            }
            .cond-choice form {
                display: flex;
                flex-direction: column;
                border-radius: 14px;
                padding: 0.95rem 1rem 1rem;
            }
            .cond-choice__ok {
                background: #f0fdf4;
                border: 1px solid #bbf7d0;
            }
            .cond-choice__no {
                background: #fff;
                border: 1px solid #fecaca;
            }
            .cond-choice__kicker {
                margin: 0 0 0.25rem;
                font-size: 0.72rem;
                font-weight: 700;
                letter-spacing: 0.03em;
                text-transform: uppercase;
            }
            .cond-choice__ok .cond-choice__kicker { color: #047857; }
            .cond-choice__no .cond-choice__kicker { color: #b91c1c; }
            .cond-choice__copy {
                margin: 0 0 0.75rem;
                font-size: 0.84rem;
                color: #475569;
                line-height: 1.4;
            }
            .cond-choice .form-control {
                border-radius: 10px;
                border-color: #e5e7eb;
                margin-bottom: 0.75rem;
                min-height: 78px;
            }
            .cond-choice .btn {
                margin-top: auto;
                border-radius: 10px;
                min-height: 40px;
            }
            .cond-status {
                border-radius: 14px;
                padding: 0.9rem 1rem;
                font-size: 0.9rem;
                line-height: 1.45;
            }
            .cond-status.is-ok {
                background: #f0fdf4;
                border: 1px solid #bbf7d0;
                color: #065f46;
            }
            .cond-status.is-no {
                background: #fef2f2;
                border: 1px solid #fecaca;
                color: #991b1b;
            }
            .cond-empty {
                background: #f8fafc;
                border: 1px solid #e2e8f0;
                border-radius: 12px;
                padding: 0.85rem 1rem;
                color: #475569;
                font-size: 0.9rem;
            }
            @media (max-width: 992px) {
                .cond-card__head { flex-wrap: wrap; }
                .cond-card__pill { margin-left: 0; }
                .cond-body { grid-template-columns: 1fr; }
            }

            .prod-card {
                background: #fff;
                border: 1px solid #e5e7eb;
                border-radius: 16px;
                box-shadow: 0 8px 20px rgba(15, 23, 42, 0.04);
                padding: 1.15rem 1.25rem 1.15rem;
            }
            .prod-card__head {
                display: flex;
                align-items: flex-start;
                gap: 0.75rem;
                padding-bottom: 0.9rem;
                margin-bottom: 1rem;
                border-bottom: 1px solid #eef2f7;
            }
            .prod-card__icon {
                width: 40px;
                height: 40px;
                flex: 0 0 40px;
                border-radius: 12px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                background: #eff6ff;
                color: #1d4ed8;
                font-size: 0.95rem;
            }
            .prod-card__title {
                margin: 0;
                font-size: 1.05rem;
                font-weight: 700;
                color: #0f172a;
                line-height: 1.25;
            }
            .prod-card__sub {
                margin: 0.2rem 0 0;
                font-size: 0.82rem;
                color: #64748b;
            }
            .prod-progress {
                margin-left: auto;
                align-self: center;
                display: inline-flex;
                align-items: center;
                padding: 0.28rem 0.7rem;
                border-radius: 999px;
                font-size: 0.75rem;
                font-weight: 700;
                white-space: nowrap;
                background: #f8fafc;
                color: #475569;
                border: 1px solid #e2e8f0;
            }
            .prod-progress.is-mid {
                background: #fff7ed;
                color: #c2410c;
                border-color: #fed7aa;
            }
            .prod-progress.is-done {
                background: #ecfdf5;
                color: #047857;
                border-color: #a7f3d0;
            }
            .prod-lock {
                display: flex;
                align-items: flex-start;
                gap: 0.55rem;
                background: #fffbeb;
                border: 1px solid #fde68a;
                color: #92400e;
                border-radius: 12px;
                padding: 0.7rem 0.85rem;
                font-size: 0.86rem;
                margin-bottom: 1rem;
            }
            .cot-lead {
                margin: 0 0 0.9rem;
                font-size: 0.84rem;
                color: #64748b;
            }
            .cot-params {
                background: #f8fafc;
                border: 1px solid #eef2f7;
                border-radius: 14px;
                padding: 0.9rem 0.95rem 1rem;
                margin-bottom: 1rem;
            }
            .cot-params__head {
                display: flex;
                justify-content: space-between;
                align-items: center;
                gap: 0.75rem;
                flex-wrap: wrap;
                margin-bottom: 0.75rem;
            }
            .cot-params__title {
                margin: 0;
                font-size: 0.92rem;
                font-weight: 700;
                color: #0f172a;
            }
            .cot-params__tipo {
                display: inline-flex;
                margin-left: 0.4rem;
                padding: 0.12rem 0.5rem;
                border-radius: 999px;
                background: #e2e8f0;
                color: #334155;
                font-size: 0.72rem;
                font-weight: 700;
                vertical-align: middle;
            }
            .cot-params__hint {
                font-size: 0.75rem;
                color: #94a3b8;
            }
            .cot-params__grid {
                display: grid;
                grid-template-columns: repeat(4, minmax(0, 1fr));
                gap: 0.7rem;
            }
            .cot-param {
                background: #fff;
                border: 1px solid #e5e7eb;
                border-radius: 12px;
                padding: 0.7rem 0.75rem 0.75rem;
                display: flex;
                flex-direction: column;
                min-width: 0;
            }
            .cot-param__top {
                display: flex;
                align-items: flex-start;
                justify-content: space-between;
                gap: 0.4rem;
            }
            .cot-param__name {
                font-size: 0.82rem;
                font-weight: 700;
                color: #0f172a;
                line-height: 1.25;
                min-width: 0;
            }
            .cot-param__peso {
                flex: 0 0 auto;
                font-size: 0.7rem;
                font-weight: 700;
                color: #1d4ed8;
                background: #eff6ff;
                border-radius: 999px;
                padding: 0.08rem 0.4rem;
                white-space: nowrap;
            }
            .cot-param__meta {
                margin: 0.15rem 0 0.45rem;
                font-size: 0.7rem;
                color: #94a3b8;
            }
            .cot-param .form-control {
                border-radius: 10px;
                min-height: 36px;
                font-size: 0.88rem;
            }
            .cot-param .form-control[readonly] {
                background: #f8fafc !important;
                color: #64748b !important;
            }
            .cot-table-wrap {
                overflow-x: auto;
                border: 1px solid #eef2f7;
                border-radius: 14px;
            }
            .cot-table {
                width: 100%;
                min-width: 880px;
                margin: 0;
                border-collapse: separate;
                border-spacing: 0;
            }
            .cot-table thead th {
                background: #f8fafc;
                color: #64748b;
                font-size: 0.7rem;
                font-weight: 700;
                letter-spacing: 0.03em;
                text-transform: uppercase;
                border-bottom: 1px solid #eef2f7;
                padding: 0.7rem 0.65rem;
                white-space: nowrap;
            }
            .cot-table tbody td {
                padding: 0.65rem;
                border-bottom: 1px solid #f1f5f9;
                vertical-align: middle;
                background: #fff;
            }
            .cot-table tbody tr:last-child td { border-bottom: 0; }
            .cot-table .form-control,
            .cot-table .inputInv {
                border-radius: 10px !important;
                min-height: 36px;
                border: 1px solid #e5e7eb !important;
                background: #fff !important;
                max-width: none !important;
                width: 100%;
                pointer-events: auto;
            }
            .cot-table .inputInv {
                border: 0 !important;
                border-color: transparent !important;
                background: transparent !important;
                box-shadow: none !important;
                outline: none !important;
                border-radius: 0 !important;
                min-height: 0 !important;
                height: auto !important;
                padding: 0 !important;
                color: #0f172a !important;
                font-weight: 600;
                cursor: default;
                pointer-events: none;
                appearance: none;
                -webkit-appearance: none;
            }
            .cot-table .form-control[readonly] {
                background: #fff !important;
                border: 1px solid #e5e7eb !important;
                border-radius: 10px !important;
                min-height: 36px !important;
                height: auto !important;
                padding: 0.35rem 0.65rem !important;
                color: #0f172a !important;
                font-weight: 500;
                box-shadow: none !important;
            }
            .cot-table td.cot-total {
                background: #fff;
            }
            .cot-table td.cot-total input {
                font-weight: 700;
            }
            .cot-extra {
                margin-top: 1.1rem;
                padding-top: 0.2rem;
            }
            .cot-extra__title {
                margin: 0 0 0.65rem;
                font-size: 0.95rem;
                font-weight: 700;
                color: #0f172a;
            }
            .cot-extra .form-label {
                font-size: 0.78rem;
                font-weight: 650;
                color: #64748b;
            }
            .cot-extra .form-control {
                border-radius: 12px;
                min-height: 88px;
            }
            .prod-actions {
                display: flex;
                justify-content: flex-end;
                margin-top: 1rem;
                padding-top: 0.9rem;
                border-top: 1px solid #eef2f7;
            }
            .prod-actions > div {
                display: flex;
                gap: 0.55rem;
            }
            @media (max-width: 992px) {
                .cot-params__grid { grid-template-columns: 1fr 1fr; }
                .prod-card__head { flex-wrap: wrap; }
                .prod-progress { margin-left: 0; }
            }
            @media (max-width: 576px) {
                .cot-params__grid { grid-template-columns: 1fr; }
            }
        </style>

        <div class="cond-card">
            <div class="cond-card__head">
                <div class="cond-card__icon" aria-hidden="true">
                    <i class="fa-solid fa-file-contract"></i>
                </div>
                <div>
                    <h3 class="cond-card__title">Condiciones / reglas de esta licitación</h3>
                    <p class="cond-card__sub">Léelas con atención. Sin aceptarlas no puedes capturar precios.</p>
                </div>
                @if($condicionesTexto !== '')
                    @if($condicionesAceptadas)
                        <span class="cond-card__pill is-ok"><i class="fa-solid fa-check"></i> {{ $proveedorNombre ?: 'Este proveedor' }} aceptó</span>
                    @elseif($condicionesRechazadas)
                        <span class="cond-card__pill is-no"><i class="fa-solid fa-ban"></i> Rechazadas</span>
                    @else
                        <span class="cond-card__pill">Pendiente de aceptar</span>
                    @endif
                @endif
            </div>

            @if($condicionesTexto === '')
                <div class="cond-empty">
                    Esta licitación aún no tiene reglas cargadas por Compras. Puedes cotizar, pero conviene que las definan al editar la licitación.
                </div>
            @else
                <div class="cond-body">
                    <div>
                        <ol class="cond-rules">
                            @foreach($lineasCond as $i => $linea)
                                <li>
                                    <span class="cond-rules__n">{{ $i + 1 }}</span>
                                    <span>{{ $linea }}</span>
                                </li>
                            @endforeach
                        </ol>

                        @if(!empty($contextoRequisicion))
                            <div class="cond-note">
                                <strong>Contexto requisición:</strong> {{ $contextoRequisicion }}
                            </div>
                        @endif
                    </div>

                    <div>
                        @if($condicionesAceptadas)
                            <div class="cond-status is-ok">
                                <i class="fa-solid fa-circle-check me-1"></i>
                                {{ $proveedorNombre ?: 'Este proveedor' }} aceptó las reglas
                                @if(!empty($condicionesAceptadasAt))
                                    el {{ \Carbon\Carbon::parse($condicionesAceptadasAt)->format('d/m/Y H:i') }}
                                @endif.
                                Solo aplica a este proveedor. Ya puede capturar precios.
                            </div>
                        @elseif($condicionesRechazadas)
                            <div class="cond-status is-no">
                                <i class="fa-solid fa-ban me-1"></i>
                                Rechazaste las reglas
                                @if(!empty($condicionesRechazadasAt))
                                    el {{ \Carbon\Carbon::parse($condicionesRechazadasAt)->format('d/m/Y H:i') }}
                                @endif.
                                <div class="mt-1"><strong>Motivo:</strong> {{ $condicionesRechazoMotivo ?? '—' }}</div>
                            </div>
                            <form method="post" action="{{ route('ext_licitaciones.condiciones.aceptar', [$licitacion->id, $proveedor_id]) }}" class="mt-3">
                                @csrf
                                <button type="submit" class="btn btn-success w-100">
                                    <i class="fa-solid fa-check"></i> Cambiar de opinión y aceptar
                                </button>
                            </form>
                        @else
                            <div class="cond-choice">
                                <form method="post" action="{{ route('ext_licitaciones.condiciones.aceptar', [$licitacion->id, $proveedor_id]) }}" class="cond-choice__ok">
                                    @csrf
                                    <p class="cond-choice__kicker">Aceptar</p>
                                    <p class="cond-choice__copy">Confirmas que puedes cumplir estas reglas y pasas a capturar precios.</p>
                                    <button type="submit" class="btn btn-success">
                                        <i class="fa-solid fa-check"></i> Acepto las reglas y deseo cotizar
                                    </button>
                                </form>
                                <form method="post" action="{{ route('ext_licitaciones.condiciones.rechazar', [$licitacion->id, $proveedor_id]) }}" class="cond-choice__no">
                                    @csrf
                                    <p class="cond-choice__kicker">No acepto</p>
                                    <p class="cond-choice__copy">Si no puedes cumplirlas, indica el motivo.</p>
                                    <textarea name="motivo" class="form-control" rows="3" required
                                              placeholder="Ej. No puedo cumplir el plazo de entrega…"></textarea>
                                    <button type="submit" class="btn btn-outline-danger">
                                        <i class="fa-solid fa-xmark"></i> No acepto
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        </div>

        <div class="prod-card">
                    <div class="prod-card__head">
                        <div class="prod-card__icon" aria-hidden="true">
                            <i class="fa-solid fa-boxes-stacked"></i>
                        </div>
                        <div>
                            <h3 class="prod-card__title">Productos solicitados</h3>
                            <p class="prod-card__sub">Captura el costo, la marca y las observaciones de cada producto.</p>
                        </div>
                        <span class="prod-progress" id="progressBadge">
                            Progreso: <span id="progressText">0/0</span>
                        </span>
                    </div>
                        @if($bloqueoPrecios)
                            <div class="prod-lock">
                                <i class="fa-solid fa-lock"></i>
                                <span>La captura de precios está bloqueada hasta que <strong>aceptes las reglas</strong> de arriba.</span>
                            </div>
                        @endif
                        
                        <form action="/ext_licitaciones/update/{{$licitacion->id}}/{{$proveedor_id}}" 
                              method="POST"
                              enctype="multipart/form-data" 
                              class="g-3 needs-validation form"
                              id="licitacionForm" 
                              novalidate
                              @if($bloqueoPrecios) onsubmit="alert('Debes aceptar las reglas antes de guardar precios.'); return false;" @endif>
                            @csrf

                            <!-- Campo oculto para guardar borrador -->
                            <input type="hidden" name="is_draft" id="is_draft" value="0">

                            <!-- Implementación LiveWire -->
                            @php
                                $parametrosEvalArr = ($parametrosEval ?? collect())->map(function ($p) {
                                    return [
                                        'id' => $p->id,
                                        'nombre' => $p->nombre,
                                        'peso_pct' => $p->peso_pct,
                                        'sentido' => $p->sentido,
                                        'tipo_dato' => $p->tipo_dato,
                                    ];
                                })->values()->all();
                                $scoresValores = [];
                                foreach (($scoresProveedor ?? []) as $pid => $row) {
                                    $scoresValores[(int) $pid] = is_object($row) ? $row->valor : $row;
                                }
                            @endphp
                            @livewire('licitacion-detalle-prov-ext', [
                                'detalle' => old('detalle', $detalle ?? []),
                                'sololectura' => $bloqueoPrecios,
                                'licitacion_id' => $licitacion_id,
                                'proveedor_id' => $proveedor_id,
                                'fleteInterno' => $flete_interno ?? 0,
                                'fleteExterno' => $flete_externo ?? 0,
                                'parametrosEval' => $parametrosEvalArr,
                                'paramPrecioId' => $paramPrecioId ?? null,
                                'scoresProveedor' => $scoresValores,
                                'tipoParamNombre' => optional($licitacion->tipoParam)->nombre,
                                'totalCotizadoProveedor' => $totalCotizadoProveedor ?? 0,
                            ])

                            <!-- Sección para comentarios adicionales -->
                            <div class="cot-extra">
                                <h4 class="cot-extra__title">Información adicional</h4>
                                <div class="mb-3">
                                    <label for="comentarios" class="form-label">Comentarios o aclaraciones</label>
                                    <textarea name="comentarios" id="comentarios" class="form-control" rows="3" 
                                        placeholder="Incluye cualquier información adicional que consideres relevante...">{{ $comentarios ?? '' }}</textarea>
                                </div>
                                
                                @if($isAdjudicadaToThisProvider)
                                <!-- Mostrar la sección de documentos solo si la licitación está adjudicada a este proveedor -->
                                <div class="mb-3">
                                    <label for="documentacion" class="form-label">Documentación Adicional (Facturas, XML, etc.)</label>
                                    <input type="file" class="form-control" id="documentacion" name="documentacion">
                                    <div class="form-text">Como proveedor adjudicado, puedes adjuntar documentos como facturas, XML, etc. (Máx. 5MB, PDF)</div>
                                    
                                    @if(!empty($documento_adjunto))
                                        <div class="mt-2">
                                            <span class="badge bg-success">Documento adjunto</span>
                                            <a href="{{ asset('storage/licitaciones/docs/' . $documento_adjunto) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                                <i class="fa-solid fa-eye"></i> Ver documento
                                            </a>
                                        </div>
                                    @endif
                                </div>
                                @endif
                            </div>
                                
                            <!-- Botones de acción -->
                            <div class="prod-actions">
                                <div>
                                    <a href="{{ $urlVolver }}"
                                        class="btn btn-outline-secondary">
                                        <i class="fa-solid fa-arrow-left"></i> Salir
                                    </a>
                                    
                                    <button type="submit" class="btn btn-baseColor" id="btnGuardar"
                                            @if($bloqueoPrecios) disabled title="Acepta las reglas para poder guardar precios" @endif>
                                        <i class="fa-solid fa-check"></i> Guardar cambios
                                    </button>
                                    
                                    {{-- <button type="button" class="btn btn-success" id="btnEnviar">
                                        <i class="fa-solid fa-paper-plane"></i> Guardar y Enviar
                                    </button> --}}
                                </div>
                            </div>
                        </form>
        </div>
    </div>

    <!-- Modal de confirmación para enviar -->
    <div class="modal fade" id="modalConfirmarEnvio" tabindex="-1" aria-labelledby="modalConfirmarEnvioLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title" id="modalConfirmarEnvioLabel">Confirmar Envío</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning">
                        <i class="fa-solid fa-exclamation-triangle"></i> <strong>Importante:</strong> Una vez enviada la licitación, no podrás modificar los precios.
                    </div>
                    <p>¿Estás seguro de que deseas enviar esta licitación con los siguientes datos?</p>
                    
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Producto</th>
                                    <th class="text-end">Precio</th>
                                    <th>Marca</th>
                                </tr>
                            </thead>
                            <tbody id="resumenProductos">
                                <!-- Se completa dinámicamente con JS -->
                            </tbody>
                            <tfoot>
                                <tr class="table-primary">
                                    <th>Total</th>
                                    <th class="text-end" id="totalResumen">$0.00</th>
                                    <th></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fa-solid fa-times"></i> Cancelar
                    </button>
                    <button type="button" class="btn btn-success" id="btnConfirmarEnvio">
                        <i class="fa-solid fa-paper-plane"></i> Confirmar y Enviar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="{{ asset('js/validation.js') }}"></script>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Referencias a elementos del DOM
        const form = document.getElementById('licitacionForm');
        const btnGuardarBorrador = document.getElementById('btnGuardarBorrador');
        const btnEnviar = document.getElementById('btnEnviar');
        const btnConfirmarEnvio = document.getElementById('btnConfirmarEnvio');
        const isDraftInput = document.getElementById('is_draft');
        
        // Asegurar que los subtotales se calculen automáticamente al cargar la página
        window.addEventListener('load', function() {
            if (typeof Livewire !== 'undefined') {
                // Calcular todos los subtotales automáticamente
                Livewire.emit('calcularSubtotales');
            }
        });
        
        // Función para actualizar el progreso
        function actualizarProgreso() {
            const filas = document.querySelectorAll('table tbody tr');
            let completados = 0;
            let total = filas.length;
            
            filas.forEach(fila => {
                const inputCosto = fila.querySelector('input[wire\\:model*=".costo"]');
                if (inputCosto && parseFloat(inputCosto.value) > 0) {
                    completados++;
                }
            });
            
            const porcentaje = total > 0 ? Math.round((completados / total) * 100) : 0;
            const progressBadge = document.getElementById('progressBadge');
            const progressText = document.getElementById('progressText');
            
            progressText.textContent = `${completados}/${total} (${porcentaje}%)`;

            progressBadge.className = 'prod-progress';
            if (porcentaje === 100) {
                progressBadge.classList.add('is-done');
            } else if (porcentaje > 0) {
                progressBadge.classList.add('is-mid');
            }
            
            if (btnEnviar) {
                btnEnviar.disabled = porcentaje !== 100;
                if (porcentaje !== 100) {
                    btnEnviar.setAttribute('title', 'Debes completar todos los productos para enviar');
                } else {
                    btnEnviar.removeAttribute('title');
                }
            }
        }
        
        // Inicializar el progreso
        window.addEventListener('load', actualizarProgreso);
        
        // Escuchar cambios en los inputs de costo
        document.addEventListener('input', function(e) {
            if (e.target && e.target.getAttribute('wire:model') && e.target.getAttribute('wire:model').includes('.costo')) {
                actualizarProgreso();
            }
        });
        
        // Manejar guardado de borrador
        if (btnGuardarBorrador) {
            btnGuardarBorrador.addEventListener('click', function() {
                isDraftInput.value = "1";
                form.submit();
            });
        }
        
        // Manejar clic en botón enviar para mostrar modal
        if (btnEnviar) btnEnviar.addEventListener('click', function() {
            // Generar resumen de productos
            const filas = document.querySelectorAll('table tbody tr');
            const resumenProductos = document.getElementById('resumenProductos');
            let total = 0;
            
            // Limpiar contenido previo
            resumenProductos.innerHTML = '';
            
            filas.forEach(fila => {
                const inputNombre = fila.querySelector('input[wire\\:model*=".nombre"]');
                const inputCosto = fila.querySelector('input[wire\\:model*=".costo"]');
                const inputMarca = fila.querySelector('input[wire\\:model*=".marca"]');
                const inputCantidad = fila.querySelector('input[wire\\:model*=".cantidad"]');
                
                if (inputNombre && inputCosto && inputMarca && inputCantidad) {
                    const nombre = inputNombre.value;
                    const costo = parseFloat(inputCosto.value) || 0;
                    const marca = inputMarca.value || '-';
                    const cantidad = parseFloat(inputCantidad.value) || 0;
                    const subtotal = costo * cantidad;
                    
                    total += subtotal;
                    
                    // Crear fila en el resumen
                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td>${nombre}</td>
                        <td class="text-end">$${costo.toFixed(2)}</td>
                        <td>${marca}</td>
                    `;
                    resumenProductos.appendChild(tr);
                }
            });
            
            // Actualizar total
            document.getElementById('totalResumen').textContent = `$${total.toFixed(2)}`;
            
            // Mostrar modal
            const modal = new bootstrap.Modal(document.getElementById('modalConfirmarEnvio'));
            modal.show();
        });
        
        // Manejar confirmación de envío
        btnConfirmarEnvio.addEventListener('click', function() {
            // Cerrar modal
            bootstrap.Modal.getInstance(document.getElementById('modalConfirmarEnvio')).hide();
            
            // Establecer acción de envío y enviar formulario
            isDraftInput.value = "0";
            
            // Crear un formulario oculto para hacer el POST a la ruta de enviar
            const enviarForm = document.createElement('form');
            enviarForm.method = 'POST';
            enviarForm.action = "{{ route('ext_licitaciones.enviar', $licitacion->id) }}";
            enviarForm.style.display = 'none';
            
            // Añadir token CSRF
            const csrfToken = document.createElement('input');
            csrfToken.type = 'hidden';
            csrfToken.name = '_token';
            csrfToken.value = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            enviarForm.appendChild(csrfToken);
            
            // Añadir al documento y enviar
            document.body.appendChild(enviarForm);
            enviarForm.submit();
        });
    });
    </script>
 @endsection
