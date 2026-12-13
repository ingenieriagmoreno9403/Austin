@extends('layouts.app')
@section('content')
    @if ($mensaje = Session::get('successcalcular'))
        @php
            echo '<script language="JavaScript">
                ';
                echo
                    'Swal.fire({
                        title: "¡Licitación calculada exitosamente!",
                        text: "Proceso realizado de forma correcta",
                        icon: "success",
                        timer: 2000,
                        showConfirmButton: false
                    });';
                echo '
            </script>';
        @endphp
    @elseif($mensaje = Session::get('Errorpermisos'))
        @php
            echo '<script language="JavaScript">
                ';
                echo
                    'Swal.fire({
                        title: "¡No se encontro el permiso para efectuar la accion!",
                        text: "Comunicate al area de sistemas para validar permisos",
                        icon: "warning",
                        timer: 5000,
                        showConfirmButton: false
                    });';
                echo '
            </script>';
        @endphp
    @elseif($mensaje = Session::get('errorFechas'))
        @php
            echo '<script language="JavaScript">
                ';
                echo
                    'Swal.fire({
                        title: "¡Estas fechas no son validas!",
                        text: "La fecha ya se encuentra en sistema",
                        icon: "warning",
                        timer: 5000,
                        showConfirmButton: false
                    });';
                echo '
            </script>';
        @endphp
    @elseif($mensaje = Session::get('warningBD'))
        @php
            echo '<script language="JavaScript">
                ';
                echo
                    'Swal.fire({
                        title: "¡Fallo la acción!",
                        text: "Contacte a un superior para ver el error",
                        icon: "warning",
                        timer: 4000,
                        showConfirmButton: false
                    });';
                echo '
            </script>';
        @endphp
    @endif

   


    <link href="{{ asset('css/vistas.css') }}" rel="stylesheet">

    <style>
        .licitacion-filters {
            background: var(--table-soft, #f9fafb);
            border: 1px solid var(--table-border, #e5e7eb);
            margin-bottom: 0.85rem;
            padding: 0.55rem 0.75rem !important;
            border-radius: 14px !important;
            box-shadow: none;
        }
        .licitacion-filters form {
            gap: 0.35rem 0.65rem;
        }
        .licitacion-vistas {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding-right: 0.65rem;
            margin-right: 0.15rem;
            border-right: 1px solid var(--table-border, #e5e7eb);
        }
        .licitacion-vistas .btn-sm {
            min-height: 28px;
        }
        .licitacion-filters .filter-field {
            display: flex;
            align-items: center;
            gap: 0.35rem;
            flex: 0 1 auto;
            max-width: none;
        }
        .licitacion-filters .form-label {
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--table-muted, #6b7280);
            margin-bottom: 0;
            white-space: nowrap;
        }
        .licitacion-filters .form-select-sm {
            min-height: 28px;
            height: 28px;
            font-size: 0.78rem;
            padding: 0.15rem 0.4rem;
            width: auto;
            min-width: 120px;
            max-width: 200px;
            background: #ffffff !important;
            border: 1px solid var(--table-border, #e5e7eb) !important;
            border-radius: 10px !important;
            color: var(--table-text, #111827) !important;
        }
        .licitacion-filters .btn-sm {
            min-height: 28px;
            padding: 0.15rem 0.55rem;
            font-size: 0.78rem;
        }
        @media (max-width: 768px) {
            .licitacion-filters .filter-field {
                flex: 1 1 calc(50% - 0.5rem);
            }
            .licitacion-filters .form-select-sm {
                flex: 1;
                max-width: none;
            }
        }

        #modalNuevaLicitacion .modal-content {
            border: 1px solid var(--table-border, #e5e7eb);
            border-radius: 16px;
            box-shadow: 0 18px 40px rgba(15, 23, 42, 0.14);
            overflow: hidden;
        }
        #modalNuevaLicitacion .modal-header {
            border-bottom: 1px solid #eef2f7;
            padding: 1rem 1.25rem;
            background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
        }
        #modalNuevaLicitacion .modal-title {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 1.05rem;
            font-weight: 750;
            color: #0f172a;
        }
        #modalNuevaLicitacion .modal-title-icon {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #eff6ff;
            color: #0284c7;
            font-size: 0.95rem;
        }
        #modalNuevaLicitacion .modal-subtitle {
            margin: 0.15rem 0 0;
            font-size: 0.78rem;
            font-weight: 500;
            color: #64748b;
        }
        #modalNuevaLicitacion .modal-body {
            padding: 1.15rem 1.25rem;
        }
        #modalNuevaLicitacion .modal-footer {
            border-top: 1px solid #eef2f7;
            padding: 0.85rem 1.25rem;
            background: #f8fafc;
        }
        #modalNuevaLicitacion .form-label {
            font-size: 0.78rem;
            font-weight: 650;
            color: #64748b;
            margin-bottom: 0.35rem;
        }
        #modalNuevaLicitacion .form-control,
        #modalNuevaLicitacion .form-select {
            border: 1px solid var(--table-border, #e5e7eb);
            border-radius: 10px;
            min-height: 38px;
            font-size: 0.9rem;
        }
        #modalNuevaLicitacion .form-text {
            font-size: 0.72rem;
            color: #94a3b8;
        }
        #modalNuevaLicitacion textarea.form-control {
            min-height: 72px;
        }

        #modalCostos .modal-content {
            border: 1px solid var(--table-border, #e5e7eb);
            border-radius: 16px;
            box-shadow: 0 18px 40px rgba(15, 23, 42, 0.14);
            overflow: hidden;
        }
        #modalCostos .modal-header {
            border-bottom: 1px solid #eef2f7;
            padding: 1rem 1.25rem;
            background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
        }
        #modalCostos .modal-title {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 1.05rem;
            font-weight: 750;
            color: #0f172a;
        }
        #modalCostos .modal-title-icon {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #ecfdf5;
            color: #059669;
            font-size: 0.95rem;
            flex: 0 0 auto;
        }
        #modalCostos .modal-subtitle {
            margin: 0.15rem 0 0;
            font-size: 0.78rem;
            font-weight: 500;
            color: #64748b;
        }
        #modalCostos .modal-body {
            padding: 1.15rem 1.25rem 1.25rem;
            background: #fff;
        }
        .costos-kpis {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 0.65rem;
            margin-bottom: 1.15rem;
        }
        .costos-kpi {
            background: #f8fafc;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 0.7rem 0.85rem;
        }
        .costos-kpi__label {
            display: block;
            font-size: 0.68rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: #64748b;
        }
        .costos-kpi__value {
            display: block;
            margin-top: 0.15rem;
            font-size: 1.05rem;
            font-weight: 750;
            color: #0f172a;
            font-variant-numeric: tabular-nums;
        }
        .costos-sec {
            margin: 0 0 0.65rem;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: #64748b;
        }
        .costos-resumen {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 0.75rem;
            margin-bottom: 1.25rem;
        }
        .costos-card {
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 0.9rem 1rem 0.85rem;
            background: #fff;
        }
        .costos-card.is-best {
            border-color: #86efac;
            background: linear-gradient(180deg, #f0fdf4 0%, #ffffff 72%);
        }
        .costos-card.is-empty {
            background: #f8fafc;
        }
        .costos-card__top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 0.5rem;
        }
        .costos-card__name {
            font-weight: 700;
            color: #0f172a;
            line-height: 1.25;
        }
        .costos-card__badge {
            flex: 0 0 auto;
            font-size: 0.68rem;
            font-weight: 700;
            background: #dcfce7;
            color: #166534;
            border-radius: 999px;
            padding: 0.15rem 0.5rem;
            white-space: nowrap;
        }
        .costos-card__badge--muted {
            background: #e2e8f0;
            color: #475569;
        }
        .costos-card__amount {
            margin-top: 0.45rem;
            font-size: 1.35rem;
            font-weight: 750;
            color: #0f172a;
            letter-spacing: -0.02em;
            font-variant-numeric: tabular-nums;
            line-height: 1.1;
        }
        .costos-card.is-empty .costos-card__amount { color: #94a3b8; }
        .costos-card__meta {
            margin-top: 0.2rem;
            font-size: 0.78rem;
            color: #64748b;
        }
        .costos-card__bar {
            height: 6px;
            margin-top: 0.75rem;
            border-radius: 99px;
            background: #e5e7eb;
            overflow: hidden;
        }
        .costos-card__bar span {
            display: block;
            height: 100%;
            border-radius: 99px;
            background: #334155;
        }
        .costos-card.is-best .costos-card__bar span { background: #059669; }
        .costos-detalle__head {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 0.75rem;
            margin-bottom: 0.65rem;
        }
        .costos-detalle__head .costos-sec { margin-bottom: 0.1rem; }
        .costos-detalle__note {
            margin: 0;
            font-size: 0.78rem;
            color: #94a3b8;
        }
        .costos-table-wrap {
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            overflow: auto;
        }
        .costos-table {
            width: 100%;
            margin: 0;
            border-collapse: collapse;
        }
        .costos-table th {
            background: #f8fafc;
            color: #64748b;
            font-size: 0.68rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            padding: 0.65rem 0.85rem;
            border-bottom: 1px solid #e5e7eb;
            white-space: nowrap;
        }
        .costos-table td {
            padding: 0.72rem 0.85rem;
            border-bottom: 1px solid #f1f5f9;
            font-size: 0.88rem;
            color: #0f172a;
            vertical-align: middle;
        }
        .costos-table tbody tr:last-child td { border-bottom: 0; }
        .costos-table td.is-money {
            text-align: right;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }
        .costos-table tr.is-best td { background: #f0fdf4; }
        .costos-table tr.is-zero td.is-money { color: #94a3b8; font-weight: 600; }
        .costos-dash { color: #cbd5e1; }
        .costos-vacio {
            text-align: center;
            color: #64748b;
            background: #f8fafc;
            border: 1px dashed #e5e7eb;
            border-radius: 14px;
            padding: 2rem 1rem;
        }
        .costos-vacio i {
            display: block;
            font-size: 1.4rem;
            color: #94a3b8;
            margin-bottom: 0.45rem;
        }
        @media (max-width: 640px) {
            .costos-kpis { grid-template-columns: 1fr; }
            .costos-detalle__head { align-items: stretch; flex-direction: column; }
        }

        .licitacion-acciones {
            white-space: nowrap;
        }
        .licitacion-acciones-row {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            flex-wrap: nowrap;
        }
        .licitacion-acciones-row .btn {
            width: 2.15rem;
            height: 2.15rem;
            padding: 0;
            flex: 0 0 auto;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 0.55rem;
            font-size: 0.85rem;
        }
        .btn-prov-info {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            height: 1.7rem;
            padding: 0 0.5rem;
            border-radius: 0.45rem;
            border: 1px solid #e5e7eb !important;
            background: #f3f4f6 !important;
            color: #374151 !important;
            font-size: 0.72rem;
            font-weight: 600;
            line-height: 1;
            white-space: nowrap;
        }
        .btn-prov-info:hover,
        .btn-prov-info:focus {
            background: #e5e7eb !important;
            color: #111827 !important;
            border-color: #d1d5db !important;
        }
        .prov-tl {
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 0.9rem 1rem 0.85rem;
            margin-bottom: 0.75rem;
        }
        .prov-tl:last-child { margin-bottom: 0; }
        .prov-tl__name {
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 0.75rem;
        }
        .prov-tl__list {
            list-style: none;
            margin: 0;
            padding: 0;
        }
        .prov-tl__list li {
            position: relative;
            display: flex;
            gap: 0.75rem;
            padding-bottom: 1rem;
        }
        .prov-tl__list li:last-child { padding-bottom: 0; }
        .prov-tl__list li:not(:last-child)::before {
            content: "";
            position: absolute;
            left: 7px;
            top: 18px;
            bottom: 0;
            width: 2px;
            background: #e5e7eb;
        }
        .prov-tl__list li.is-done:not(:last-child)::before { background: #a7f3d0; }
        .prov-tl__list li.is-bad:not(:last-child)::before { background: #fecaca; }
        .prov-tl__dot {
            width: 16px;
            height: 16px;
            flex: 0 0 16px;
            margin-top: 1px;
            border-radius: 50%;
            background: #fff;
            box-shadow: 0 0 0 2px #d1d5db;
            z-index: 1;
        }
        .prov-tl__list li.is-done .prov-tl__dot { background: #059669; box-shadow: 0 0 0 2px #a7f3d0; }
        .prov-tl__list li.is-bad .prov-tl__dot { background: #dc2626; box-shadow: 0 0 0 2px #fecaca; }
        .prov-tl__title { font-size: 0.88rem; font-weight: 700; color: #0f172a; line-height: 1.2; }
        .prov-tl__when { font-size: 0.78rem; color: #64748b; margin-top: 0.1rem; }
        .prov-tl__note { font-size: 0.78rem; color: #047857; margin-top: 0.15rem; }
        .prov-tl__list li.is-bad .prov-tl__note { color: #b91c1c; }
        .prov-tl__list li.is-wait .prov-tl__title { color: #64748b; }
    </style>

    <!-- pantalla principal -->
    <div class="container-fluid format_page">
        <div class="row mb-4">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center header">
                    <div class="d-flex align-items-center">
                        <div class="header-icon me-3">
                            <i class="fas fa-scale-balanced"></i>
                        </div>
                        <div>
                            <h2 class="mb-0 text-marino fw-bold">Licitaciones</h2>
                            <p class="text-muted mb-0">
                                @if(($vista ?? 'activas') === 'historial')
                                    Adjudicadas y cerradas
                                @else
                                    Borradores y licitaciones en curso
                                @endif
                            </p>
                        </div>
                    </div>
                    <div class="header-actions d-flex flex-wrap align-items-center gap-2">
                        <a href="{{ route('licitaciones.parametros.index') }}" class="btn btn-outline-secondary">
                            <i class="fa-solid fa-sliders"></i> Parámetros
                        </a>
                        <a href="{{ route('licitaciones.calendario') }}" class="btn btn-outline-primary">
                            <i class="fa-solid fa-calendar-days"></i> Calendario
                        </a>
                        @if(($vista ?? 'activas') !== 'historial')
                        <button class="btn btn-baseColor" type="button" data-bs-toggle="modal" data-bs-target="#modalNuevaLicitacion">
                            <i class="fa-solid fa-plus"></i> Nueva Licitación
                        </button>
                        @endif

                        {{-- <button class="btn btn-baseColor-light position-relative" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasBottom2"
                            aria-controls="offcanvasBottom">
                            <i class="fa-solid fa-plus"></i> Crear desde Solicitud
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-primary">
                                {{ count($solicitudes_pendientes) }}+
                                <span class="visually-hidden">unread messages</span>
                            </span>
                        </button> --}}
                    </div>
                </div>
            </div>
        </div>

        @php
            $vistaActual = $vista ?? 'activas';
            $totalComparativas = count($varlista);
            $activasKpi = (int) ($kpis['activas'] ?? 0);
            $historialKpi = (int) ($kpis['historial'] ?? 0);
            $porVencer = 0;
            $conOC = 0;
            $hoyResumen = \Carbon\Carbon::now();

            foreach ($varlista as $item) {
                $fechaLimite = \Carbon\Carbon::parse($item->fecha_limite);
                $diasRestantes = $hoyResumen->diffInDays($fechaLimite, false);
                $estadoItem = isset($item->estado) ? trim(strtolower($item->estado)) : '';
                $estaAdjudicadaItem = in_array($estadoItem, ['adjudicada', 'cerrada'], true);

                if (isset($conOrden[$item->id])) {
                    $conOC++;
                }

                if (! $estaAdjudicadaItem && $diasRestantes >= 0 && $diasRestantes <= 3) {
                    $porVencer++;
                }
            }
        @endphp

        <!-- Tarjetas resumen -->
        <div class="row g-3 compras-kpi-row">
            <div class="col-6 col-md">
                <a href="{{ route('licitaciones.index', ['vista' => 'activas']) }}" class="text-decoration-none">
                    <div class="compras-kpi compras-kpi--success {{ $vistaActual === 'activas' ? 'border border-2' : '' }}">
                        <div class="compras-kpi__body">
                            <span class="compras-kpi__label">En curso</span>
                            <span class="compras-kpi__value">{{ $activasKpi }}</span>
                        </div>
                        <div class="compras-kpi__icon" aria-hidden="true">
                            <i class="fa-solid fa-circle-check"></i>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-6 col-md">
                <div class="compras-kpi compras-kpi--warning">
                    <div class="compras-kpi__body">
                        <span class="compras-kpi__label">Por vencer</span>
                        <span class="compras-kpi__value">{{ $vistaActual === 'activas' ? $porVencer : '—' }}</span>
                    </div>
                    <div class="compras-kpi__icon" aria-hidden="true">
                        <i class="fa-solid fa-hourglass-half"></i>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md">
                <a href="{{ route('licitaciones.index', ['vista' => 'historial']) }}" class="text-decoration-none">
                    <div class="compras-kpi compras-kpi--info {{ $vistaActual === 'historial' ? 'border border-2' : '' }}">
                        <div class="compras-kpi__body">
                            <span class="compras-kpi__label">Historial</span>
                            <span class="compras-kpi__value">{{ $historialKpi }}</span>
                        </div>
                        <div class="compras-kpi__icon" aria-hidden="true">
                            <i class="fa-solid fa-trophy"></i>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-6 col-md">
                <div class="compras-kpi compras-kpi--secondary">
                    <div class="compras-kpi__body">
                        <span class="compras-kpi__label">{{ $vistaActual === 'historial' ? 'En este historial' : 'En este listado' }}</span>
                        <span class="compras-kpi__value">{{ $totalComparativas }}</span>
                    </div>
                    <div class="compras-kpi__icon" aria-hidden="true">
                        <i class="fa-solid fa-clipboard-list"></i>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md">
                <div class="compras-kpi compras-kpi--secondary">
                    <div class="compras-kpi__body">
                        <span class="compras-kpi__label">Con OC</span>
                        <span class="compras-kpi__value">{{ $conOC }}</span>
                    </div>
                    <div class="compras-kpi__icon" aria-hidden="true">
                        <i class="fa-solid fa-file-invoice-dollar"></i>
                    </div>
                </div>
            </div>
        </div>

        {{-- tabla de licitaciones principal  --}}
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-orange">
                    {{ ($vista ?? 'activas') === 'historial' ? 'Historial de licitaciones' : 'Listado de licitaciones' }}
                </h6>
            </div>
            <div class="card-body">
                @if(($vista ?? 'activas') === 'historial' && count($varlista) === 0)
                    <div class="alert alert-info py-2 mb-3">
                        Aquí solo aparecen licitaciones <strong>adjudicadas o cerradas</strong>.
                        La de la requisición demo sigue en <strong>borrador</strong>:
                        <a href="{{ route('licitaciones.index', ['vista' => 'activas']) }}" class="alert-link">ver En curso</a>
                        (folio <code>LIC-REQ-REQ-DEMO-261125</code>).
                    </div>
                @endif
                <div class="table-responsive">
                    <div class="filters licitacion-filters">
                        <form id="filtroLicitaciones" class="d-flex flex-wrap align-items-center">
                            <div class="licitacion-vistas">
                                <a href="{{ route('licitaciones.index', ['vista' => 'activas']) }}"
                                   class="btn btn-sm {{ ($vista ?? 'activas') === 'activas' ? 'btn-baseColor' : 'btn-baseColor-light' }}">
                                    <i class="fa-solid fa-folder-open"></i> En curso
                                </a>
                                <a href="{{ route('licitaciones.index', ['vista' => 'historial']) }}"
                                   class="btn btn-sm {{ ($vista ?? 'activas') === 'historial' ? 'btn-baseColor' : 'btn-baseColor-light' }}">
                                    <i class="fa-solid fa-clock-rotate-left"></i> Historial
                                </a>
                            </div>
                            <div class="filter-field">
                                <label class="form-label" for="filtroEstado">Estado</label>
                                <select class="form-select form-select-sm" id="filtroEstado" aria-label="Filtrar por estado">
                                    <option value="all">Todas</option>
                                    @if(($vista ?? 'activas') === 'historial')
                                        <option value="adjudicadas">Adjudicadas</option>
                                        <option value="con_oc">Con OC</option>
                                    @else
                                        <option value="borradores">Borradores</option>
                                        <option value="activas">Activas</option>
                                        <option value="vencer">Por vencer</option>
                                        <option value="vencidas">Vencidas</option>
                                    @endif
                                </select>
                            </div>
                            <button type="button" class="btn btn-baseColor-light btn-sm flex-shrink-0" id="btnAplicarFiltros">
                                <i class="fa-solid fa-filter"></i> Filtrar
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm flex-shrink-0" id="btnLimpiarFiltros">
                                Limpiar
                            </button>
                        </form>
                    </div>

                    <table class="table table-striped table-hover display modern-table w-100" id="tableLicitaciones">
                        <thead>
                            <tr>
                                <th class="text-center">Acciones</th>
                                <th class="text-center">ID</th>
                                <th class="text-center">Folio</th>
                                <th class="text-center">Nombre</th>
                                <th class="text-center">Estado</th>
                                <th class="text-center">Fecha Creación</th>
                                <th class="text-center">Fecha Límite</th>
                                <th class="text-center">Descripción</th>
                                <th class="text-center">Proveedores</th>
                            </tr>
                        </thead>

                    <tbody>
                        @foreach ($varlista as $vis)
                            @php
                                // Calcular estado y clase CSS
                                $fechaLimite = \Carbon\Carbon::parse($vis->fecha_limite);
                                $fechaCreacion = \Carbon\Carbon::parse($vis->fecha_creacion);
                                $hoy = \Carbon\Carbon::now();
                                $diasRestantes = $hoy->diffInDays($fechaLimite, false);
                                
                                $estadoClase = '';
                                $estadoTexto = '';
                                $filterClass = '';
                                
                                // Debug - Para ver el valor exacto de estado
                                $estadoActual = isset($vis->estado) ? $vis->estado : 'no definido';
                                $estaAdjudicada = false;
                                
                                // Comprobar específicamente si está adjudicada o cerrada (comparando string)
                                if (isset($vis->estado) && (trim(strtolower($vis->estado)) === 'adjudicada' || trim(strtolower($vis->estado)) === 'cerrada')) {
                                    $estaAdjudicada = true;
                                }
                                
                                // Verificar si tiene orden de compra asociada en estado "enviada" o posterior
                                $tieneOrdenCompra = isset($conOrden[$vis->id]);
                                
                                // Lógica de estados - Con prioridad para adjudicada o cerrada
                                $estadoDb = isset($vis->estado) ? trim(strtolower((string) $vis->estado)) : '';
                                $proveedores = (int) ($conteoProveedores[$vis->id] ?? 0);

                                if ($estaAdjudicada) {
                                    $estadoTextoBase = $estadoDb === 'cerrada' ? 'Cerrada' : 'Adjudicada';
                                    
                                    if ($tieneOrdenCompra) {
                                        $estadoClase = 'bg-purple text-white';
                                        $estadoTexto = $estadoTextoBase . ' (Con OC)';
                                        $filterClass = 'con_oc';
                                    } else {
                                        $estadoClase = 'bg-info text-white';
                                        $estadoTexto = $estadoTextoBase;
                                        $filterClass = 'adjudicadas';
                                    }
                                } elseif (($estadoDb === 'borrador' || $estadoDb === '') && $proveedores === 0) {
                                    $estadoClase = 'bg-secondary text-white';
                                    $estadoTexto = 'Borrador';
                                    $filterClass = 'borradores';
                                } elseif ($diasRestantes < 0) {
                                    $estadoClase = 'bg-danger text-white';
                                    $estadoTexto = 'Vencida';
                                    $filterClass = 'vencidas';
                                } elseif ($diasRestantes <= 3) {
                                    $estadoClase = 'bg-warning';
                                    $estadoTexto = 'Por Vencer';
                                    $filterClass = 'vencer';
                                } else {
                                    $estadoClase = 'bg-success text-white';
                                    $estadoTexto = 'Activa';
                                    $filterClass = 'activas';
                                }
                                
                            @endphp
                            
                            <tr class="filter-row {{ $filterClass }}">
                                <td class="text-center licitacion-acciones">
                                    <div class="licitacion-acciones-row">
                                        {{-- <a class="btn btn-baseColor btn-sm" href="{{ route('licitaciones.show', $vis->id) }}" title="Ver Datos de Licitación">
                                            <i class="fa-solid fa-eye"></i>
                                        </a> --}}
                                        <a class="btn btn-primary btn-sm" title="Editar Licitación"
                                            href="{{ route('licitaciones.editar', $vis->id) }}">
                                            <i class="fa-solid fa-pen"></i>
                                        </a>
                                        <a class="btn btn-baseColor btn-sm" title="Comparar Precios"
                                            href="{{ route('licitaciones.comparar', $vis->id) }}">
                                            <i class="fa-solid fa-scale-balanced"></i>
                                        </a>
                                        <button type="button" class="btn btn-success btn-sm js-ver-costos"
                                            data-id="{{ $vis->id }}"
                                            data-folio="{{ $vis->folio }}"
                                            data-url="{{ route('licitaciones.costos', $vis->id) }}"
                                            title="Ver Costos por Proveedor">
                                            <i class="fa-solid fa-money-bill-wave"></i>
                                        </button>
                                        <button type="button" class="btn btn-danger btn-sm" data-bs-toggle="modal"
                                            data-bs-target="#cancelModal" data-id="{{ $vis->id }}" title="Eliminar Licitación">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                                <td class="text-center">{{ $vis->id }}</td>
                                <td class="text-center text-truncate">{{ $vis->folio }}</td>
                                <td>{{ $vis->nombre }}</td>
                                <td class="text-center">
                                    <span class="badge {{ $estadoClase }}">{{ $estadoTexto }}</span>
                                </td>
                                <td class="text-center" data-order="{{ $fechaCreacion->format('Y-m-d') }}">{{ $fechaCreacion->format('d/m/Y') }}</td>
                                <td class="text-center">
                                    {{ \Carbon\Carbon::parse($vis->fecha_limite)->format('d/m/Y') }}
                                    @if ($diasRestantes >= 0 && $diasRestantes <= 3 && !$estaAdjudicada)
                                        <span class="badge bg-warning text-dark">{{ $diasRestantes }} días</span>
                                    @elseif ($diasRestantes < 0 && !$estaAdjudicada)
                                        <span class="badge bg-danger">Vencida</span>
                                    @endif
                                </td>
                                <td>
                                    @if (strlen($vis->descripcion_detalle) > 50)
                                        {{ substr($vis->descripcion_detalle, 0, 50) }}...
                                        <a href="#" data-bs-toggle="tooltip" data-bs-placement="top" title="{{ $vis->descripcion_detalle }}">
                                            <i class="fa-solid fa-info-circle"></i>
                                        </a>
                                    @else
                                        {{ $vis->descripcion_detalle }}
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <span class="badge bg-secondary">{{ $proveedores }}</span>
                                        <button type="button"
                                                class="btn btn-sm btn-prov-info"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalProvInfo{{ $vis->id }}"
                                                title="Información por proveedor">
                                            <i class="fa-solid fa-circle-info"></i> Información
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                </div>
            </div>
        </div>
    </div>

                @foreach ($varlista as $visModal)
                    @php $filasProv = $infoProveedores[$visModal->id] ?? collect(); @endphp
                    <div class="modal fade" id="modalProvInfo{{ $visModal->id }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-lg modal-dialog-scrollable">
                            <div class="modal-content">
                                <div class="modal-header border-0 pb-0">
                                    <div>
                                        <h5 class="modal-title mb-0">Proveedores</h5>
                                        <div class="text-muted small">{{ $visModal->folio }} · {{ $visModal->nombre }}</div>
                                    </div>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                                </div>
                                <div class="modal-body">
                                    @forelse ($filasProv as $provInfo)
                                        <div class="prov-tl">
                                            <div class="prov-tl__name">{{ $provInfo->nombre }}</div>
                                            <ol class="prov-tl__list">
                                                <li class="is-done">
                                                    <span class="prov-tl__dot" aria-hidden="true"></span>
                                                    <div>
                                                        <div class="prov-tl__title">Invitado a la licitación</div>
                                                        <div class="prov-tl__when">{{ $provInfo->invitacion_txt ?: 'Sin fecha de invitación' }}</div>
                                                    </div>
                                                </li>
                                                @if($provInfo->rechazo)
                                                    <li class="is-bad">
                                                        <span class="prov-tl__dot" aria-hidden="true"></span>
                                                        <div>
                                                            <div class="prov-tl__title">No aceptó las reglas</div>
                                                            @if($provInfo->motivo !== '')
                                                                <div class="prov-tl__note">{{ $provInfo->motivo }}</div>
                                                            @endif
                                                        </div>
                                                    </li>
                                                @elseif($provInfo->acepto)
                                                    <li class="is-done">
                                                        <span class="prov-tl__dot" aria-hidden="true"></span>
                                                        <div>
                                                            <div class="prov-tl__title">Aceptó las reglas</div>
                                                            @if($provInfo->acepto_txt)
                                                                <div class="prov-tl__when">{{ $provInfo->acepto_txt }}</div>
                                                            @endif
                                                            @if($provInfo->tiempo_reglas)
                                                                <div class="prov-tl__note">{{ $provInfo->tiempo_reglas }} después de la invitación</div>
                                                            @endif
                                                        </div>
                                                    </li>
                                                @else
                                                    <li class="is-wait">
                                                        <span class="prov-tl__dot" aria-hidden="true"></span>
                                                        <div>
                                                            <div class="prov-tl__title">Reglas sin respuesta</div>
                                                            <div class="prov-tl__when">Todavía no acepta ni rechaza</div>
                                                        </div>
                                                    </li>
                                                @endif
                                                @if($provInfo->envio)
                                                    <li class="is-done">
                                                        <span class="prov-tl__dot" aria-hidden="true"></span>
                                                        <div>
                                                            <div class="prov-tl__title">Envió la propuesta</div>
                                                            @if($provInfo->envio_txt)
                                                                <div class="prov-tl__when">{{ $provInfo->envio_txt }}</div>
                                                            @endif
                                                            @if($provInfo->acepto && $provInfo->tiempo_propuesta)
                                                                <div class="prov-tl__note">{{ $provInfo->tiempo_propuesta }} después de aceptar las reglas</div>
                                                            @endif
                                                        </div>
                                                    </li>
                                                @else
                                                    <li class="is-wait">
                                                        <span class="prov-tl__dot" aria-hidden="true"></span>
                                                        <div>
                                                            <div class="prov-tl__title">Propuesta sin enviar</div>
                                                            <div class="prov-tl__when">Aún no manda su cotización</div>
                                                        </div>
                                                    </li>
                                                @endif
                                            </ol>
                                        </div>
                                    @empty
                                        <div class="text-muted">Esta licitación no tiene proveedores invitados.</div>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach

    <div class="modal fade" id="modalCostos" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <div class="modal-title" id="modalCostosTitulo">
                        <span class="modal-title-icon" aria-hidden="true">
                            <i class="fa-solid fa-money-bill-wave"></i>
                        </span>
                        <div>
                            <div>Costos capturados</div>
                            <p class="modal-subtitle" id="modalCostosSub">Licitación</p>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body" id="modalCostosCuerpo">Cargando...</div>
            </div>
        </div>
    </div>


    <!-- Modal preguntar eliminado-->
    <div class="modal fade" id="cancelModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" id="modalDeleteForm">
                @csrf
                @method('DELETE')
                <div class="modal-content">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title" id="exampleModalLabel">
                            <i class="fa-solid fa-triangle-exclamation me-2"></i>Eliminar Licitación
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body text-center p-4">
                        <i class="fa-solid fa-trash fa-3x text-danger mb-3"></i>
                        <h5 class="text-dark">¿Está seguro que desea eliminar esta licitación?</h5>
                        <p class="text-muted">Esta acción no se puede deshacer.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fa-solid fa-xmark me-1"></i> Cancelar
                        </button>
                        <button type="submit" class="btn btn-danger">
                            <i class="fa-solid fa-trash me-1"></i> Eliminar
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>


    <!-- Modal Nueva Licitación -->
    <div class="modal fade" id="modalNuevaLicitacion" tabindex="-1" aria-labelledby="modalNuevaLicitacionLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <form action="{{ route('licitaciones.store') }}" method="POST" class="needs-validation" novalidate>
                    @csrf
                    <div class="modal-header">
                        <div class="modal-title" id="modalNuevaLicitacionLabel">
                            <span class="modal-title-icon" aria-hidden="true">
                                <i class="fa-solid fa-scale-balanced"></i>
                            </span>
                            <div>
                                <div>Nueva Licitación</div>
                                <p class="modal-subtitle">Captura la información general para iniciar la licitación.</p>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label" for="folio">Folio <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="folio" id="folio" minlength="3"
                                    maxlength="10" placeholder="Ej: COT-192" required>
                                <div class="form-text">Folio único de la licitación</div>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label" for="nombre">Nombre <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="nombre" id="nombre"
                                    placeholder="Ej: Compra de equipos informáticos" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="descripcion_detalle">Descripción</label>
                                <textarea class="form-control" id="descripcion_detalle" name="descripcion_detalle"
                                    rows="3" placeholder="Detalles de la licitación"></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="condiciones">Condiciones / reglas <span class="text-danger">*</span></label>
                                <textarea class="form-control" id="condiciones" name="condiciones"
                                    rows="4" required
                                    placeholder="Reglas de la empresa para participar: plazos, documentación, entrega, penalizaciones, etc."></textarea>
                                <div class="form-text">Las verá el proveedor invitado en su portal antes de cotizar.</div>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label" for="tipo_param_id">Tipo / familia de evaluación</label>
                                <select class="form-select" name="tipo_param_id" id="tipo_param_id">
                                    <option value="">Sin plantilla (definir después)</option>
                                    @foreach(($tiposParam ?? []) as $tipo)
                                        <option value="{{ $tipo->id }}">{{ $tipo->nombre }}</option>
                                    @endforeach
                                </select>
                                <div class="form-text">Copia parámetros precargados (precio, entrega, etc.) editables por licitación.</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="fecha_creacion">Fecha de inicio <span class="text-danger">*</span></label>
                                <input type="date" id="fecha_creacion" name="fecha_creacion"
                                    class="form-control" value="{{ date('Y-m-d') }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="fecha_limite">Fecha límite <span class="text-danger">*</span></label>
                                <input type="date" id="fecha_limite" name="fecha_limite" class="form-control" required>
                                <div class="form-text">Fecha límite para recepción de ofertas</div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                            Cancelar
                        </button>
                        <button class="btn btn-baseColor" type="submit">
                            <i class="fa-solid fa-check me-1"></i>Crear Licitación
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Insertar Modal Solicitudes-->
    <div class="offcanvas offcanvas-bottom" tabindex="-1" id="offcanvasBottom2" aria-labelledby="offcanvasBottomLabel"
        style="height:80vh">
        <div class="offcanvas-header bg-light">
            <h5 class="offcanvas-title" id="offcanvasBottomLabel">
                <i class="fa-solid fa-plus me-2"></i>Nueva Licitación desde Solicitud
            </h5>
            
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>

        <div class="offcanvas-body">
            <div class="container-fluid">
                <form action="{{ route('licitaciones.storeSolicitud') }}" method="POST" class="form g-3 needs-validation"
                    novalidate>
                    @csrf
                    
                    <div class="card mb-3">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="fa-solid fa-clipboard-list me-2"></i>Información General</h5>
                        </div>
                        <div class="card-body">

                            <div class="row g-3">
                                <div class="col-md-12">
                                    <!-- solicitud -->
                                    <div class="form-outline">
                                        <label class="form-label" for="nombre">Seleccione Solicitud</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fa-solid fa-file-import"></i></span>
                                            <select name="id_servicio" id="id_servicio" class="form-select" required>
                                                <option value="" selected>Selccione ...</option>
                                                @foreach($solicitudes_pendientes as $key)
                                                    <option value="{{$key->id}}">{{$key->folio}} &nbsp;&nbsp;{{$key->nombre}}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="form-text">Seleccione la solicitud que desea aplicar</div>
                                    </div>
                                </div>

                                {{-- <div class="col-md-6">
                                    <!-- folio -->
                                    <div class="form-outline">
                                        <label class="form-label" for="nombre">Folio</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fa-solid fa-hashtag"></i></span>
                                            <input type="text" class="form-control" name="folio" id="folio" minlength="3"
                                            maxlength="10" placeholder="Ej: COT-192" required />
                                        </div>
                                        <div class="form-text">Ingrese un folio único</div>
                                    </div>
                                </div> --}}
                            </div>
                      
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <!-- nombre -->
                                    <div class="form-outline">
                                        <label class="form-label" for="nombre">Nombre de Licitación</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fa-solid fa-tag"></i></span>
                                            <input type="text" class="form-control" name="nombre" id="nombre"
                                                placeholder="Ej: Compra de equipos informáticos" required />
                                        </div>
                                        <div class="form-text">Ingrese un nombre descriptivo para la licitación</div>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <!-- descripcion detalle -->
                                    <div class="form-outline">
                                        <label class="form-label" for="descripcion_detalle">Descripción</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fa-solid fa-align-left"></i></span>
                                            <textarea class="form-control" id="descripcion_detalle" name="descripcion_detalle" 
                                                rows="1" placeholder="Detalles de la licitación"></textarea>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <!-- fecha creacion-->
                                    <div class="form-outline">
                                        <label class="form-label" for="fecha_creacion">Fecha de Inicio</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fa-solid fa-calendar"></i></span>
                                            <input type="date" id="fecha_creacion" name="fecha_creacion"
                                                class="form-control" value="{{ date('Y-m-d') }}" required />
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <!-- fecha limite-->
                                    <div class="form-outline">
                                        <label class="form-label" for="fecha_limite">Fecha Límite</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fa-solid fa-calendar-check"></i></span>
                                            <input type="date" id="fecha_limite" name="fecha_limite" 
                                                class="form-control" required />
                                        </div>
                                        <div class="form-text">Fecha límite para recepción de ofertas</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Guardar Licitación -->
                    <div class="text-end">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="offcanvas">
                            <i class="fa-solid fa-xmark me-1"></i>Cancelar
                        </button>
                        <button class="btn btn-primary" type="submit">
                            <i class="fa-solid fa-check me-1"></i>Crear Licitación
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="{{ asset('js/validation.js') }}"></script>
    <script src="{{ asset('js/table.js') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Inicializar tooltips
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });

            // Modal de eliminación
            const modal = document.getElementById('cancelModal');
            modal.addEventListener('show.bs.modal', function(event) {
                const button = event.relatedTarget;
                const id = button.getAttribute('data-id');
                const form = document.getElementById('modalDeleteForm');
                const route = "{{ route('licitaciones.destroy', ':id') }}".replace(':id', id);
                form.setAttribute('action', route);
            });

            // Filtrado de licitaciones
            const filterRows = document.querySelectorAll('.filter-row');
            const filtroEstado = document.getElementById('filtroEstado');
            const formFiltros = document.getElementById('filtroLicitaciones');

            function aplicarFiltroLicitaciones() {
                const filter = filtroEstado ? filtroEstado.value : 'all';
                filterRows.forEach(row => {
                    if (filter === 'all' || row.classList.contains(filter)) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            }

            if (formFiltros) {
                formFiltros.addEventListener('submit', function(e) {
                    e.preventDefault();
                    aplicarFiltroLicitaciones();
                });
            }

            document.getElementById('btnAplicarFiltros')?.addEventListener('click', aplicarFiltroLicitaciones);

            document.querySelectorAll('.js-ver-costos').forEach(function (boton) {
                boton.addEventListener('click', function () {
                    var cuerpo = document.getElementById('modalCostosCuerpo');
                    var sub = document.getElementById('modalCostosSub');
                    var folio = boton.getAttribute('data-folio');
                    sub.textContent = 'Licitación #' + boton.getAttribute('data-id') + (folio ? ' · ' + folio : '');
                    cuerpo.textContent = 'Cargando...';
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalCostos')).show();
                    fetch(boton.getAttribute('data-url'), {
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' }
                    }).then(function (respuesta) {
                        if (!respuesta.ok) throw new Error('costos');
                        return respuesta.text();
                    }).then(function (html) {
                        cuerpo.innerHTML = html;
                    }).catch(function () {
                        cuerpo.textContent = 'No se pudieron cargar los costos.';
                    });
                });
            });

            document.getElementById('btnLimpiarFiltros')?.addEventListener('click', function() {
                if (filtroEstado) {
                    filtroEstado.value = 'all';
                }
                aplicarFiltroLicitaciones();
            });

            // Validación para fecha límite posterior a fecha inicio
            const fechaInicio = document.getElementById('fecha_creacion');
            const fechaLimite = document.getElementById('fecha_limite');
            
            if (fechaInicio && fechaLimite) {
                fechaInicio.addEventListener('change', function() {
                    fechaLimite.min = fechaInicio.value;
                    
                    if (fechaLimite.value && fechaLimite.value < fechaInicio.value) {
                        fechaLimite.value = fechaInicio.value;
                    }
                });
                
                // Establecer la fecha mínima al cargar la página
                fechaLimite.min = fechaInicio.value || new Date().toISOString().split('T')[0];
            }
        });
    </script>
@endsection
