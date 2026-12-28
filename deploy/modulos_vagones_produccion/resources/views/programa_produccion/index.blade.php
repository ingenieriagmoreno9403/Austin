@extends('layouts.app')
@section('content')
<link href="{{ asset('css/vistas.css') }}" rel="stylesheet">

<style>
    .pp-box { background:#fff; border:1px solid #e5e7eb; border-radius:14px; padding:1rem 1.1rem; }
    .pp-table th, .pp-table td { font-size:.78rem; vertical-align:middle; white-space:nowrap; }
    .pp-table thead tr.pp-grp th { background:#0f172a; color:#fff; text-align:center !important; }
    .pp-table thead tr.pp-sub th { background:#1e293b; color:#e2e8f0; text-align:center !important; font-weight:600; }
    .pp-table thead tr.pp-fix th { background:#334155; color:#fff; }
    .pp-in { width:100%; min-width:88px; font-size:.78rem; padding:.15rem .3rem; }
    .pp-num { width:78px; text-align:right; }
    .pp-saving { background:#fef9c3 !important; }
    .pp-saved { background:#dcfce7 !important; }
    .pp-sticky { position:sticky; left:0; background:#fff; z-index:2; min-width:140px; }
    .pp-table thead .pp-sticky { background:#334155; z-index:3; }
</style>

<div class="container-fluid format_page">
    <div class="row mb-3">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center header flex-wrap gap-2">
                <div class="d-flex align-items-center">
                    <div class="header-icon me-3"><i class="fa-solid fa-industry"></i></div>
                    <div>
                        <h2 class="mb-0 text-marino fw-bold">Programa de producción — Explosivos</h2>
                        <p class="text-muted mb-0">Misma tabla de embarques: se copian clientes y productos. Producción llena sus cantidades.</p>
                    </div>
                </div>
                <div class="d-flex gap-2 align-items-center flex-wrap">
                    @if($programas->isNotEmpty())
                        <form method="get" action="{{ route('programa-produccion.index') }}">
                            <select name="programa_id" class="form-select form-select-sm" onchange="this.form.submit()" style="min-width:240px;">
                                @foreach($programas as $p)
                                    <option value="{{ $p->id }}" {{ ($programa && $programa->id === $p->id) ? 'selected' : '' }}>
                                        {{ $p->nombre }} ({{ str_pad((string) $p->mes, 2, '0', STR_PAD_LEFT) }}/{{ $p->anio }})
                                    </option>
                                @endforeach
                            </select>
                        </form>
                    @endif
                    <a href="{{ url('/programacion-embarques') }}" class="btn btn-outline-secondary btn-sm">Ir a Ventas / Compras</a>
                    <button type="button" class="btn btn-baseColor btn-sm" data-bs-toggle="modal" data-bs-target="#modalNuevoProg">
                        <i class="fa-solid fa-plus me-1"></i> Nuevo programa
                    </button>
                </div>
            </div>
        </div>
    </div>

    @if(session('success'))<div class="alert alert-success py-2">{{ session('success') }}</div>@endif
    @if(session('warning'))<div class="alert alert-warning py-2">{{ session('warning') }}</div>@endif
    @if($errors->any())
        <div class="alert alert-danger py-2"><ul class="mb-0 ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    @if(!$programa)
        <div class="pp-box text-muted">Aún no hay programa de producción. Crea uno y elige la tabla de embarques: se copian sus clientes y productos.</div>
    @else
        @if(!empty($familias))
            <div class="row g-2 mb-3">
                @foreach($familias as $nombre => $total)
                    <div class="col-6 col-md-3 col-xl-2">
                        <div class="pp-box py-2">
                            <div class="text-muted" style="font-size:.72rem;text-transform:uppercase;">{{ $nombre }}</div>
                            <div class="fw-bold" data-familia="{{ $nombre }}">{{ number_format($total, 0) }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="pp-box mb-3">
            <form method="post" action="{{ route('programa-produccion.copiar', $programa->id) }}" class="row g-2 align-items-end mb-3 pb-3 border-bottom">
                @csrf
                <div class="col-md-8">
                    <label class="form-label small mb-0">Copiar clientes y productos desde Embarques Ventas/Compras</label>
                    <select name="embarque_id" class="form-select form-select-sm" required>
                        <option value="">Elige la tabla de embarques</option>
                        @foreach(($embarques ?? []) as $emb)
                            <option value="{{ $emb->id }}" {{ (int) $programa->embarque_origen_id === (int) $emb->id ? 'selected' : '' }}>
                                {{ $emb->nombre }} ({{ str_pad((string) $emb->mes, 2, '0', STR_PAD_LEFT) }}/{{ $emb->anio }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <button class="btn btn-sm btn-outline-dark w-100" type="submit">Copiar clientes y productos</button>
                </div>
            </form>
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                <strong>Columnas de producto</strong>
            </div>
            <form method="post" action="{{ route('programa-produccion.columnas.agregar', $programa->id) }}" class="row g-2 align-items-end">
                @csrf
                <div class="col-md-4">
                    <label class="form-label small mb-0">Producto</label>
                    <select name="producto_id" id="ppProducto" class="form-select form-select-sm" required>
                        <option value="">Selecciona</option>
                        @foreach($productos as $prod)
                            <option value="{{ $prod->id }}">{{ $prod->nombre }}{{ $prod->sap_item_code ? ' · '.$prod->sap_item_code : '' }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small mb-0">Tipo / medida</label>
                    <select name="producto_tipo_id" id="ppTipo" class="form-select form-select-sm">
                        <option value="">Sin tipo</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button class="btn btn-sm btn-dark w-100" type="submit">Agregar columna</button>
                </div>
            </form>
        </div>

        <div class="pp-box mb-3">
            <strong class="d-block mb-2">Nueva línea</strong>
            <form method="post" action="{{ route('programa-produccion.filas.agregar', $programa->id) }}" class="row g-2 align-items-end">
                @csrf
                <div class="col-md-2">
                    <label class="form-label small mb-0">Empresa</label>
                    <input name="empresa" class="form-control form-control-sm" maxlength="40">
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-0">Cliente</label>
                    <input name="cliente_nombre" class="form-control form-control-sm" required maxlength="180">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-0">Fecha</label>
                    <input type="date" name="fecha_embarque" class="form-control form-control-sm">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-0">Referencia</label>
                    <input name="referencia" class="form-control form-control-sm" maxlength="160">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-0">Paga flete</label>
                    <input name="paga_flete_custodia" class="form-control form-control-sm" maxlength="100">
                </div>
                <div class="col-md-1">
                    <button class="btn btn-sm btn-dark w-100" type="submit">Agregar</button>
                </div>
                <div class="col-12">
                    <input name="comentarios" class="form-control form-control-sm" maxlength="2000" placeholder="Comentarios">
                </div>
            </form>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex justify-content-between">
                <span class="fw-semibold">{{ $programa->nombre }}</span>
                <span class="text-muted small">{{ $filas->count() }} cliente(s) · {{ $columnas->count() }} producto(s) · producción llena las cantidades</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-0 pp-table">
                        <thead>
                            <tr class="pp-grp">
                                <th class="pp-sticky" colspan="7">Datos copiados de embarques</th>
                                @foreach($grupos as $g)
                                    <th colspan="{{ $g['span'] }}">{{ $g['nombre'] }}</th>
                                @endforeach
                            </tr>
                            <tr class="pp-sub">
                                <th class="pp-sticky">Cliente</th>
                                <th>Empresa</th>
                                <th>Fecha</th>
                                <th>Referencia</th>
                                <th>Paga flete</th>
                                <th>Comentarios</th>
                                <th></th>
                                @foreach($columnas as $col)
                                    <th>
                                        <div>{{ $col->tipo->nombre ?? '—' }}</div>
                                        @if($col->tipo && $col->tipo->sap_item_code)
                                            <div class="fw-normal" style="font-size:.68rem;opacity:.8;">{{ $col->tipo->sap_item_code }}</div>
                                        @elseif(!$col->tipo && $col->producto && $col->producto->sap_item_code)
                                            <div class="fw-normal" style="font-size:.68rem;opacity:.8;">{{ $col->producto->sap_item_code }}</div>
                                        @endif
                                        <form method="post" action="{{ route('programa-produccion.columnas.eliminar', [$programa->id, $col->id]) }}" class="mt-1" onsubmit="return confirm('¿Quitar esta columna?');">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-link text-warning p-0" type="submit" title="Quitar columna">quitar</button>
                                        </form>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($filas as $fila)
                                <tr data-fila="{{ $fila->id }}">
                                    <td class="pp-sticky"><input class="form-control form-control-sm pp-in pp-meta" data-campo="cliente_nombre" value="{{ $fila->cliente_nombre }}"></td>
                                    <td><input class="form-control form-control-sm pp-in pp-meta" data-campo="empresa" value="{{ $fila->empresa }}"></td>
                                    <td><input type="date" class="form-control form-control-sm pp-in pp-meta" data-campo="fecha_embarque" value="{{ optional($fila->fecha_embarque)->format('Y-m-d') }}"></td>
                                    <td><input class="form-control form-control-sm pp-in pp-meta" data-campo="referencia" value="{{ $fila->referencia }}"></td>
                                    <td><input class="form-control form-control-sm pp-in pp-meta" data-campo="paga_flete_custodia" value="{{ $fila->paga_flete_custodia }}"></td>
                                    <td><input class="form-control form-control-sm pp-in pp-meta" data-campo="comentarios" value="{{ $fila->comentarios }}"></td>
                                    <td>
                                        <form method="post" action="{{ route('programa-produccion.filas.eliminar', [$programa->id, $fila->id]) }}" onsubmit="return confirm('¿Eliminar esta línea?');">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" type="submit"><i class="fa-solid fa-trash"></i></button>
                                        </form>
                                    </td>
                                    @foreach($columnas as $col)
                                        @php $val = $cantidadesMap[$fila->id][$col->id] ?? null; @endphp
                                        <td>
                                            <input type="number" step="0.01" class="form-control form-control-sm pp-in pp-num pp-cant"
                                                   data-fila="{{ $fila->id }}" data-col="{{ $col->id }}"
                                                   value="{{ $val !== null ? rtrim(rtrim(number_format((float)$val, 2, '.', ''), '0'), '.') : '' }}">
                                        </td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr><td colspan="{{ 7 + $columnas->count() }}" class="text-center text-muted py-4">Copia una tabla de embarques para traer clientes y productos.</td></tr>
                            @endforelse
                        </tbody>
                        @if($columnas->isNotEmpty() && $filas->isNotEmpty())
                            <tfoot>
                                <tr class="table-light fw-bold">
                                    <td colspan="7" class="text-end">TOTALES</td>
                                    @foreach($columnas as $col)
                                        <td class="text-end" data-total-col="{{ $col->id }}">{{ number_format($totalesPorColumna[$col->id] ?? 0, 0) }}</td>
                                    @endforeach
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>
    @endif
</div>

<div class="modal fade" id="modalNuevoProg" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" action="{{ route('programa-produccion.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Nuevo programa de producción</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label">Nombre</label>
                    <input name="nombre" class="form-control" required maxlength="160" value="Programa explosivos {{ now()->format('m/Y') }}">
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label">Mes</label>
                        <input type="number" name="mes" min="1" max="12" class="form-control" value="{{ now()->format('n') }}">
                    </div>
                    <div class="col-6">
                        <label class="form-label">Año</label>
                        <input type="number" name="anio" min="2020" max="2100" class="form-control" value="{{ now()->format('Y') }}">
                    </div>
                </div>
                <div class="mt-3">
                    <label class="form-label">Copiar de Embarques Ventas/Compras</label>
                    <select name="embarque_id" class="form-select" required>
                        <option value="">Elige la tabla</option>
                        @foreach(($embarques ?? []) as $emb)
                            <option value="{{ $emb->id }}">{{ $emb->nombre }} ({{ str_pad((string) $emb->mes, 2, '0', STR_PAD_LEFT) }}/{{ $emb->anio }})</option>
                        @endforeach
                    </select>
                    <div class="form-text">Se copian clientes y productos. Las cantidades no se copian: producción las captura.</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button class="btn btn-baseColor btn-sm" type="submit">Crear</button>
            </div>
        </form>
    </div>
</div>

@if($programa)
<script>
(function () {
    const csrf = '{{ csrf_token() }}';
    const base = '{{ url('/programa-produccion/'.$programa->id) }}';
    const urlTipos = '{{ route('programacion-embarques.ajax.tipos') }}';

    const selProd = document.getElementById('ppProducto');
    const selTipo = document.getElementById('ppTipo');
    if (selProd) {
        selProd.addEventListener('change', async () => {
            selTipo.innerHTML = '<option value="">Sin tipo</option>';
            if (!selProd.value) return;
            const res = await fetch(urlTipos + '?producto_id=' + encodeURIComponent(selProd.value), { headers: { 'Accept': 'application/json' } });
            const tipos = await res.json();
            (tipos || []).forEach(t => {
                const o = document.createElement('option');
                o.value = t.id;
                o.textContent = t.nombre + (t.sap_item_code ? ' · ' + t.sap_item_code : '');
                selTipo.appendChild(o);
            });
        });
    }

    async function postJson(url, body) {
        const res = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: JSON.stringify(body),
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || data.ok === false) throw new Error(data.message || 'No se pudo guardar');
        return data;
    }

    document.querySelectorAll('.pp-cant').forEach(input => {
        input.addEventListener('change', async () => {
            input.classList.add('pp-saving');
            try {
                const data = await postJson(base + '/cantidades', {
                    fila_id: input.dataset.fila,
                    columna_id: input.dataset.col,
                    cantidad: input.value === '' ? null : input.value,
                });
                const celda = document.querySelector(`[data-total-col="${data.columna_id}"]`);
                if (celda) celda.textContent = Math.round(data.total_columna).toLocaleString('es-MX');
                const fam = document.querySelector(`[data-familia="${data.familia}"]`);
                if (fam) fam.textContent = Math.round(data.total_familia).toLocaleString('es-MX');
                input.classList.remove('pp-saving');
                input.classList.add('pp-saved');
                setTimeout(() => input.classList.remove('pp-saved'), 700);
            } catch (e) {
                input.classList.remove('pp-saving');
                alert(e.message);
            }
        });
    });

    document.querySelectorAll('tr[data-fila]').forEach(tr => {
        tr.querySelectorAll('.pp-meta').forEach(input => {
            input.addEventListener('change', async () => {
                const body = {};
                tr.querySelectorAll('.pp-meta').forEach(el => { body[el.dataset.campo] = el.value; });
                input.classList.add('pp-saving');
                try {
                    await postJson(base + '/filas/' + tr.dataset.fila, body);
                    input.classList.remove('pp-saving');
                    input.classList.add('pp-saved');
                    setTimeout(() => input.classList.remove('pp-saved'), 700);
                } catch (e) {
                    input.classList.remove('pp-saving');
                    alert(e.message);
                }
            });
        });
    });
})();
</script>
@endif
@endsection
