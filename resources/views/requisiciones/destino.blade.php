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
</style>

<div class="container-fluid format_page">
    <div class="row mb-3">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                <div>
                    <a href="{{ route('requisiciones.show', $requisicion->id) }}" class="text-muted text-decoration-none small">← {{ $requisicion->folio }}</a>
                    <h2 class="mb-1 text-marino fw-bold">¿A dónde va esta compra?</h2>
                    <p class="text-muted mb-0">Requisición autorizada. Elige si sigue a licitación o a una orden de compra directa.</p>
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
                        <i class="fa-solid fa-scale-balanced me-1"></i> Ir a licitación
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
                        <label class="form-label small mb-1">Proveedor <span class="text-danger">*</span></label>
                        <select name="proveedor_id" class="form-select" required>
                            <option value="">Selecciona…</option>
                            @foreach($proveedores as $p)
                                <option value="{{ $p->id }}">{{ $p->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <button type="submit" class="btn btn-outline-dark w-100">
                            <i class="fa-solid fa-cart-shopping me-1"></i> Crear OC
                        </button>
                    </div>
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
@endsection
