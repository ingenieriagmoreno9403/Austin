<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ComprasDashboardService
{
    public function __construct(protected ComprasParametrosService $params)
    {
    }

    /**
     * @return array{desde:string,hasta:string}
     */
    public function periodo(?string $desde, ?string $hasta): array
    {
        $hasta = $hasta ?: Carbon::today()->toDateString();
        $desde = $desde ?: Carbon::parse($hasta)->subMonthsNoOverflow(11)->startOfMonth()->toDateString();

        return ['desde' => $desde, 'hasta' => $hasta];
    }

    public function snapshot(?string $desde = null, ?string $hasta = null): array
    {
        $periodo = $this->periodo($desde, $hasta);
        $ahorroDuro = $this->ahorroDuro($periodo['desde'], $periodo['hasta']);
        $meta = $this->params->getFloat('meta_ahorro_anual', 0);
        $pctMeta = $meta > 0 ? round(($ahorroDuro['total'] / $meta) * 100, 1) : null;

        $sum = $this->gastoBajoGestion($periodo['desde'], $periodo['hasta']);
        $cobertura = $this->coberturaContractual($periodo['desde'], $periodo['hasta']);
        $licTiempo = $this->licitacionesATiempo($periodo['desde'], $periodo['hasta']);
        $ciclo = $this->cicloSourcing($periodo['desde'], $periodo['hasta']);
        $otif = $this->entregaPuntual($periodo['desde'], $periodo['hasta']);
        $contratos = $this->contratosPorVencer();
        $concentracion = $this->concentracion($periodo['desde'], $periodo['hasta']);

        $kpis = [
            $this->card(
                'gasto_bajo_gestion',
                'Gasto bajo gestión',
                'Spend Under Management',
                $sum['pct'] !== null ? number_format($sum['pct'], 1).'%' : '—',
                'Importe OC con licitación / importe OC total del periodo.',
                $this->tonePctAlto($sum['pct'], 'umbral_sum_ok', 'umbral_sum_warn'),
                'Fuente: órdenes de compra',
                route('compras.reportes.show', 'pct_con_licitacion'),
                $sum['detalle']
            ),
            $this->card(
                'cobertura_contractual',
                'Cobertura contractual',
                'Contract Coverage',
                $cobertura['pct'] !== null ? number_format($cobertura['pct'], 1).'%' : '—',
                'Importe OC con proveedor de contrato vigente / importe OC total.',
                $this->tonePctAlto($cobertura['pct'], 'umbral_cobertura_ok', 'umbral_cobertura_warn'),
                'Fuente: OC + vigencia contrato_fin',
                route('compras.reportes.show', 'contratos_vigencia'),
                $cobertura['detalle']
            ),
            $this->card(
                'licitaciones_a_tiempo',
                'Licitaciones a tiempo',
                'On-time Tendering',
                $licTiempo['pct'] !== null ? number_format($licTiempo['pct'], 1).'%' : '—',
                'Licitaciones adjudicadas/cerradas con cierre ≤ fecha límite.',
                $this->tonePctAlto($licTiempo['pct'], 'umbral_lic_tiempo_ok', 'umbral_lic_tiempo_warn'),
                'Fuente: licitaciones',
                url('/licitaciones'),
                $licTiempo['detalle']
            ),
            $this->card(
                'ahorro_duro',
                'Ahorro duro',
                'Hard Savings',
                'MXN '.number_format($ahorroDuro['total'], 2),
                '(Peor cotización − precio adjudicado) × cantidad.',
                $ahorroDuro['total'] > 0 ? 'ok' : 'neutral',
                'Fuente: adjudicaciones vs cotizaciones',
                route('compras.reportes.show', 'ahorro_licitacion'),
                'Líneas: '.$ahorroDuro['casos']
            ),
            $this->card(
                'ahorro_vs_meta',
                'Ahorro vs. meta',
                'Savings vs Target',
                $pctMeta !== null ? number_format($pctMeta, 1).'%' : '—',
                'Ahorro duro del periodo / meta anual configurada por Compras.',
                $this->tonePctAlto($pctMeta, 'umbral_ahorro_meta_ok', 'umbral_ahorro_meta_warn'),
                'Meta: MXN '.number_format($meta, 2),
                route('compras.parametros'),
                $pctMeta === null ? 'Meta no definida' : null
            ),
            $this->card(
                'ciclo_sourcing',
                'Tiempo de ciclo de sourcing',
                'Sourcing Cycle Time',
                $ciclo['avg'] !== null ? ((string) $ciclo['avg']).' días' : '—',
                'Promedio de días desde creación de licitación hasta adjudicación.',
                $this->toneDiasBajo($ciclo['avg'], 'umbral_ciclo_ok', 'umbral_ciclo_warn'),
                'Fuente: licitaciones adjudicadas',
                route('compras.reportes.show', 'leadtime_req_oc'),
                $ciclo['casos'] ? ($ciclo['casos'].' licitaciones') : null
            ),
            $this->card(
                'entrega_puntual',
                'Entrega puntual de proveedores',
                'Supplier On-time Delivery',
                $otif['pct'] !== null ? number_format($otif['pct'], 1).'%' : '—',
                '% OC cuya primera entrada es ≤ fecha límite de la OC.',
                $this->tonePctAlto($otif['pct'], 'umbral_otif_ok', 'umbral_otif_warn'),
                'Fuente: OC + entradas',
                route('compras.reportes.show', 'leadtime_oc_entrega'),
                $otif['detalle']
            ),
            $this->card(
                'contratos_por_vencer',
                'Contratos por vencer',
                'Contracts Expiring',
                (string) $contratos['por_vencer'],
                'Contratos con vencimiento dentro de la ventana de alerta.',
                $contratos['vencidos'] > 0 ? 'bad' : ($contratos['por_vencer'] > 0 ? 'warn' : 'ok'),
                'Ventana: '.$this->params->getInt('dias_contrato_alerta', 30).' días',
                route('compras.reportes.show', 'contratos_vigencia'),
                '+'.$contratos['vencidos'].' vencido'.($contratos['vencidos'] === 1 ? '' : 's')
            ),
            $this->card(
                'concentracion',
                'Concentración de proveedores',
                'Supplier Concentration',
                $concentracion['pct'] !== null ? number_format($concentracion['pct'], 1).'%' : '—',
                '% del gasto del periodo concentrado en el proveedor #1.',
                $this->tonePctInvertido($concentracion['pct'], 'umbral_concentracion_warn', 'umbral_concentracion_bad'),
                $concentracion['proveedor'] ? ('Top: '.$concentracion['proveedor']) : 'Fuente: OC',
                route('compras.reportes.show', 'concentracion'),
                null
            ),
        ];

        return [
            'periodo' => $periodo,
            'moneda' => 'MXN',
            'actualizado_at' => Carbon::now('America/Monterrey')->format('d/m/Y H:i'),
            'polling_segundos' => max(5, $this->params->getInt('polling_segundos', 20)),
            'kpis' => $kpis,
            'grafica' => $this->gastoMensual($periodo['desde'], $periodo['hasta']),
            'alertas' => $this->alertas(),
        ];
    }

    private function card(
        string $id,
        string $titulo,
        string $tituloEn,
        string $valor,
        string $definicion,
        string $tone,
        string $fuente,
        string $detalleUrl,
        ?string $subtitulo
    ): array {
        return [
            'id' => $id,
            'titulo' => $titulo,
            'titulo_en' => $tituloEn,
            'valor' => $valor,
            'subtitulo' => $subtitulo,
            'definicion' => $definicion,
            'tone' => $tone,
            'badge' => match ($tone) {
                'ok' => null,
                'warn' => 'Atención',
                'bad' => 'Crítico',
                default => null,
            },
            'fuente' => $fuente,
            'detalle_url' => $detalleUrl,
        ];
    }

    private function gastoBajoGestion(string $desde, string $hasta): array
    {
        $totales = $this->importesOc($desde, $hasta);
        $total = $totales['total'];
        $conLic = $totales['con_licitacion'];
        $pct = $total > 0 ? round(($conLic / $total) * 100, 1) : null;

        return [
            'pct' => $pct,
            'detalle' => 'MXN '.number_format($conLic, 0).' / '.number_format($total, 0),
        ];
    }

    private function coberturaContractual(string $desde, string $hasta): array
    {
        $totales = $this->importesOc($desde, $hasta);
        $total = $totales['total'];
        $bajoContrato = $totales['bajo_contrato'];
        $pct = $total > 0 ? round(($bajoContrato / $total) * 100, 1) : null;

        return [
            'pct' => $pct,
            'detalle' => 'MXN '.number_format($bajoContrato, 0).' / '.number_format($total, 0),
        ];
    }

    /**
     * @return array{total:float,con_licitacion:float,bajo_contrato:float}
     */
    private function importesOc(string $desde, string $hasta): array
    {
        if (! Schema::hasTable('tblordencompra_enc') || ! Schema::hasTable('tblordencompra_det')) {
            return ['total' => 0.0, 'con_licitacion' => 0.0, 'bajo_contrato' => 0.0];
        }

        $hoy = Carbon::today()->toDateString();
        $q = DB::table('tblordencompra_enc as e')
            ->join('tblordencompra_det as d', 'd.orden_compra_id', '=', 'e.id')
            ->leftJoin('tblprovedores as p', 'p.id', '=', 'e.proveedor_id')
            ->whereDate('e.fecha_creacion', '>=', $desde)
            ->whereDate('e.fecha_creacion', '<=', $hasta)
            ->where(function ($w) {
                $w->whereNull('e.estado')->orWhere('e.estado', '!=', 'rechazado');
            });

        $total = (float) (clone $q)->selectRaw('COALESCE(SUM(IFNULL(d.cantidad,0)*IFNULL(d.costo,0)),0) as t')->value('t');
        $conLic = (float) (clone $q)
            ->whereNotNull('e.referencia_licitacion_id')
            ->where('e.referencia_licitacion_id', '>', 0)
            ->selectRaw('COALESCE(SUM(IFNULL(d.cantidad,0)*IFNULL(d.costo,0)),0) as t')
            ->value('t');

        // Bajo contrato: proveedor con monto máximo definido y vigencia activa
        $bajoContrato = (float) (clone $q)
            ->whereNotNull('p.contrato_fin')
            ->whereDate('p.contrato_fin', '>=', $hoy)
            ->whereNotNull('p.contrato_valor')
            ->where('p.contrato_valor', '>', 0)
            ->selectRaw('COALESCE(SUM(IFNULL(d.cantidad,0)*IFNULL(d.costo,0)),0) as t')
            ->value('t');

        return [
            'total' => $total,
            'con_licitacion' => $conLic,
            'bajo_contrato' => $bajoContrato,
        ];
    }

    private function licitacionesATiempo(string $desde, string $hasta): array
    {
        if (! Schema::hasTable('tbllicitacion_enc')) {
            return ['pct' => null, 'detalle' => null];
        }

        $rows = DB::table('tbllicitacion_enc')
            ->whereIn('estado', ['adjudicada', 'cerrada', 'Adjudicada', 'Cerrada'])
            ->whereDate('fecha_creacion', '>=', $desde)
            ->whereDate('fecha_creacion', '<=', $hasta)
            ->get(['id', 'folio', 'fecha_limite', 'estado']);

        $total = $rows->count();
        if ($total === 0) {
            // también contar por adjudicaciones en periodo
            if (Schema::hasTable('tbllicitacion_adjudicaciones')) {
                $ids = DB::table('tbllicitacion_adjudicaciones')
                    ->whereDate('fecha_adjudicacion', '>=', $desde)
                    ->whereDate('fecha_adjudicacion', '<=', $hasta)
                    ->distinct()
                    ->pluck('licitacion_id');
                $rows = DB::table('tbllicitacion_enc')->whereIn('id', $ids)->get(['id', 'folio', 'fecha_limite', 'estado']);
                $total = $rows->count();
            }
        }

        $ok = 0;
        foreach ($rows as $r) {
            $cierre = $this->fechaCierreLicitacion((int) $r->id);
            if (! $cierre || ! $r->fecha_limite) {
                continue;
            }
            if (Carbon::parse($cierre)->startOfDay()->lte(Carbon::parse($r->fecha_limite)->startOfDay())) {
                $ok++;
            }
        }

        $pct = $total > 0 ? round(($ok / $total) * 100, 1) : null;

        return [
            'pct' => $pct,
            'detalle' => $total > 0 ? ($ok.' de '.$total) : null,
        ];
    }

    private function fechaCierreLicitacion(int $licitacionId): ?string
    {
        if (Schema::hasTable('tbllicitacion_adjudicaciones')) {
            $f = DB::table('tbllicitacion_adjudicaciones')
                ->where('licitacion_id', $licitacionId)
                ->max('fecha_adjudicacion');
            if ($f) {
                return $f;
            }
        }

        return null;
    }

    /**
     * @return array{total:float,casos:int}
     */
    private function ahorroDuro(string $desde, string $hasta): array
    {
        if (! Schema::hasTable('tbllicitacionproducto_proveedor') || ! Schema::hasTable('tbllicitacion_adjudicaciones')) {
            return ['total' => 0.0, 'casos' => 0];
        }

        $adjQ = DB::table('tbllicitacion_adjudicaciones as a')
            ->join('tbllicitacion_enc as l', 'l.id', '=', 'a.licitacion_id')
            ->select(['a.licitacion_id', 'a.producto_id', 'a.precio_unitario', 'a.cantidad_adjudicada']);

        if (Schema::hasColumn('tbllicitacion_adjudicaciones', 'fecha_adjudicacion')) {
            $adjQ->whereDate('a.fecha_adjudicacion', '>=', $desde)
                ->whereDate('a.fecha_adjudicacion', '<=', $hasta);
        } else {
            $adjQ->whereDate('l.fecha_creacion', '>=', $desde)
                ->whereDate('l.fecha_creacion', '<=', $hasta);
        }

        $adj = $adjQ->limit(1000)->get();
        $total = 0.0;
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

            $total += ($peor - $adjudicado) * $cant;
            $casos++;
        }

        return ['total' => round($total, 2), 'casos' => $casos];
    }

    private function cicloSourcing(string $desde, string $hasta): array
    {
        if (! Schema::hasTable('tbllicitacion_enc') || ! Schema::hasTable('tbllicitacion_adjudicaciones')) {
            return ['avg' => null, 'casos' => 0];
        }

        $rows = DB::table('tbllicitacion_enc as l')
            ->join('tbllicitacion_adjudicaciones as a', 'a.licitacion_id', '=', 'l.id')
            ->whereDate('a.fecha_adjudicacion', '>=', $desde)
            ->whereDate('a.fecha_adjudicacion', '<=', $hasta)
            ->whereNotNull('l.fecha_creacion')
            ->whereNotNull('a.fecha_adjudicacion')
            ->selectRaw('l.id, MIN(l.fecha_creacion) as inicio, MIN(a.fecha_adjudicacion) as cierre')
            ->groupBy('l.id')
            ->get();

        $dias = [];
        foreach ($rows as $r) {
            $dias[] = Carbon::parse($r->inicio)->startOfDay()
                ->diffInDays(Carbon::parse($r->cierre)->startOfDay());
        }

        $avg = count($dias) ? round(array_sum($dias) / count($dias), 0) : null;

        return ['avg' => $avg, 'casos' => count($dias)];
    }

    private function entregaPuntual(string $desde, string $hasta): array
    {
        if (! Schema::hasTable('tblordencompra_enc') || ! Schema::hasTable('tblentradas_inventario')) {
            return ['pct' => null, 'detalle' => null];
        }

        $rows = DB::table('tblordencompra_enc as o')
            ->join('tblentradas_inventario as e', 'e.orden_compra_id', '=', 'o.id')
            ->whereDate('o.fecha_creacion', '>=', $desde)
            ->whereDate('o.fecha_creacion', '<=', $hasta)
            ->whereNotNull('e.fecha_recepcion')
            ->select([
                'o.id',
                'o.fecha_limite',
            ])
            ->selectRaw('MIN(e.fecha_recepcion) as primera_entrada')
            ->groupBy('o.id', 'o.fecha_limite')
            ->get();

        $total = $rows->count();
        $ok = 0;
        foreach ($rows as $r) {
            if (! $r->fecha_limite || ! $r->primera_entrada) {
                continue;
            }
            if (Carbon::parse($r->primera_entrada)->startOfDay()->lte(Carbon::parse($r->fecha_limite)->startOfDay())) {
                $ok++;
            }
        }

        $pct = $total > 0 ? round(($ok / $total) * 100, 1) : null;

        return [
            'pct' => $pct,
            'detalle' => $total > 0 ? ($ok.' de '.$total) : null,
        ];
    }

    private function contratosPorVencer(): array
    {
        $hoy = Carbon::today();
        $dias = max(1, $this->params->getInt('dias_contrato_alerta', 30));
        $limite = $hoy->copy()->addDays($dias);

        $q = DB::table('tblprovedores')->whereNotNull('contrato_fin');
        if (Schema::hasColumn('tblprovedores', 'estado')) {
            $q->where('estado', 'A');
        }

        $porVencer = 0;
        $vencidos = 0;
        foreach ($q->get(['contrato_fin']) as $p) {
            $fin = Carbon::parse($p->contrato_fin)->startOfDay();
            if ($fin->lt($hoy)) {
                $vencidos++;
            } elseif ($fin->lte($limite)) {
                $porVencer++;
            }
        }

        return ['por_vencer' => $porVencer, 'vencidos' => $vencidos];
    }

    private function concentracion(string $desde, string $hasta): array
    {
        if (! Schema::hasTable('tblordencompra_enc') || ! Schema::hasTable('tblordencompra_det')) {
            return ['pct' => null, 'proveedor' => null];
        }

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
            ->selectRaw('COALESCE(SUM(IFNULL(d.cantidad,0)*IFNULL(d.costo,0)),0) as importe')
            ->groupBy('e.proveedor_id')
            ->orderByDesc('importe')
            ->get();

        $total = (float) $filas->sum('importe');
        $top = $filas->first();
        $pct = ($total > 0 && $top) ? round(((float) $top->importe / $total) * 100, 1) : null;

        return [
            'pct' => $pct,
            'proveedor' => $top->proveedor ?? null,
        ];
    }

    private function gastoMensual(string $desde, string $hasta): array
    {
        $labels = [];
        $totalSerie = [];
        $contratoSerie = [];

        $cursor = Carbon::parse($desde)->startOfMonth();
        $fin = Carbon::parse($hasta)->endOfMonth();
        $hoy = Carbon::today()->toDateString();

        while ($cursor->lte($fin)) {
            $mInicio = $cursor->copy()->startOfMonth()->toDateString();
            $mFin = $cursor->copy()->endOfMonth()->toDateString();
            $labels[] = $cursor->copy()->locale('es')->isoFormat('MMM YY');

            if (! Schema::hasTable('tblordencompra_enc') || ! Schema::hasTable('tblordencompra_det')) {
                $totalSerie[] = 0;
                $contratoSerie[] = 0;
                $cursor->addMonth();
                continue;
            }

            $base = DB::table('tblordencompra_enc as e')
                ->join('tblordencompra_det as d', 'd.orden_compra_id', '=', 'e.id')
                ->leftJoin('tblprovedores as p', 'p.id', '=', 'e.proveedor_id')
                ->whereDate('e.fecha_creacion', '>=', $mInicio)
                ->whereDate('e.fecha_creacion', '<=', $mFin)
                ->where(function ($w) {
                    $w->whereNull('e.estado')->orWhere('e.estado', '!=', 'rechazado');
                });

            $total = (float) (clone $base)
                ->selectRaw('COALESCE(SUM(IFNULL(d.cantidad,0)*IFNULL(d.costo,0)),0) as t')
                ->value('t');

            $bajo = (float) (clone $base)
                ->whereNotNull('p.contrato_fin')
                ->whereDate('p.contrato_fin', '>=', $hoy)
                ->whereNotNull('p.contrato_valor')
                ->where('p.contrato_valor', '>', 0)
                ->selectRaw('COALESCE(SUM(IFNULL(d.cantidad,0)*IFNULL(d.costo,0)),0) as t')
                ->value('t');

            $totalSerie[] = round($total, 2);
            $contratoSerie[] = round($bajo, 2);
            $cursor->addMonth();
        }

        return [
            'labels' => $labels,
            'gasto_total' => $totalSerie,
            'bajo_contrato' => $contratoSerie,
        ];
    }

    private function alertas(): array
    {
        $alertas = [];
        $hoy = Carbon::today();
        $dias = max(1, $this->params->getInt('dias_contrato_alerta', 30));
        $limite = $hoy->copy()->addDays($dias);

        $q = DB::table('tblprovedores')->whereNotNull('contrato_fin');
        if (Schema::hasColumn('tblprovedores', 'estado')) {
            $q->where('estado', 'A');
        }

        foreach ($q->orderBy('contrato_fin')->limit(50)->get(['id', 'nombre', 'contrato_fin']) as $p) {
            $fin = Carbon::parse($p->contrato_fin)->startOfDay();
            if ($fin->lt($hoy)) {
                $diff = $fin->diffInDays($hoy);
                $alertas[] = [
                    'nivel' => 'critico',
                    'titulo' => 'Contrato vencido: '.$p->nombre,
                    'detalle' => 'Venció hace '.$diff.' día'.($diff === 1 ? '' : 's').' ('.$fin->format('d/m/Y').').',
                    'url' => url('/editar_proveedor/'.$p->id),
                ];
            } elseif ($fin->lte($limite)) {
                $diff = $hoy->diffInDays($fin);
                $alertas[] = [
                    'nivel' => 'atencion',
                    'titulo' => 'Contrato por vencer: '.$p->nombre,
                    'detalle' => 'Vence en '.$diff.' día'.($diff === 1 ? '' : 's').' ('.$fin->format('d/m/Y').').',
                    'url' => url('/editar_proveedor/'.$p->id),
                ];
            }
        }

        if (Schema::hasTable('tbllicitacion_enc')) {
            $lics = DB::table('tbllicitacion_enc')
                ->whereNotNull('fecha_limite')
                ->whereDate('fecha_limite', '<', $hoy->toDateString())
                ->where(function ($w) {
                    $w->whereNull('proveedor_adjudicado_id')
                        ->orWhere('proveedor_adjudicado_id', 0);
                })
                ->where(function ($w) {
                    $w->whereNull('estado')
                        ->orWhereNotIn('estado', ['adjudicada', 'cerrada', 'Adjudicada', 'Cerrada']);
                })
                ->orderBy('fecha_limite')
                ->limit(20)
                ->get(['id', 'folio', 'nombre', 'fecha_limite']);

            foreach ($lics as $l) {
                $fin = Carbon::parse($l->fecha_limite)->startOfDay();
                $diff = $fin->diffInDays($hoy);
                $alertas[] = [
                    'nivel' => 'critico',
                    'titulo' => 'Licitación vencida sin adjudicar: '.($l->folio ?: $l->nombre),
                    'detalle' => 'La fecha límite pasó hace '.$diff.' día'.($diff === 1 ? '' : 's').'.',
                    'url' => url('/licitaciones/comparar/'.$l->id),
                ];
            }
        }

        usort($alertas, function ($a, $b) {
            $prio = ['critico' => 0, 'atencion' => 1];

            return ($prio[$a['nivel']] ?? 9) <=> ($prio[$b['nivel']] ?? 9);
        });

        return array_slice($alertas, 0, 25);
    }

    private function tonePctAlto(?float $pct, string $okKey, string $warnKey): string
    {
        if ($pct === null) {
            return 'neutral';
        }
        $ok = $this->params->getFloat($okKey, 80);
        $warn = $this->params->getFloat($warnKey, 60);
        if ($pct >= $ok) {
            return 'ok';
        }
        if ($pct >= $warn) {
            return 'warn';
        }

        return 'bad';
    }

    private function tonePctInvertido(?float $pct, string $warnKey, string $badKey): string
    {
        if ($pct === null) {
            return 'neutral';
        }
        $warn = $this->params->getFloat($warnKey, 40);
        $bad = $this->params->getFloat($badKey, 55);
        if ($pct >= $bad) {
            return 'bad';
        }
        if ($pct >= $warn) {
            return 'warn';
        }

        return 'ok';
    }

    private function toneDiasBajo(?float $dias, string $okKey, string $warnKey): string
    {
        if ($dias === null) {
            return 'neutral';
        }
        $ok = $this->params->getFloat($okKey, 45);
        $warn = $this->params->getFloat($warnKey, 75);
        if ($dias <= $ok) {
            return 'ok';
        }
        if ($dias <= $warn) {
            return 'warn';
        }

        return 'bad';
    }
}
