@extends('layouts.app')
@section('content')
<link href="{{ asset('css/vistas.css') }}" rel="stylesheet">

<style>
    .dest-card {
        border: 1px solid #e5e7eb;
        border-radius: 16px;
        padding: 1.25rem;
        background: #fff;
        height: 100%;
        transition: border-color .15s, box-shadow .15s;
    }
    .dest-card:hover { border-color: #94a3b8; box-shadow: 0 8px 24px rgba(15,23,42,.08); }
    .dest-card h3 { font-size: 1.05rem; font-weight: 800; color: #0f172a; margin: .4rem 0 .35rem; }
    .dest-card p { color: #64748b; font-size: .9rem; margin-bottom: .9rem; }
    .dest-icon { font-size: 1.6rem; color: #1e3a5f; }
    .dest-prov-note { font-size: .78rem; color: #64748b; margin-top: .35rem; }
    .dest-prov-box { position: relative; }
    .dest-prov-list {
        position: absolute;
        z-index: 30;
        left: 0;
        right: 0;
        top: calc(100% + .25rem);
        max-height: 280px;
        overflow-y: auto;
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        box-shadow: 0 12px 28px rgba(15, 23, 42, .12);
        padding: .35rem;
    }
    .dest-prov-item {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .5rem;
        text-align: left;
        border: 0;
        background: transparent;
        border-radius: 8px;
        padding: .45rem .55rem;
        font-size: .9rem;
    }
    .dest-prov-item:hover { background: #f8fafc; }
    .dest-prov-item.is-blocked {
        color: #991b1b;
        cursor: not-allowed;
        background: #fef2f2;
    }
    .dest-prov-item.is-picked { background: #eff6ff; }
    .dest-prov__tag {
        flex: 0 0 auto;
        font-size: .68rem;
        font-weight: 700;
        color: #991b1b;
        background: #fee2e2;
        border-radius: 999px;
        padding: .1rem .45rem;
    }
    .dest-prov-empty { padding: .55rem; color: #64748b; font-size: .85rem; }
</style>

<div class="container-fluid format_page">
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center header flex-wrap gap-2">
                <div class="d-flex align-items-center">
                    <div class="header-icon me-3">
                        <i class="fa-solid fa-shuffle"></i>
                    </div>
                    <div>
                        <div class="mb-1">
                            <a href="{{ route('requisiciones.show', $requisicion->id) }}" class="text-muted text-decoration-none small">
                                <i class="fa-solid fa-chevron-left me-1"></i>{{ $requisicion->folio }}
                            </a>
                        </div>
                        <h2 class="mb-0 text-marino fw-bold">¿A dónde va esta compra?</h2>
                        <p class="text-muted mb-0">Requisición autorizada. Elige si sigue a licitación o a una orden de compra directa.</p>
                    </div>
                </div>
                <div class="header-actions d-flex align-items-center gap-2">
                    <a href="{{ route('requisiciones.show', $requisicion->id) }}" class="btn btn-outline-secondary">
                        <i class="fa-solid fa-arrow-left me-1"></i> Volver
                    </a>
                </div>
            </div>
        </div>
    </div>

    @if(session('success')) <div class="alert alert-success py-2">{{ session('success') }}</div> @endif
    @if(session('warning')) <div class="alert alert-warning py-2">{{ session('warning') }}</div> @endif
    @if($errors->any())
        <div class="alert alert-danger py-2"><ul class="mb-0 ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-lg-6">
            <div class="dest-card">
                <div class="dest-icon"><i class="fa-solid fa-gavel"></i></div>
                <h3>Licitación</h3>
                <p>Invitar proveedores, cotizar, comparar y adjudicar. Ideal cuando hay competencia o Capex / montos relevantes.</p>
                <form method="post" action="{{ route('requisiciones.destino.confirmar', $requisicion->id) }}">
                    @csrf
                    <input type="hidden" name="destino" value="licitacion">
                    <button type="submit" class="btn btn-baseColor">
                        <i class="fa-solid fa-scale-balanced me-1"></i> Generar Licitación
                    </button>
                </form>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="dest-card">
                <div class="dest-icon"><i class="fa-solid fa-file-invoice-dollar"></i></div>
                <h3>Orden de compra directa</h3>
                <p>Genera una OC en borrador con las partidas catalogadas hacia un proveedor elegido (sin licitar).</p>
                <form method="post" action="{{ route('requisiciones.destino.confirmar', $requisicion->id) }}" class="row g-2 align-items-end">
                    @csrf
                    <input type="hidden" name="destino" value="oc_directa">
                    <div class="col-md-8">
                        <label class="form-label small mb-1" for="proveedor_buscar">Proveedor <span class="text-danger">*</span></label>
                        <div class="dest-prov-box" id="dest-prov-box">
                            <input type="hidden" name="proveedor_id" id="proveedor_id" value="">
                            <input type="text" id="proveedor_buscar" class="form-control" placeholder="Buscar proveedor…" autocomplete="off">
                            <div class="dest-prov-list d-none" id="proveedor_lista">
                                @forelse($proveedores as $p)
                                    <button type="button"
                                            class="dest-prov-item {{ $p->puede_invitar ? '' : 'is-blocked' }}"
                                            data-id="{{ $p->id }}"
                                            data-ok="{{ $p->puede_invitar ? '1' : '0' }}"
                                            data-nombre="{{ $p->nombre }}">
                                        <span>{{ $p->nombre }}</span>
                                        @unless($p->puede_invitar)
                                            <span class="dest-prov__tag">{{ $p->doc_etiqueta }}</span>
                                        @endunless
                                    </button>
                                @empty
                                    <div class="dest-prov-empty">No hay proveedores activos.</div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <button type="submit" class="btn btn-outline-dark w-100">
                            <i class="fa-solid fa-cart-shopping me-1"></i> Crear OC
                        </button>
                    </div>
                    <div class="col-12 dest-prov-note">Los marcados en rojo no tienen la documentación al día y no se pueden elegir.</div>
                </form>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <div class="fw-bold mb-2">Partidas de {{ $requisicion->folio }}</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead>
                        <tr>
                            <th>Descripción</th>
                            <th>UM</th>
                            <th class="text-end">Cantidad</th>
                            <th>Tipo</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($requisicion->detalles as $d)
                            <tr>
                                <td>{{ $d->descripcion }}</td>
                                <td>{{ $d->unidad_medida }}</td>
                                <td class="text-end">{{ rtrim(rtrim(number_format((float)$d->cantidad, 4, '.', ','), '0'), '.') }}</td>
                                <td>
                                    @if($d->producto_id)
                                        <span class="badge bg-success">Catalogado</span>
                                    @else
                                        <span class="badge bg-secondary">No catalogado</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="small text-muted mt-2">Solo las partidas catalogadas pasan a licitación u OC.</div>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var box = document.getElementById('dest-prov-box');
    var input = document.getElementById('proveedor_buscar');
    var lista = document.getElementById('proveedor_lista');
    var hidden = document.getElementById('proveedor_id');
    var form = input ? input.closest('form') : null;
    if (!box || !input || !lista || !hidden) return;

    var items = Array.prototype.slice.call(lista.querySelectorAll('.dest-prov-item'));

    function abrir() {
        lista.classList.remove('d-none');
        filtrar();
    }

    function filtrar() {
        var q = input.value.trim().toLowerCase();
        var visibles = 0;
        items.forEach(function (btn) {
            var nombre = (btn.getAttribute('data-nombre') || '').toLowerCase();
            var show = q === '' || nombre.indexOf(q) !== -1;
            btn.classList.toggle('d-none', !show);
            if (show) visibles++;
        });
        var vacio = lista.querySelector('.dest-prov-empty.js-filter');
        if (!vacio) {
            vacio = document.createElement('div');
            vacio.className = 'dest-prov-empty js-filter d-none';
            vacio.textContent = 'Sin coincidencias';
            lista.appendChild(vacio);
        }
        vacio.classList.toggle('d-none', visibles !== 0);
    }

    input.addEventListener('focus', abrir);
    input.addEventListener('input', function () {
        if (hidden.value) {
            var elegido = lista.querySelector('.dest-prov-item.is-picked');
            var nombre = elegido ? (elegido.getAttribute('data-nombre') || '') : '';
            if (input.value !== nombre) {
                hidden.value = '';
                items.forEach(function (btn) { btn.classList.remove('is-picked'); });
            }
        }
        abrir();
    });

    lista.addEventListener('mousedown', function (ev) {
        var btn = ev.target.closest('.dest-prov-item');
        if (!btn) return;
        ev.preventDefault();
        if (btn.getAttribute('data-ok') !== '1') return;
        hidden.value = btn.getAttribute('data-id') || '';
        input.value = btn.getAttribute('data-nombre') || '';
        items.forEach(function (el) { el.classList.toggle('is-picked', el === btn); });
        lista.classList.add('d-none');
    });

    document.addEventListener('mousedown', function (ev) {
        if (!box.contains(ev.target)) lista.classList.add('d-none');
    });

    if (form) {
        form.addEventListener('submit', function (ev) {
            if (hidden.value) return;
            ev.preventDefault();
            input.focus();
            abrir();
        });
    }
});
</script>
@endsection
