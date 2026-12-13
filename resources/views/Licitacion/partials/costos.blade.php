@php
    $costosPorProveedor = $costos->groupBy('proveedor');
    $totales = $costosPorProveedor->map(fn ($items) => (float) $items->sum('costo'));
    $conPrecio = $totales->filter(fn ($total) => $total > 0);
    $mejor = $conPrecio->isEmpty() ? null : (float) $conPrecio->min();
    $maximo = (float) ($totales->max() ?: 0);
    $hayComparacion = $conPrecio->count() >= 2;
    $minPorProducto = $costos
        ->filter(fn ($costo) => (float) $costo->costo > 0)
        ->groupBy('producto')
        ->map(fn ($items) => (float) $items->min('costo'));
@endphp

@if ($costos->isEmpty())
    <div class="costos-vacio">
        <i class="fa-solid fa-receipt" aria-hidden="true"></i>
        <div>No hay costos registrados para esta licitación.</div>
    </div>
@else
    <div class="costos-kpis">
        <div class="costos-kpi">
            <span class="costos-kpi__label">Proveedores</span>
            <span class="costos-kpi__value">{{ $costosPorProveedor->count() }}</span>
        </div>
        <div class="costos-kpi">
            <span class="costos-kpi__label">Con precio</span>
            <span class="costos-kpi__value">{{ $conPrecio->count() }}</span>
        </div>
        <div class="costos-kpi">
            <span class="costos-kpi__label">Menor cotización</span>
            <span class="costos-kpi__value">{{ $mejor === null ? '—' : '$'.number_format($mejor, 2) }}</span>
        </div>
    </div>

    <h6 class="costos-sec">Resumen por proveedor</h6>
    <div class="costos-resumen">
        @foreach ($costosPorProveedor as $proveedor => $items)
            @php
                $suma = (float) $items->sum('costo');
                $vacio = $suma <= 0;
                $esMejor = $mejor !== null && abs($suma - $mejor) < 0.009;
                $porcentaje = $maximo > 0 ? max(4, (int) round($suma / $maximo * 100)) : 0;
                if ($vacio) {
                    $porcentaje = 0;
                }
                $cantidad = $items->count();
            @endphp
            <article class="costos-card {{ $esMejor ? 'is-best' : '' }} {{ $vacio ? 'is-empty' : '' }}">
                <div class="costos-card__top">
                    <span class="costos-card__name">{{ $proveedor }}</span>
                    @if($esMejor && $hayComparacion)
                        <span class="costos-card__badge">Menor costo</span>
                    @elseif($esMejor)
                        <span class="costos-card__badge">Cotizó</span>
                    @elseif($vacio)
                        <span class="costos-card__badge costos-card__badge--muted">Sin captura</span>
                    @endif
                </div>
                <div class="costos-card__amount">${{ number_format($suma, 2) }}</div>
                <div class="costos-card__meta">{{ $cantidad }} {{ $cantidad === 1 ? 'producto' : 'productos' }}</div>
                <div class="costos-card__bar" aria-hidden="true"><span style="width: {{ $porcentaje }}%"></span></div>
            </article>
        @endforeach
    </div>

    <div class="costos-detalle__head">
        <div>
            <h6 class="costos-sec">Detalle de productos</h6>
            <p class="costos-detalle__note">Precio y marca capturados por cada proveedor.</p>
        </div>
        <a href="{{ route('licitaciones.exportarCostos', $id) }}" class="btn btn-sm btn-baseColor">
            <i class="fa-solid fa-file-excel me-1"></i> Exportar a Excel
        </a>
    </div>
    <div class="costos-table-wrap">
        <table class="costos-table">
            <thead>
                <tr>
                    <th>Proveedor</th>
                    <th>Producto</th>
                    <th class="text-end">Costo</th>
                    <th>Marca</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($costos as $costo)
                    @php
                        $importe = (float) $costo->costo;
                        $minimo = $minPorProducto[$costo->producto] ?? null;
                        $esMejorFila = $minimo !== null && abs($importe - $minimo) < 0.009;
                        $marca = trim((string) ($costo->marca ?? ''));
                    @endphp
                    <tr class="{{ $esMejorFila ? 'is-best' : '' }} {{ $importe <= 0 ? 'is-zero' : '' }}">
                        <td>{{ $costo->proveedor }}</td>
                        <td>{{ $costo->producto }}</td>
                        <td class="is-money">${{ number_format($importe, 2) }}</td>
                        <td>@if($marca !== ''){{ $marca }}@else<span class="costos-dash">—</span>@endif</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
