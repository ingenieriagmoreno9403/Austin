<?php

namespace App\Services;

use App\Models\OrdenCompra;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ComprasKpiService
{
    /**
     * Catálogo de reportes KPI disponibles.
     *
     * @return list<array{clave:string,titulo:string,descripcion:string,icono:string}>
     */
    public function catalogo(): array
    {
        return [
            [
                'clave' => 'autorizacion',
                'titulo' => '% requisiciones autorizadas a tiempo',
                'descripcion' => 'Requisiciones autorizadas antes o en la fecha requerida.',
                'icono' => 'fa-clock',
            ],
            [
                'clave' => 'leadtime_req_oc',
                'titulo' => 'Días promedio requisición → OC',
                'descripcion' => 'Tiempo desde autorización de la requisición hasta la primera orden de compra.',
                'icono' => 'fa-route',
            ],
            [
                'clave' => 'leadtime_oc_entrega',
                'titulo' => 'Días promedio OC → entrega',
                'descripcion' => 'Tiempo desde creación de la OC hasta la primera entrada de inventario.',
                'icono' => 'fa-truck-ramp-box',
            ],
            [
                'clave' => 'ahorro_licitacion',
                'titulo' => 'Ahorro vs primera cotización',
                'descripcion' => 'Diferencia entre el peor precio cotizado y el precio adjudicado por producto.',
                'icono' => 'fa-piggy-bank',
            ],
            [
                'clave' => 'pct_con_licitacion',
                'titulo' => '% compras con licitación',
                'descripcion' => 'Órdenes de compra generadas desde una licitación.',
                'icono' => 'fa-gavel',
            ],
            [
                'clave' => 'concentracion',
                'titulo' => 'Concentración por proveedor',
                'descripcion' => 'Participación del gasto por proveedor en el periodo.',
                'icono' => 'fa-chart-pie',
            ],
            [
                'clave' => 'pareto_categoria',
                'titulo' => 'Pareto por categoría',
                'descripcion' => 'Gasto acumulado por categoría de licitación; marca del 80%.',
                'icono' => 'fa-chart-column',
            ],
            [
                'clave' => 'pareto_proveedor',
                'titulo' => 'Pareto por proveedor',
                'descripcion' => 'Gasto acumulado por proveedor; marca del 80%.',
                'icono' => 'fa-chart-bar',
            ],
            [
                'clave' => 'contratos_vigencia',
                'titulo' => 'Contratos por vencer / vencidos',
                'descripcion' => 'Estatus de vigencia de contratos de proveedores.',
                'icono' => 'fa-file-contract',
            ],
            [
                'clave' => 'docs_proveedores',
                'titulo' => '% proveedores con docs incompletos',
                'descripcion' => 'Proveedores activos sin documentación obligatoria completa o con contrato bloqueante.',
                'icono' => 'fa-folder-open',
            ],
            [
                'clave' => 'oc_rechazadas',
                'titulo' => 'Órdenes rechazadas / reprocesos',
                'descripcion' => 'Volumen y ratio de OC rechazadas en el periodo.',
                'icono' => 'fa-ban',
            ],
        ];
    }

    public function meta(string $clave): ?array
    {
        foreach ($this->catalogo() as $item) {
            if ($item['clave'] === $clave) {
                return $item;
            }
        }

        return null;
    }

    /**
     * @return array{desde:?string,hasta:?string}
     */
    public function periodo(?string $desde, ?string $hasta): array
    {
        $hasta = $hasta ?: Carbon::today()->toDateString();
        $desde = $desde ?: Carbon::parse($hasta)->startOfYear()->toDateString();

        return ['desde' => $desde, 'hasta' => $hasta];
    }

    public function calcular(string $clave, ?string $desde, ?string $hasta): array
    {
        $periodo = $this->periodo($desde, $hasta);
        $meta = $this->meta($clave);
        if (! $meta) {
            return ['error' => 'Reporte no encontrado.'];
        }

        $data = match ($clave) {
            'autorizacion' => $this->kpiAutorizacion($periodo['desde'], $periodo['hasta']),
            'leadtime_req_oc' => $this->kpiLeadtimeReqOc($periodo['desde'], $periodo['hasta']),
            'leadtime_oc_entrega' => $this->kpiLeadtimeOcEntrega($periodo['desde'], $periodo['hasta']),
            'ahorro_licitacion' => $this->kpiAhorro($periodo['desde'], $periodo['hasta']),
            'pct_con_licitacion' => $this->kpiPctLicitacion($periodo['desde'], $periodo['hasta']),
            'concentracion' => $this->kpiConcentracion($periodo['desde'], $periodo['hasta']),
            'pareto_categoria' => $this->kpiParetoCategoria($periodo['desde'], $periodo['hasta']),
            'pareto_proveedor' => $this->kpiParetoProveedor($periodo['desde'], $periodo['hasta']),
            'contratos_vigencia' => $this->kpiContratos(),
            'docs_proveedores' => $this->kpiDocs(),
            'oc_rechazadas' => $this->kpiRechazadas($periodo['desde'], $periodo['hasta']),
            default => ['error' => 'Reporte no implementado.'],
        };

        return array_merge([
            'meta' => $meta,
            'periodo' => $periodo,
        ], $data);
    }

    private function kpiAutorizacion(string $desde, string $hasta): array
    {
        if (! Schema::hasTable('tbl_requisiciones')) {
            return $this->vacio('No hay módulo de requisiciones.');
        }

        $rows = DB::table('tbl_requisiciones')
            ->whereNotNull('autorizado_at')
            ->whereDate('autorizado_at', '>=', $desde)
            ->whereDate('autorizado_at', '<=', $hasta)
            ->get(['id', 'folio', 'fecha_requerida', 'autorizado_at', 'enviado_at', 'estado']);

        $total = $rows->count();
        $aTiempo = 0;
        $detalle = [];
        foreach ($rows as $r) {
            $ok = true;
            if ($r->fecha_requerida) {
                $ok = Carbon::parse($r->autorizado_at)->startOfDay()
                    ->lte(Carbon::parse($r->fecha_requerida)->startOfDay());
            }
            if ($ok) {
                $aTiempo++;
            }
            $dias = null;
            if ($r->enviado_at) {
                $dias = Carbon::parse($r->enviado_at)->startOfDay()
                    ->diffInDays(Carbon::parse($r->autorizado_at)->startOfDay());
            }
            $detalle[] = [
                'folio' => $r->folio,
                'fecha_requerida' => $r->fecha_requerida,
                'autorizado_at' => $r->autorizado_at,
                'dias_autorizacion' => $dias,
                'a_tiempo' => $ok,
            ];
        }

        $pct = $total > 0 ? round(($aTiempo / $total) * 100, 1) : null;

        return [
            'kpis' => [
                ['label' => 'Autorizadas en periodo', 'value' => $total],
                ['label' => 'A tiempo', 'value' => $aTiempo],
                ['label' => '% a tiempo', 'value' => $pct !== null ? $pct.'%' : '—', 'tone' => $this->tonePct($pct, 80, 60)],
            ],
            'columnas' => ['Folio', 'Fecha requerida', 'Autorizada', 'Días auth.', '¿A tiempo?'],
            'filas' => collect($detalle)->map(fn ($d) => [
                $d['folio'],
                $d['fecha_requerida'] ? Carbon::parse($d['fecha_requerida'])->format('d/m/Y') : '—',
                $d['autorizado_at'] ? Carbon::parse($d['autorizado_at'])->format('d/m/Y H:i') : '—',
                $d['dias_autorizacion'] ?? '—',
                $d['a_tiempo'] ? 'Sí' : 'No',
            ])->all(),
            'nota' => 'Se considera a tiempo si la autorización ocurre el mismo día o antes de la fecha requerida.',
        ];
    }

    private function kpiLeadtimeReqOc(string $desde, string $hasta): array
    {
        $licTable = $this->tablaLicitacion();
        if (! $licTable || ! Schema::hasTable('tbl_requisiciones') || ! Schema::hasColumn($licTable, 'requisicion_id')) {
            return $this->vacio('Faltan tablas de requisición/licitación.');
        }

        $rows = DB::table('tbl_requisiciones as r')
            ->join($licTable.' as l', 'l.requisicion_id', '=', 'r.id')
            ->join('tblordencompra_enc as o', 'o.referencia_licitacion_id', '=', 'l.id')
            ->whereNotNull('r.autorizado_at')
            ->whereDate('o.fecha_creacion', '>=', $desde)
            ->whereDate('o.fecha_creacion', '<=', $hasta)
            ->select([
                'r.folio as req_folio',
                'r.autorizado_at',
                'o.folio as oc_folio',
                'o.fecha_creacion',
                'o.id as oc_id',
            ])
            ->orderBy('o.fecha_creacion')
            ->get();

        // Primera OC por requisición
        $porReq = [];
        foreach ($rows as $row) {
            $key = $row->req_folio;
            if (! isset($porReq[$key])) {
                $dias = Carbon::parse($row->autorizado_at)->startOfDay()
                    ->diffInDays(Carbon::parse($row->fecha_creacion)->startOfDay());
                $porReq[$key] = [
                    'req' => $row->req_folio,
                    'auth' => $row->autorizado_at,
                    'oc' => $row->oc_folio,
                    'oc_fecha' => $row->fecha_creacion,
                    'dias' => $dias,
                ];
            }
        }

        $lista = array_values($porReq);
        $avg = count($lista) ? round(collect($lista)->avg('dias'), 1) : null;

        return [
            'kpis' => [
                ['label' => 'Casos', 'value' => count($lista)],
                ['label' => 'Días promedio', 'value' => $avg !== null ? $avg : '—', 'tone' => $this->toneDias($avg, 7, 15)],
            ],
            'columnas' => ['Requisición', 'Autorizada', 'OC', 'Fecha OC', 'Días'],
            'filas' => collect($lista)->map(fn ($d) => [
                $d['req'],
                Carbon::parse($d['auth'])->format('d/m/Y'),
                $d['oc'],
                Carbon::parse($d['oc_fecha'])->format('d/m/Y'),
                $d['dias'],
            ])->all(),
            'nota' => 'Solo requisiciones con licitación y al menos una OC. Se toma la primera OC generada.',
        ];
    }

    private function kpiLeadtimeOcEntrega(string $desde, string $hasta): array
    {
        $entradaTable = Schema::hasTable('tblentrada_inventario')
            ? 'tblentrada_inventario'
            : (Schema::hasTable('tblentradas_inventario') ? 'tblentradas_inventario' : null);

        if (! $entradaTable) {
            // fallback: updated_at when cantidad_recibida > 0 - weak; try find table
            $entradaTable = $this->tablaEntradas();
        }

        if (! $entradaTable) {
            return $this->vacio('No se encontró tabla de entradas de inventario.');
        }

        $fechaCol = Schema::hasColumn($entradaTable, 'fecha_recepcion')
            ? 'fecha_recepcion'
            : (Schema::hasColumn($entradaTable, 'created_at') ? 'created_at' : null);

        if (! $fechaCol) {
            return $this->vacio('La tabla de entradas no tiene fecha usable.');
        }

        $rows = DB::table('tblordencompra_enc as o')
            ->join($entradaTable.' as e', 'e.orden_compra_id', '=', 'o.id')
            ->whereDate('o.fecha_creacion', '>=', $desde)
            ->whereDate('o.fecha_creacion', '<=', $hasta)
            ->whereNotNull('e.'.$fechaCol)
            ->select([
                'o.id',
                'o.folio',
                'o.fecha_creacion',
            ])
            ->selectRaw('MIN(e.'.$fechaCol.') as primera_entrada')
            ->groupBy('o.id', 'o.folio', 'o.fecha_creacion')
            ->orderBy('o.fecha_creacion')
            ->get();

        $lista = [];
        foreach ($rows as $r) {
            if (! $r->primera_entrada) {
                continue;
            }
            $dias = Carbon::parse($r->fecha_creacion)->startOfDay()
                ->diffInDays(Carbon::parse($r->primera_entrada)->startOfDay());
            $lista[] = [
                'folio' => $r->folio,
                'oc_fecha' => $r->fecha_creacion,
                'entrada' => $r->primera_entrada,
                'dias' => $dias,
            ];
        }

        $avg = count($lista) ? round(collect($lista)->avg('dias'), 1) : null;

        return [
            'kpis' => [
                ['label' => 'OC con entrada', 'value' => count($lista)],
                ['label' => 'Días promedio', 'value' => $avg !== null ? $avg : '—', 'tone' => $this->toneDias($avg, 10, 20)],
            ],
            'columnas' => ['OC', 'Creada', 'Primera entrada', 'Días'],
            'filas' => collect($lista)->map(fn ($d) => [
                $d['folio'],
                Carbon::parse($d['oc_fecha'])->format('d/m/Y'),
                Carbon::parse($d['entrada'])->format('d/m/Y'),
                $d['dias'],
            ])->all(),
            'nota' => 'Se usa la fecha de la primera entrada de inventario ligada a la OC.',
        ];
    }

    private function kpiAhorro(string $desde, string $hasta): array
    {
        $licTable = $this->tablaLicitacion();
        if (! $licTable || ! Schema::hasTable('tbllicitacionproducto_proveedor') || ! Schema::hasTable('tbllicitacion_adjudicaciones')) {
            return $this->vacio('Faltan tablas de cotización/adjudicación.');
        }

        $adjQ = DB::table('tbllicitacion_adjudicaciones as a')
            ->join($licTable.' as l', 'l.id', '=', 'a.licitacion_id')
            ->select(['a.licitacion_id', 'a.producto_id', 'a.proveedor_id', 'a.precio_unitario', 'a.cantidad_adjudicada', 'l.folio']);

        if (Schema::hasColumn('tbllicitacion_adjudicaciones', 'fecha_adjudicacion')) {
            $adjQ->whereDate('a.fecha_adjudicacion', '>=', $desde)
                ->whereDate('a.fecha_adjudicacion', '<=', $hasta);
        } elseif (Schema::hasColumn($licTable, 'fecha_creacion')) {
            $adjQ->whereDate('l.fecha_creacion', '>=', $desde)
                ->whereDate('l.fecha_creacion', '<=', $hasta);
        }

        $adj = $adjQ->limit(800)->get();

        $detalle = [];
        $ahorroTotal = 0.0;
        $casos = 0;

        foreach ($adj as $a) {
            $precios = DB::table('tbllicitacionproducto_proveedor')
                ->where('licitacion_id', $a->licitacion_id)
                ->where('producto_id', $a->producto_id)
                ->whereNotNull('costo')
                ->where('costo', '>', 0)
                ->pluck('costo');

            if ($precios->count() < 2) {
                continue;
            }

            $peor = (float) $precios->max();
            $adjudicado = (float) $a->precio_unitario;
            $cant = (float) ($a->cantidad_adjudicada ?: 0);
            if ($cant <= 0 || $adjudicado <= 0) {
                continue;
            }

            $ahorro = ($peor - $adjudicado) * $cant;
            $ahorroTotal += $ahorro;
            $casos++;
            $detalle[] = [
                $a->folio ?? ('LIC-'.$a->licitacion_id),
                $a->producto_id,
                number_format($peor, 2),
                number_format($adjudicado, 2),
                number_format($cant, 2),
                number_format($ahorro, 2),
            ];
        }

        return [
            'kpis' => [
                ['label' => 'Líneas comparables', 'value' => $casos],
                ['label' => 'Ahorro estimado', 'value' => '$'.number_format($ahorroTotal, 2), 'tone' => $ahorroTotal > 0 ? 'ok' : 'neutral'],
            ],
            'columnas' => ['Licitación', 'Producto', 'Peor cotización', 'Adjudicado', 'Cantidad', 'Ahorro'],
            'filas' => $detalle,
            'nota' => 'Ahorro = (peor precio cotizado − precio adjudicado) × cantidad. Requiere al menos 2 cotizaciones.',
        ];
    }

    private function kpiPctLicitacion(string $desde, string $hasta): array
    {
        $base = DB::table('tblordencompra_enc')
            ->whereDate('fecha_creacion', '>=', $desde)
            ->whereDate('fecha_creacion', '<=', $hasta);

        $total = (clone $base)->count();
        $conLic = (clone $base)->whereNotNull('referencia_licitacion_id')->where('referencia_licitacion_id', '>', 0)->count();
        $pct = $total > 0 ? round(($conLic / $total) * 100, 1) : null;

        $filas = (clone $base)
            ->orderByDesc('fecha_creacion')
            ->limit(200)
            ->get(['id', 'folio', 'fecha_creacion', 'estado', 'referencia_licitacion_id'])
            ->map(fn ($o) => [
                $o->folio,
                Carbon::parse($o->fecha_creacion)->format('d/m/Y'),
                OrdenCompra::$estados[$o->estado] ?? $o->estado,
                $o->referencia_licitacion_id ? 'Sí' : 'No',
            ])->all();

        return [
            'kpis' => [
                ['label' => 'OC en periodo', 'value' => $total],
                ['label' => 'Con licitación', 'value' => $conLic],
                ['label' => '% con licitación', 'value' => $pct !== null ? $pct.'%' : '—', 'tone' => $this->tonePct($pct, 50, 25)],
            ],
            'columnas' => ['Folio', 'Fecha', 'Estado', '¿Desde licitación?'],
            'filas' => $filas,
            'nota' => 'Se considera con licitación si referencia_licitacion_id está lleno.',
        ];
    }

    private function kpiConcentracion(string $desde, string $hasta): array
    {
        $filas = DB::table('tblordencompra_enc as e')
            ->join('tblordencompra_det as d', 'd.orden_compra_id', '=', 'e.id')
            ->leftJoin('tblprovedores as p', 'p.id', '=', 'e.proveedor_id')
            ->whereDate('e.fecha_creacion', '>=', $desde)
            ->whereDate('e.fecha_creacion', '<=', $hasta)
            ->where(function ($w) {
                $w->whereNull('e.estado')->orWhere('e.estado', '!=', 'rechazado');
            })
            ->selectRaw('e.proveedor_id')
            ->selectRaw("COALESCE(NULLIF(TRIM(MAX(p.nombre)), ''), 'Sin proveedor') as proveedor")
            ->selectRaw('COALESCE(SUM(IFNULL(d.cantidad, 0) * IFNULL(d.costo, 0)), 0) as importe')
            ->groupBy('e.proveedor_id')
            ->orderByDesc('importe')
            ->get();

        $total = (float) $filas->sum('importe');
        $top = $filas->take(15);
        $top1 = $top->first();
        $pctTop1 = ($total > 0 && $top1) ? round(((float) $top1->importe / $total) * 100, 1) : null;

        return [
            'kpis' => [
                ['label' => 'Gasto total', 'value' => '$'.number_format($total, 2)],
                ['label' => 'Proveedores', 'value' => $filas->count()],
                ['label' => '% top 1', 'value' => $pctTop1 !== null ? $pctTop1.'%' : '—', 'tone' => $this->tonePctInvertido($pctTop1, 30, 40)],
            ],
            'columnas' => ['Proveedor', 'Importe', '% del gasto'],
            'filas' => $top->map(function ($f) use ($total) {
                $imp = round((float) $f->importe, 2);
                $pct = $total > 0 ? round(($imp / $total) * 100, 1) : 0;

                return [$f->proveedor, '$'.number_format($imp, 2), $pct.'%'];
            })->all(),
            'nota' => 'Alerta de concentración si un proveedor supera ~40% del gasto del periodo. Ver también Pareto por proveedor.',
        ];
    }

    private function kpiParetoCategoria(string $desde, string $hasta): array
    {
        $licTable = $this->tablaLicitacion() ?: 'tbllicitacion_enc';
        $tieneCat = Schema::hasTable('tbl_lic_calendario_categorias');

        $q = DB::table('tblordencompra_enc as e')
            ->join('tblordencompra_det as d', 'd.orden_compra_id', '=', 'e.id')
            ->leftJoin($licTable.' as l', 'l.id', '=', 'e.referencia_licitacion_id')
            ->whereDate('e.fecha_creacion', '>=', $desde)
            ->whereDate('e.fecha_creacion', '<=', $hasta)
            ->where(function ($w) {
                $w->whereNull('e.estado')->orWhere('e.estado', '!=', 'rechazado');
            });

        if ($tieneCat) {
            $expr = "COALESCE(CONCAT(c.codigo, ' · ', c.nombre), CASE WHEN e.referencia_licitacion_id IS NULL OR e.referencia_licitacion_id = 0 THEN 'Sin categoría / OC directa' ELSE CONCAT('Tipo #', IFNULL(l.tipo_param_id, 'N/D')) END)";
            $q->leftJoin('tbl_lic_calendario_categorias as c', function ($j) {
                $j->on('c.tipo_param_id', '=', 'l.tipo_param_id')
                    ->whereNotNull('c.padre_id')
                    ->where('c.activo', 1);
            })
                ->selectRaw($expr.' as categoria')
                ->selectRaw('COALESCE(SUM(IFNULL(d.cantidad,0)*IFNULL(d.costo,0)),0) as importe')
                ->groupByRaw($expr);
        } else {
            $expr = "COALESCE(t.nombre, CASE WHEN e.referencia_licitacion_id IS NULL OR e.referencia_licitacion_id = 0 THEN 'Sin categoría / OC directa' ELSE 'Sin tipo' END)";
            $q->leftJoin('tbl_lic_param_tipos as t', 't.id', '=', 'l.tipo_param_id')
                ->selectRaw($expr.' as categoria')
                ->selectRaw('COALESCE(SUM(IFNULL(d.cantidad,0)*IFNULL(d.costo,0)),0) as importe')
                ->groupByRaw($expr);
        }

        $rows = $q->orderByDesc('importe')->get();

        return $this->armarPareto(
            $rows,
            'categoria',
            'Pareto por categoría',
            route('compras.reportes.show', 'pareto_proveedor'),
            'Ver por proveedor'
        );
    }

    private function kpiParetoProveedor(string $desde, string $hasta): array
    {
        $rows = DB::table('tblordencompra_enc as e')
            ->join('tblordencompra_det as d', 'd.orden_compra_id', '=', 'e.id')
            ->leftJoin('tblprovedores as p', 'p.id', '=', 'e.proveedor_id')
            ->whereDate('e.fecha_creacion', '>=', $desde)
            ->whereDate('e.fecha_creacion', '<=', $hasta)
            ->where(function ($w) {
                $w->whereNull('e.estado')->orWhere('e.estado', '!=', 'rechazado');
            })
            ->selectRaw("COALESCE(NULLIF(TRIM(p.nombre), ''), 'Sin proveedor') as categoria")
            ->selectRaw('COALESCE(SUM(IFNULL(d.cantidad,0)*IFNULL(d.costo,0)),0) as importe')
            ->groupBy('categoria')
            ->orderByDesc('importe')
            ->get();

        return $this->armarPareto(
            $rows,
            'proveedor',
            'Pareto por proveedor',
            route('compras.reportes.show', 'pareto_categoria'),
            'Ver por categoría'
        );
    }

    /**
     * @param  \Illuminate\Support\Collection<int, object>  $rows  objects with categoria + importe
     */
    private function armarPareto($rows, string $dimension, string $titulo, string $toggleUrl, string $toggleLabel): array
    {
        $total = (float) $rows->sum('importe');
        $acum = 0.0;
        $marcado80 = false;
        $detalle = [];
        $maxPct = 0.0;

        foreach ($rows as $r) {
            $imp = (float) $r->importe;
            $pct = $total > 0 ? ($imp / $total) * 100 : 0;
            $acum += $pct;
            $maxPct = max($maxPct, $pct);
            $cruzo80 = (! $marcado80 && $acum >= 80);
            if ($cruzo80) {
                $marcado80 = true;
            }
            $detalle[] = [
                'nombre' => (string) $r->categoria,
                'gasto' => $imp,
                'pct' => round($pct, 1),
                'acum' => round($acum, 1),
                'marca_80' => $cruzo80,
            ];
        }

        // normalizar barras respecto al mayor
        foreach ($detalle as &$d) {
            $d['bar'] = $maxPct > 0 ? round(($d['pct'] / $maxPct) * 100, 1) : 0;
        }
        unset($d);

        $itemsHasta80 = 0;
        foreach ($detalle as $d) {
            $itemsHasta80++;
            if ($d['marca_80']) {
                break;
            }
        }

        return [
            'vista' => 'pareto',
            'dimension' => $dimension,
            'toggle_url' => $toggleUrl,
            'toggle_label' => $toggleLabel,
            'actualizado_at' => Carbon::now('America/Monterrey')->format('d/m/Y H:i'),
            'kpis' => [
                ['label' => 'Total del periodo', 'value' => '$'.number_format($total, 2)],
                ['label' => 'Ítems', 'value' => count($detalle)],
                ['label' => 'Ítems hasta 80%', 'value' => $itemsHasta80, 'tone' => 'ok'],
            ],
            'columnas' => [],
            'filas' => [],
            'pareto' => $detalle,
            'total' => $total,
            'nota' => $titulo.': gasto del periodo; la marca indica el 80 % acumulado. Fuente: órdenes de compra del ERP.',
        ];
    }

    private function kpiContratos(): array
    {
        $hoy = Carbon::today();
        $limite = $hoy->copy()->addDays(ProveedorDocumentacionService::DIAS_POR_VENCER);

        $q = DB::table('tblprovedores')->whereNotNull('contrato_fin');
        if (Schema::hasColumn('tblprovedores', 'estado')) {
            $q->where('estado', 'A');
        }

        $todos = $q->get(['id', 'nombre', 'contrato_fin', 'contrato_valor']);
        $vigentes = 0;
        $porVencer = 0;
        $vencidos = 0;
        $filas = [];

        foreach ($todos as $p) {
            $fin = Carbon::parse($p->contrato_fin)->startOfDay();
            if ($fin->lt($hoy)) {
                $estado = 'Vencido';
                $vencidos++;
            } elseif ($fin->lte($limite)) {
                $estado = 'Por vencer';
                $porVencer++;
            } else {
                $estado = 'Vigente';
                $vigentes++;
            }
            $filas[] = [
                $p->nombre,
                $fin->format('d/m/Y'),
                $estado,
                $p->contrato_valor !== null ? '$'.number_format((float) $p->contrato_valor, 2) : '—',
            ];
        }

        $total = $todos->count();
        $pctRiesgo = $total > 0 ? round((($porVencer + $vencidos) / $total) * 100, 1) : null;

        return [
            'kpis' => [
                ['label' => 'Con contrato', 'value' => $total],
                ['label' => 'Vigentes', 'value' => $vigentes],
                ['label' => 'Por vencer', 'value' => $porVencer, 'tone' => $porVencer > 0 ? 'warn' : 'ok'],
                ['label' => 'Vencidos', 'value' => $vencidos, 'tone' => $vencidos > 0 ? 'bad' : 'ok'],
                ['label' => '% en riesgo', 'value' => $pctRiesgo !== null ? $pctRiesgo.'%' : '—', 'tone' => $this->tonePctInvertido($pctRiesgo, 10, 25)],
            ],
            'columnas' => ['Proveedor', 'Vence', 'Estado', 'Tope'],
            'filas' => $filas,
            'nota' => 'Por vencer = dentro de '.ProveedorDocumentacionService::DIAS_POR_VENCER.' días. No usa filtro de periodo.',
            'sin_periodo' => true,
        ];
    }

    private function kpiDocs(): array
    {
        $docs = app(ProveedorDocumentacionService::class);
        $q = DB::table('tblprovedores');
        if (Schema::hasColumn('tblprovedores', 'estado')) {
            $q->where('estado', 'A');
        }
        $proveedores = $q->get(['id', 'nombre']);

        $incompletos = 0;
        $filas = [];
        foreach ($proveedores as $p) {
            $est = $docs->estado((int) $p->id);
            $ok = (bool) ($est['completo'] ?? false);
            if (! $ok) {
                $incompletos++;
            }
            $filas[] = [
                $p->nombre,
                $est['etiqueta'] ?? '—',
                ! empty($est['faltantes']) ? implode(', ', $est['faltantes']) : '—',
                ! empty($est['contrato_fin']) ? Carbon::parse($est['contrato_fin'])->format('d/m/Y') : '—',
            ];
        }

        $total = $proveedores->count();
        $pct = $total > 0 ? round(($incompletos / $total) * 100, 1) : null;

        return [
            'kpis' => [
                ['label' => 'Proveedores activos', 'value' => $total],
                ['label' => 'Incompletos', 'value' => $incompletos, 'tone' => $incompletos > 0 ? 'warn' : 'ok'],
                ['label' => '% incompletos', 'value' => $pct !== null ? $pct.'%' : '—', 'tone' => $this->tonePctInvertido($pct, 10, 25)],
            ],
            'columnas' => ['Proveedor', 'Estado docs', 'Faltantes', 'Contrato'],
            'filas' => $filas,
            'nota' => 'Usa la misma regla de elegibilidad (docs obligatorios + contrato). No usa filtro de periodo.',
            'sin_periodo' => true,
        ];
    }

    private function kpiRechazadas(string $desde, string $hasta): array
    {
        $base = DB::table('tblordencompra_enc')
            ->whereDate('fecha_creacion', '>=', $desde)
            ->whereDate('fecha_creacion', '<=', $hasta);

        $total = (clone $base)->count();
        $rech = (clone $base)->where('estado', OrdenCompra::ESTADO_RECHAZADO)->count();
        $pct = $total > 0 ? round(($rech / $total) * 100, 1) : null;

        $filas = (clone $base)
            ->where('estado', OrdenCompra::ESTADO_RECHAZADO)
            ->orderByDesc('fecha_creacion')
            ->limit(200)
            ->get(['folio', 'nombre', 'fecha_creacion', 'proveedor_id'])
            ->map(function ($o) {
                $prov = DB::table('tblprovedores')->where('id', $o->proveedor_id)->value('nombre');

                return [
                    $o->folio,
                    $o->nombre,
                    $prov ?: '—',
                    Carbon::parse($o->fecha_creacion)->format('d/m/Y'),
                ];
            })->all();

        return [
            'kpis' => [
                ['label' => 'OC en periodo', 'value' => $total],
                ['label' => 'Rechazadas', 'value' => $rech, 'tone' => $rech > 0 ? 'warn' : 'ok'],
                ['label' => '% rechazadas', 'value' => $pct !== null ? $pct.'%' : '—', 'tone' => $this->tonePctInvertido($pct, 5, 15)],
            ],
            'columnas' => ['Folio', 'Nombre', 'Proveedor', 'Fecha'],
            'filas' => $filas,
            'nota' => 'Ratio de reproceso aproximado = OC rechazadas / OC totales del periodo.',
        ];
    }

    private function vacio(string $msg): array
    {
        return [
            'kpis' => [],
            'columnas' => [],
            'filas' => [],
            'nota' => $msg,
        ];
    }

    private function tonePct(?float $pct, float $okMin, float $warnMin): string
    {
        if ($pct === null) {
            return 'neutral';
        }
        if ($pct >= $okMin) {
            return 'ok';
        }
        if ($pct >= $warnMin) {
            return 'warn';
        }

        return 'bad';
    }

    private function tonePctInvertido(?float $pct, float $okMax, float $warnMax): string
    {
        if ($pct === null) {
            return 'neutral';
        }
        if ($pct <= $okMax) {
            return 'ok';
        }
        if ($pct <= $warnMax) {
            return 'warn';
        }

        return 'bad';
    }

    private function toneDias(?float $dias, float $okMax, float $warnMax): string
    {
        if ($dias === null) {
            return 'neutral';
        }
        if ($dias <= $okMax) {
            return 'ok';
        }
        if ($dias <= $warnMax) {
            return 'warn';
        }

        return 'bad';
    }

    private function tablaLicitacion(): ?string
    {
        foreach (['tbllicitacion_enc', 'tbl_licitaciones', 'tbllcitacion_enc'] as $t) {
            if (Schema::hasTable($t) && Schema::hasColumn($t, 'requisicion_id')) {
                return $t;
            }
        }
        foreach (['tbllicitacion_enc', 'tbl_licitaciones'] as $t) {
            if (Schema::hasTable($t)) {
                return $t;
            }
        }

        return null;
    }

    private function tablaEntradas(): ?string
    {
        foreach (['tblentradas_inventario', 'tblentrada_inventario', 'tbl_entradas_inventario', 'entrada_inventarios'] as $t) {
            if (Schema::hasTable($t) && Schema::hasColumn($t, 'orden_compra_id')) {
                return $t;
            }
        }

        return null;
    }
}
