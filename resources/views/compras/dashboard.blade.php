@extends('layouts.app')
@section('content')
<link href="{{ asset('css/vistas.css') }}" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

<style>
    .cd-header {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        padding: .9rem 1.1rem;
    }
    .cd-kpi {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        padding: 1rem 1.1rem;
        height: 100%;
        position: relative;
    }
    .cd-kpi .cd-title {
        font-size: .92rem;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
    }
    .cd-kpi .cd-en {
        font-size: .75rem;
        color: #94a3b8;
        margin: 0 0 .55rem;
    }
    .cd-kpi .cd-value {
        font-size: 1.75rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.1;
    }
    .cd-kpi .cd-sub {
        font-size: .8rem;
        color: #64748b;
        margin-top: .25rem;
    }
    .cd-kpi .cd-fuente {
        font-size: .72rem;
        color: #94a3b8;
        margin-top: .55rem;
    }
    .cd-kpi .cd-links a {
        font-size: .78rem;
        text-decoration: none;
        margin-right: .75rem;
    }
    .cd-badge {
        position: absolute;
        top: .85rem;
        right: .9rem;
        font-size: .7rem;
        font-weight: 700;
        padding: .15rem .45rem;
        border-radius: 999px;
    }
    .cd-badge.warn { background: #ffedd5; color: #c2410c; }
    .cd-badge.bad { background: #fee2e2; color: #b91c1c; }
    .cd-tone-ok .cd-value { color: #15803d; }
    .cd-tone-warn .cd-value { color: #c2410c; }
    .cd-tone-bad .cd-value { color: #b91c1c; }
    .cd-panel {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        padding: 1rem 1.1rem;
        height: 100%;
    }
    .cd-panel h3 {
        font-size: 1rem;
        font-weight: 700;
        margin: 0 0 .85rem;
    }
    .cd-alerta {
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        padding: .65rem .75rem;
        margin-bottom: .55rem;
        display: flex;
        justify-content: space-between;
        gap: .75rem;
        align-items: flex-start;
    }
    .cd-alerta.critico { border-left: 4px solid #dc2626; }
    .cd-alerta.atencion { border-left: 4px solid #ea580c; }
    .cd-alerta .tag {
        font-size: .68rem;
        font-weight: 700;
        text-transform: uppercase;
        margin-bottom: .15rem;
    }
    .cd-alerta.critico .tag { color: #dc2626; }
    .cd-alerta.atencion .tag { color: #ea580c; }
    .cd-alerta .ttl { font-size: .86rem; font-weight: 600; color: #0f172a; }
    .cd-alerta .det { font-size: .78rem; color: #64748b; }
    .cd-updated { font-size: .78rem; color: #94a3b8; }
    .cd-filters {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .65rem 1.15rem;
    }
    .cd-field {
        display: inline-flex;
        align-items: center;
        gap: .45rem;
        min-width: 0;
    }
    .cd-field label {
        margin: 0;
        font-size: .72rem;
        font-weight: 600;
        color: #94a3b8;
        white-space: nowrap;
        line-height: 1;
    }
    .cd-field .form-control {
        height: 34px;
        border-radius: 12px;
        padding-top: 0;
        padding-bottom: 0;
        font-size: .84rem;
    }
    .cd-field input[type="date"] {
        width: 158px;
    }
    .cd-field input[readonly] {
        width: 84px;
        background: #f8fafc !important;
        color: #475569 !important;
    }
    .cd-filter-actions {
        display: inline-flex;
        align-items: center;
        gap: .5rem;
        margin-left: auto;
    }
    .cd-filter-actions .btn {
        height: 34px;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        padding: 0 .95rem;
        font-size: .84rem;
    }
</style>

<div class="container-fluid format_page">
    <div class="row mb-3">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center header flex-wrap gap-2">
                <div class="d-flex align-items-center">
                    <div class="header-icon me-3">
                        <i class="fa-solid fa-gauge-high"></i>
                    </div>
                    <div>
                        <h2 class="mb-0 text-marino fw-bold">Dashboard ejecutivo</h2>
                        <p class="text-muted mb-0">Compras · actualización automática</p>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ $parametrosUrl }}" class="btn btn-outline-secondary btn-sm">Parámetros</a>
                    <a href="{{ route('compras.reportes.index') }}" class="btn btn-outline-secondary btn-sm">Reportes</a>
                </div>
            </div>
        </div>
    </div>

    <div class="cd-header mb-3">
        <div class="cd-filters">
            <div class="cd-field">
                <label for="cd-desde">Desde</label>
                <input type="date" id="cd-desde" class="form-control" value="{{ $desde }}">
            </div>
            <div class="cd-field">
                <label for="cd-hasta">Hasta</label>
                <input type="date" id="cd-hasta" class="form-control" value="{{ $hasta }}">
            </div>
            <div class="cd-field">
                <label for="cd-moneda">Moneda</label>
                <input type="text" id="cd-moneda" class="form-control" value="MXN" readonly>
            </div>
            <div class="cd-filter-actions">
                <button type="button" class="btn btn-outline-secondary" id="cd-12m">Últimos 12 meses</button>
                <button type="button" class="btn btn-primary" id="cd-refresh">Actualizar</button>
            </div>
        </div>
        <div class="cd-updated mt-2" id="cd-updated">Cargando…</div>
    </div>

    <div class="row g-3 mb-3" id="cd-kpis">
        @for($i = 0; $i < 9; $i++)
            <div class="col-md-6 col-xl-4">
                <div class="cd-kpi cd-skeleton">
                    <p class="cd-title">—</p>
                    <p class="cd-en">—</p>
                    <div class="cd-value">…</div>
                </div>
            </div>
        @endfor
    </div>

    <div class="row g-3 mb-4">
        <div class="col-xl-7">
            <div class="cd-panel">
                <h3>Gasto mensual (MXN)</h3>
                <canvas id="cd-chart" height="140"></canvas>
                <div class="cd-updated mt-2" id="cd-chart-note"></div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="cd-panel">
                <h3>Alertas que requieren acción</h3>
                <div id="cd-alertas">
                    <div class="text-muted small">Cargando alertas…</div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal definición --}}
<div class="modal fade" id="cdDefModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="cdDefTitle">Definición</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body" id="cdDefBody"></div>
        </div>
    </div>
</div>

<script>
(function () {
    const dataUrl = @json($dataUrl);
    const desdeEl = document.getElementById('cd-desde');
    const hastaEl = document.getElementById('cd-hasta');
    const kpisEl = document.getElementById('cd-kpis');
    const alertasEl = document.getElementById('cd-alertas');
    const updatedEl = document.getElementById('cd-updated');
    const chartNote = document.getElementById('cd-chart-note');
    let chart = null;
    let timer = null;
    let polling = 20;
    const defs = {};

    function qs() {
        const p = new URLSearchParams();
        if (desdeEl.value) p.set('desde', desdeEl.value);
        if (hastaEl.value) p.set('hasta', hastaEl.value);
        return p.toString();
    }

    function badgeHtml(badge, tone) {
        if (!badge) return '';
        const cls = tone === 'bad' ? 'bad' : 'warn';
        return `<span class="cd-badge ${cls}">${badge}</span>`;
    }

    function renderKpis(kpis) {
        kpisEl.innerHTML = '';
        (kpis || []).forEach((k) => {
            defs[k.id] = k.definicion;
            const toneClass = k.tone === 'ok' ? 'cd-tone-ok' : (k.tone === 'warn' ? 'cd-tone-warn' : (k.tone === 'bad' ? 'cd-tone-bad' : ''));
            const col = document.createElement('div');
            col.className = 'col-md-6 col-xl-4';
            col.innerHTML = `
                <div class="cd-kpi ${toneClass}">
                    ${badgeHtml(k.badge, k.tone)}
                    <p class="cd-title">${k.titulo}</p>
                    <p class="cd-en">${k.titulo_en || ''}</p>
                    <div class="cd-value">${k.valor}</div>
                    ${k.subtitulo ? `<div class="cd-sub">${k.subtitulo}</div>` : ''}
                    <div class="cd-fuente">${k.fuente || ''}</div>
                    <div class="cd-links mt-2">
                        <a href="#" data-def="${k.id}" class="cd-def-link">Ver definición</a>
                        <a href="${k.detalle_url || '#'}">Ir al detalle</a>
                    </div>
                </div>`;
            kpisEl.appendChild(col);
        });

        kpisEl.querySelectorAll('.cd-def-link').forEach((a) => {
            a.addEventListener('click', (e) => {
                e.preventDefault();
                const id = a.getAttribute('data-def');
                document.getElementById('cdDefTitle').textContent = 'Definición';
                document.getElementById('cdDefBody').textContent = defs[id] || '';
                const modal = new bootstrap.Modal(document.getElementById('cdDefModal'));
                modal.show();
            });
        });
    }

    function renderAlertas(alertas) {
        if (!alertas || !alertas.length) {
            alertasEl.innerHTML = '<div class="text-muted small">Sin alertas pendientes.</div>';
            return;
        }
        alertasEl.innerHTML = alertas.map((a) => `
            <div class="cd-alerta ${a.nivel}">
                <div>
                    <div class="tag">${a.nivel === 'critico' ? 'Crítico' : 'Atención'}</div>
                    <div class="ttl">${a.titulo}</div>
                    <div class="det">${a.detalle || ''}</div>
                </div>
                <a class="btn btn-sm btn-outline-secondary" href="${a.url || '#'}">Abrir</a>
            </div>
        `).join('');
    }

    function renderChart(grafica, actualizado) {
        const ctx = document.getElementById('cd-chart');
        const data = {
            labels: grafica.labels || [],
            datasets: [
                {
                    label: 'Gasto total',
                    data: grafica.gasto_total || [],
                    borderColor: '#16a34a',
                    backgroundColor: 'rgba(22,163,74,.12)',
                    tension: 0.25,
                    borderWidth: 2,
                    pointRadius: 2,
                },
                {
                    label: 'Bajo contrato',
                    data: grafica.bajo_contrato || [],
                    borderColor: '#2563eb',
                    borderDash: [6, 4],
                    tension: 0.25,
                    borderWidth: 2,
                    pointRadius: 2,
                },
            ],
        };
        if (chart) {
            chart.data = data;
            chart.update('none');
        } else {
            chart = new Chart(ctx, {
                type: 'line',
                data,
                options: {
                    responsive: true,
                    plugins: { legend: { position: 'bottom' } },
                    scales: {
                        y: {
                            ticks: {
                                callback: (v) => {
                                    if (v >= 1e6) return (v / 1e6).toFixed(1) + 'M';
                                    if (v >= 1e3) return (v / 1e3).toFixed(0) + 'K';
                                    return v;
                                },
                            },
                        },
                    },
                },
            });
        }
        chartNote.textContent = actualizado ? ('Actualizado: ' + actualizado + ' (hora de Monterrey)') : '';
    }

    async function load() {
        try {
            const res = await fetch(dataUrl + '?' + qs(), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const data = await res.json();
            renderKpis(data.kpis || []);
            renderAlertas(data.alertas || []);
            renderChart(data.grafica || {}, data.actualizado_at);
            updatedEl.textContent = 'Actualizado: ' + (data.actualizado_at || '—') + ' · refresco cada ' + (data.polling_segundos || polling) + 's';
            polling = data.polling_segundos || polling;
            schedule();
        } catch (e) {
            updatedEl.textContent = 'No se pudo actualizar el dashboard.';
            console.error(e);
        }
    }

    function schedule() {
        if (timer) clearInterval(timer);
        timer = setInterval(load, Math.max(5, polling) * 1000);
    }

    document.getElementById('cd-refresh').addEventListener('click', load);
    document.getElementById('cd-12m').addEventListener('click', () => {
        const hasta = new Date();
        const desde = new Date(hasta.getFullYear(), hasta.getMonth() - 11, 1);
        const iso = (d) => d.toISOString().slice(0, 10);
        desdeEl.value = iso(desde);
        hastaEl.value = iso(hasta);
        load();
    });
    desdeEl.addEventListener('change', load);
    hastaEl.addEventListener('change', load);

    load();
})();
</script>
@endsection
