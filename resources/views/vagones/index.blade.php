@extends('layouts.app')
@section('content')
<link href="{{ asset('css/vistas.css') }}" rel="stylesheet">

<style>
    .vg-card {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        padding: 1rem 1.1rem;
        height: 100%;
    }
    .vg-card .vg-label { font-size: .78rem; color: #64748b; font-weight: 600; text-transform: uppercase; }
    .vg-card .vg-value { font-size: 1.7rem; font-weight: 800; color: #0f172a; line-height: 1.1; }
    .vg-badge-transito { background: #dbeafe; color: #1d4ed8; }
    .vg-badge-industria { background: #dcfce7; color: #166534; }
    .vg-badge-otro { background: #fef3c7; color: #92400e; }
    .vg-badge-remitidos { background: #f3e8ff; color: #6b21a8; }
    .vg-est-transito { background: #dbeafe; color: #1d4ed8; border: 1px solid #bfdbfe; }
    .vg-est-llegada { background: #ccfbf1; color: #0f766e; border: 1px solid #99f6e4; }
    .vg-est-completo { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
    .vg-est-alerta { background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }
    .vg-est-neutro { background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; }
    .vg-table td, .vg-table th { font-size: .82rem; vertical-align: middle; white-space: nowrap; }
    .vg-table td.vg-edit { cursor: cell; }
    .vg-table td.vg-edit:hover { outline: 1px dashed #94a3b8; outline-offset: -2px; }
    .vg-table td.vg-edited { background: #fef9c3 !important; }
    .vg-table td.vg-saving { background: #e0f2fe !important; }
    .vg-table td.vg-edit input { min-width: 120px; }
    .vg-import {
        background: #fff;
        border: 1px dashed #cbd5e1;
        border-radius: 14px;
        padding: 1rem 1.15rem;
    }
</style>

<div class="container-fluid format_page">
    <div class="row mb-3">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center header flex-wrap gap-2">
                <div class="d-flex align-items-center">
                    <div class="header-icon me-3">
                        <i class="fa-solid fa-train"></i>
                    </div>
                    <div>
                        <h2 class="mb-0 text-marino fw-bold">Logística de vagones</h2>
                        <p class="text-muted mb-0">Importa el archivo Ferromex y consulta en vivo dónde vienen / están los vagones</p>
                    </div>
                </div>
                <div>
                    <button type="button" class="btn btn-outline-dark btn-sm" data-bs-toggle="modal" data-bs-target="#modalColumnas">
                        <i class="fa-solid fa-table-columns me-1"></i> Configurar columnas
                    </button>
                </div>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success py-2">{{ session('success') }}</div>
    @endif
    @if(session('warning'))
        <div class="alert alert-warning py-2">{{ session('warning') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger py-2">
            <ul class="mb-0 ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    @if(!($tablaLista ?? true))
        <div class="alert alert-warning">Falta correr la migración de vagones.</div>
    @endif

    <div class="vg-import mb-3">
        <form method="post" action="{{ route('vagones.importar') }}" enctype="multipart/form-data" class="row g-2 align-items-end">
            @csrf
            <div class="col-md-7">
                <label class="form-label fw-semibold">Importar archivo Ferromex (CSV / Excel)</label>
                <input type="file" name="archivo" class="form-control" accept=".csv,.txt,.xlsx,.xls" required>
                <div class="form-text">Se pueden importar las veces que se necesite (p. ej. cada 4 horas). Solo se actualizan vagones con cambios.</div>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-baseColor w-100">
                    <i class="fa-solid fa-file-import me-1"></i> Importar
                </button>
            </div>
        </form>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-md-2">
            <div class="vg-card">
                <div class="vg-label">Total</div>
                <div class="vg-value">{{ $resumen['total'] ?? 0 }}</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="vg-card">
                <div class="vg-label">En tránsito</div>
                <div class="vg-value text-primary">{{ $resumen['en_transito'] ?? 0 }}</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="vg-card">
                <div class="vg-label">Otro FFCC</div>
                <div class="vg-value" style="color:#b45309">{{ $resumen['en_otro_ffcc'] ?? 0 }}</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="vg-card">
                <div class="vg-label">En industria</div>
                <div class="vg-value text-success">{{ $resumen['en_industria'] ?? 0 }}</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="vg-card">
                <div class="vg-label">Remitidos</div>
                <div class="vg-value" style="color:#7e22ce">{{ $resumen['remitidos'] ?? 0 }}</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="vg-card">
                <div class="vg-label">Actualizados hoy</div>
                <div class="vg-value">{{ $resumen['actualizados_hoy'] ?? 0 }}</div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <form method="get" class="row g-2 align-items-end">
                <div class="col-md-2">
                    <label class="form-label small mb-0">Equipo</label>
                    <input type="text" name="equipo" class="form-control form-control-sm" value="{{ $filtros['equipo'] ?? '' }}" placeholder="GATX…">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-0">Estación</label>
                    <select name="estacion" class="form-select form-select-sm">
                        <option value="">Todas</option>
                        @foreach($estaciones as $e)
                            <option value="{{ $e }}" {{ ($filtros['estacion'] ?? '') === $e ? 'selected' : '' }}>{{ $e }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-0">Tipo embarque</label>
                    <select name="tipo_embarque" class="form-select form-select-sm">
                        <option value="">Todos</option>
                        @foreach($tipos as $t)
                            <option value="{{ $t }}" {{ ($filtros['tipo_embarque'] ?? '') === $t ? 'selected' : '' }}>{{ $t }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-0">Estatus viaje</label>
                    <select name="estatus_viaje" class="form-select form-select-sm">
                        <option value="">Todos</option>
                        @foreach($estatus as $es)
                            <option value="{{ $es }}" {{ ($filtros['estatus_viaje'] ?? '') === $es ? 'selected' : '' }}>{{ $es }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-0">Mostrar</label>
                    <select name="alcance" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="ultima" {{ ($filtros['alcance'] ?? 'ultima') === 'ultima' ? 'selected' : '' }}>Última importación</option>
                        <option value="todos" {{ ($filtros['alcance'] ?? 'ultima') === 'todos' ? 'selected' : '' }}>Todo el histórico</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-0">Buscar</label>
                    <input type="text" name="q" class="form-control form-control-sm" value="{{ $filtros['q'] ?? '' }}" placeholder="Origen, destino, guía…">
                </div>
                <div class="col-12 d-flex gap-1 justify-content-end">
                    <button class="btn btn-sm btn-dark" type="submit">Filtrar</button>
                    <a href="{{ route('vagones.index') }}" class="btn btn-sm btn-outline-secondary">Limpiar</a>
                </div>
            </form>
        </div>
    </div>

    @php
        $colsVista = $columnasVista ?? [];
        $primerTotal = null;
        foreach ($colsVista as $i => $c) {
            if ($c['total']) { $primerTotal = $i; break; }
        }
    @endphp

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <span class="fw-semibold">Vista en vivo</span>
            <span class="text-muted small">
                {{ method_exists($vagones, 'total') ? $vagones->total() : $vagones->count() }} registro(s)
                · Doble clic en una celda amarilla/editable para cambiarla a mano
            </span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped table-hover mb-0 vg-table">
                    <thead class="table-dark">
                        <tr>
                            @foreach($colsVista as $c)
                                <th class="{{ $c['total'] ? 'text-end' : '' }}">{{ $c['etiqueta'] }}{{ $c['editable'] ? ' ✎' : '' }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($vagones as $v)
                            @php $manuales = (array) ($v->campos_manuales ?? []); @endphp
                            <tr>
                                @foreach($colsVista as $c)
                                    @php
                                        $raw = $v->{$c['clave']};
                                        $txt = \App\Support\VagonColumnas::formatear($c['tipo'], $raw);
                                        $clase = \App\Support\VagonColumnas::claseBadge($c['clave'], $raw);
                                        $valIn = \App\Support\VagonColumnas::valorParaInput($c['tipo'], $raw);
                                        $cls = trim(
                                            ($c['negrita'] ? 'fw-semibold ' : '')
                                            .($c['alerta'] && $raw ? 'text-danger fw-semibold ' : '')
                                            .($c['total'] ? 'text-end ' : '')
                                            .($c['editable'] ? 'vg-edit ' : '')
                                            .(in_array($c['clave'], $manuales, true) ? 'vg-edited' : '')
                                        );
                                    @endphp
                                    <td class="{{ $cls }}"
                                        @if($c['editable'])
                                            data-id="{{ $v->id }}"
                                            data-campo="{{ $c['clave'] }}"
                                            data-tipo="{{ $c['tipo'] }}"
                                            data-valor="{{ $valIn }}"
                                            title="Doble clic para editar"
                                        @endif>
                                        @if($clase)
                                            <span class="badge {{ $clase }}">{{ $txt }}</span>
                                        @else
                                            {{ $txt }}
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ max(1, count($colsVista)) }}" class="text-center text-muted py-4">
                                    Aún no hay vagones. Importa el archivo Ferromex para verlos aquí.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if($primerTotal !== null && $vagones->count() > 0)
                        <tfoot>
                            <tr class="table-light fw-bold">
                                @if($primerTotal > 0)
                                    <td colspan="{{ $primerTotal }}" class="text-end">
                                        TOTALES ({{ method_exists($vagones, 'total') ? $vagones->total() : $vagones->count() }} vagones)
                                    </td>
                                @endif
                                @foreach(array_slice($colsVista, $primerTotal) as $c)
                                    @if($c['total'])
                                        <td class="text-end">{{ number_format($totales[$c['clave']] ?? 0, 2) }}</td>
                                    @else
                                        <td></td>
                                    @endif
                                @endforeach
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
            @if(method_exists($vagones, 'links'))
                <div class="p-3">{{ $vagones->links() }}</div>
            @endif
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">Últimas importaciones</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Archivo</th>
                            <th>Usuario</th>
                            <th>Leídas</th>
                            <th>Nuevos</th>
                            <th>Actualizados</th>
                            <th>Sin cambio</th>
                            <th>Errores</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($importaciones as $imp)
                            <tr>
                                <td>{{ optional($imp->created_at)->format('d/m/Y H:i') }}</td>
                                <td>{{ $imp->archivo_nombre }}</td>
                                <td>{{ optional($imp->usuario)->name ?: '—' }}</td>
                                <td>{{ $imp->filas_leidas }}</td>
                                <td>{{ $imp->insertados }}</td>
                                <td>{{ $imp->actualizados }}</td>
                                <td>{{ $imp->sin_cambio }}</td>
                                <td>{{ $imp->errores }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-3">Sin importaciones aún</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Modal: Configurar columnas (catálogo de visibilidad / edición) --}}
<div class="modal fade" id="modalColumnas" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form method="post" action="{{ route('vagones.columnas.guardar') }}" class="modal-content">
            @csrf
            <input type="hidden" name="alcance" value="{{ $filtros['alcance'] ?? 'ultima' }}">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold mb-0">Configurar columnas</h5>
                    <small class="text-muted">Elige qué se ve, qué se puede editar a mano y en qué orden.</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-2">
                    Las celdas editadas a mano se marcan en amarillo y <strong>no se sobrescriben</strong> cuando importas un archivo nuevo.
                </p>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Columna</th>
                                <th class="text-center">Ver</th>
                                <th class="text-center">Editable</th>
                                <th style="width:90px;">Orden</th>
                                <th>Nombre en tabla</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach(($columnasTodas ?? []) as $c)
                                <tr>
                                    <td class="small">{{ $c['etiqueta_default'] }} <span class="text-muted">({{ $c['clave'] }})</span></td>
                                    <td class="text-center">
                                        <input type="checkbox" class="form-check-input" name="cfg[{{ $c['clave'] }}][visible]" value="1" {{ $c['visible'] ? 'checked' : '' }}>
                                    </td>
                                    <td class="text-center">
                                        <input type="checkbox" class="form-check-input" name="cfg[{{ $c['clave'] }}][editable]" value="1" {{ $c['editable'] ? 'checked' : '' }}>
                                    </td>
                                    <td>
                                        <input type="number" min="0" class="form-control form-control-sm" name="cfg[{{ $c['clave'] }}][orden]" value="{{ $c['orden'] }}">
                                    </td>
                                    <td>
                                        <input type="text" maxlength="80" class="form-control form-control-sm" name="cfg[{{ $c['clave'] }}][etiqueta]" value="{{ $c['etiqueta'] }}">
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-baseColor btn-sm">Guardar columnas</button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    const csrf = '{{ csrf_token() }}';
    const urlCelda = '{{ url('/vagones') }}';

    document.querySelectorAll('td.vg-edit').forEach(td => {
        td.addEventListener('dblclick', () => {
            if (td.querySelector('input')) return;

            const tipo = td.dataset.tipo;
            const id = td.dataset.id;
            const campo = td.dataset.campo;
            const original = td.dataset.valor || '';
            const prevHtml = td.innerHTML;
            const prevClass = td.className;
            let terminado = false;

            const input = document.createElement('input');
            input.className = 'form-control form-control-sm';
            input.type = tipo === 'fecha' ? 'datetime-local' : (tipo === 'numero' ? 'number' : 'text');
            if (tipo === 'numero') input.step = '0.01';
            input.value = original;

            td.innerHTML = '';
            td.appendChild(input);
            input.focus();

            const cancelar = () => {
                if (terminado) return;
                terminado = true;
                td.innerHTML = prevHtml;
                td.className = prevClass;
            };

            const guardar = async () => {
                if (terminado) return;
                if (input.value === original) return cancelar();
                terminado = true;
                td.classList.add('vg-saving');
                try {
                    const res = await fetch(`${urlCelda}/${id}/celda`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                        body: JSON.stringify({ campo, valor: input.value }),
                    });
                    const data = await res.json();
                    if (!res.ok || !data.ok) {
                        alert(data.message || 'No se pudo guardar la celda.');
                        td.innerHTML = prevHtml;
                        td.className = prevClass;
                        return;
                    }
                    td.dataset.valor = data.valor_input || '';
                    const txt = data.texto;
                    td.innerHTML = data.clase
                        ? `<span class="badge ${data.clase}"></span>`
                        : '';
                    if (data.clase) {
                        td.querySelector('span').textContent = txt;
                    } else {
                        td.textContent = txt;
                    }
                    td.classList.remove('vg-saving');
                    td.classList.add('vg-edited');
                } catch (e) {
                    alert('Error de conexión al guardar la celda.');
                    td.innerHTML = prevHtml;
                    td.className = prevClass;
                }
            };

            input.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') { e.preventDefault(); input.blur(); }
                if (e.key === 'Escape') { e.preventDefault(); cancelar(); }
            });
            input.addEventListener('blur', guardar);
        });
    });
})();
</script>
@endsection
