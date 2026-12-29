<?php

namespace App\Support;

use App\Models\Vagon;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AbastecimientoAnsol
{
    public static function disponible(): bool
    {
        return Schema::hasTable('tbl_ansol_config') && VentasFcstProduccion::disponible();
    }

    public static function calcular(?int $programaId, ?string $desde, ?string $hasta): array
    {
        $visible = VentasFcstProduccion::calcular('embarques', $programaId, $desde, $hasta);
        $config = self::config();
        $hasta = $visible['hasta'];
        $desde = $visible['desde'];
        $inicio = $config['fecha_inicio'] ?: ($visible['fecha_inicio'] ?? $desde);
        if ($inicio > $hasta) {
            $inicio = $desde;
        }
        if ($desde < $inicio) {
            $desde = $inicio;
        }

        $fcst = ($inicio === $visible['desde'] && $hasta === $visible['hasta'])
            ? $visible
            : VentasFcstProduccion::calcular('embarques', $programaId, $inicio, $hasta);

        $produccion = self::produccionPorFecha($fcst);
        $movimientos = self::movimientosVagones();
        $planta = (float) $config['inventario_planta'];
        $filas = [];
        $totales = [
            'demanda_smd' => 0.0,
            'demanda_empacado' => 0.0,
            'demanda_bulk' => 0.0,
            'consumo' => 0.0,
            'llegadas' => 0.0,
            'produccion_smd' => 0.0,
            'produccion_phe' => 0.0,
            'produccion_bulk' => 0.0,
        ];

        foreach (CarbonPeriod::create($inicio, $hasta) as $fecha) {
            $dia = $fecha->toDateString();
            $prod = $produccion[$dia] ?? ['smd' => 0.0, 'phe' => 0.0, 'bulk' => 0.0];
            $demandaSmd = $prod['smd'] * (float) $config['factor_smd'] / 1000;
            $demandaEmp = $prod['phe'] * (float) $config['factor_empacado'] / 1000;
            $demandaBulk = $prod['bulk'] * (float) $config['factor_bulk'];
            $consumo = $demandaSmd + $demandaEmp + $demandaBulk;
            $llegada = $movimientos['llegadas'][$dia] ?? ['tons' => 0.0, 'carros' => 0, 'proveedores' => []];
            $transito = self::transitoAl($dia, $movimientos);
            $fin = $planta - $consumo + (float) $llegada['tons'];
            $carros = $planta - (float) $config['tanques'] - (float) $config['bodega'];
            if ($carros < 1) {
                $carros = 0;
            }

            if ($dia >= $desde) {
                $filas[] = [
                    'fecha' => $dia,
                    'mes' => (int) $fecha->format('n'),
                    'transito' => $transito['tons'],
                    'carros_transito' => $transito['carros'],
                    'planta' => $planta,
                    'planta_fin' => $fin,
                    'total' => $planta + $transito['tons'],
                    'demanda_smd' => $demandaSmd,
                    'demanda_empacado' => $demandaEmp,
                    'demanda_bulk' => $demandaBulk,
                    'consumo' => $consumo,
                    'llegadas' => (float) $llegada['tons'],
                    'carros_llegada' => (int) $llegada['carros'],
                    'proveedores' => $llegada['proveedores'],
                    'bodega' => (float) $config['bodega'],
                    'tanques' => (float) $config['tanques'],
                    'carros' => $carros,
                    'produccion_smd' => $prod['smd'],
                    'produccion_phe' => $prod['phe'],
                    'produccion_bulk' => $prod['bulk'],
                ];

                $totales['demanda_smd'] += $demandaSmd;
                $totales['demanda_empacado'] += $demandaEmp;
                $totales['demanda_bulk'] += $demandaBulk;
                $totales['consumo'] += $consumo;
                $totales['llegadas'] += (float) $llegada['tons'];
                $totales['produccion_smd'] += $prod['smd'];
                $totales['produccion_phe'] += $prod['phe'];
                $totales['produccion_bulk'] += $prod['bulk'];
            }

            $planta = $fin;
        }

        $dias = max(1, count($filas));
        $fcstDiario = $config['fcst_diario'] !== null
            ? (float) $config['fcst_diario']
            : $totales['consumo'] / $dias;

        foreach ($filas as &$fila) {
            $fila['fcst'] = $fcstDiario;
            $fila['accuracy'] = $fcstDiario == 0.0 ? null : $fila['consumo'] / $fcstDiario;
        }
        unset($fila);

        $factorSmd = (float) $config['factor_smd'] ?: 22.1;
        $factorEmp = (float) $config['factor_empacado'] ?: 17.8;
        $factorBulk = (float) $config['factor_bulk'] ?: 0.87;

        return [
            'programa' => $visible['programa'],
            'programas' => $visible['programas'],
            'desde' => $desde,
            'hasta' => $hasta,
            'fecha_inicio' => $inicio,
            'config' => $config,
            'filas' => $filas,
            'totales' => $totales,
            'equivalentes' => [
                'smd' => $totales['demanda_smd'] * 1000 / $factorSmd,
                'empacado' => $totales['demanda_empacado'] * 1000 / $factorEmp,
                'bulk' => $totales['demanda_bulk'] / $factorBulk,
            ],
            'vagones' => $movimientos['resumen'],
            'sin_fecha' => $movimientos['sin_fecha'],
            'sin_clasificar' => $movimientos['sin_clasificar'],
            'fcst_diario' => $fcstDiario,
            'inventario_final' => $planta,
        ];
    }

    public static function guardar(array $data): void
    {
        $id = DB::table('tbl_ansol_config')->value('id');
        $valores = [
            'fecha_inicio' => $data['fecha_inicio'] ?: null,
            'inventario_planta' => (float) ($data['inventario_planta'] ?? 0),
            'factor_smd' => (float) ($data['factor_smd'] ?? 22.1),
            'factor_empacado' => (float) ($data['factor_empacado'] ?? 17.8),
            'factor_bulk' => (float) ($data['factor_bulk'] ?? 0.87),
            'bodega' => (float) ($data['bodega'] ?? 0),
            'tanques' => (float) ($data['tanques'] ?? 0),
            'fcst_diario' => ($data['fcst_diario'] ?? '') === '' ? null : (float) $data['fcst_diario'],
            'updated_at' => now(),
        ];

        if ($id) {
            DB::table('tbl_ansol_config')->where('id', $id)->update($valores);
            return;
        }

        $valores['created_at'] = now();
        DB::table('tbl_ansol_config')->insert($valores);
    }

    private static function config(): array
    {
        $row = DB::table('tbl_ansol_config')->orderBy('id')->first();

        return [
            'fecha_inicio' => $row->fecha_inicio ?? null,
            'inventario_planta' => (float) ($row->inventario_planta ?? 0),
            'factor_smd' => (float) ($row->factor_smd ?? 22.1),
            'factor_empacado' => (float) ($row->factor_empacado ?? 17.8),
            'factor_bulk' => (float) ($row->factor_bulk ?? 0.87),
            'bodega' => (float) ($row->bodega ?? 0),
            'tanques' => (float) ($row->tanques ?? 0),
            'fcst_diario' => isset($row->fcst_diario) && $row->fcst_diario !== null ? (float) $row->fcst_diario : null,
        ];
    }

    private static function produccionPorFecha(array $fcst): array
    {
        $mapa = [];
        foreach (['smd' => 'smd', 'phe' => 'phe', 'bulk' => 'bulk'] as $destino => $bloque) {
            foreach ($fcst['bloques'][$bloque]['filas'] ?? [] as $fila) {
                $mapa[$fila['fecha']][$destino] = (float) $fila['produccion'];
            }
        }

        return $mapa;
    }

    private static function movimientosVagones(): array
    {
        $llegadas = [];
        $enTransito = [];
        $arribados = [];
        $sinFecha = [];
        $sinClasificar = [];
        $resumen = [
            'transito_carros' => 0,
            'transito_tons' => 0.0,
            'llegada_carros' => 0,
            'llegada_tons' => 0.0,
            'sin_fecha_carros' => 0,
            'sin_fecha_tons' => 0.0,
        ];

        if (! Schema::hasTable('tbl_vagones')) {
            return [
                'llegadas' => $llegadas,
                'en_transito' => $enTransito,
                'arribados' => $arribados,
                'sin_fecha' => $sinFecha,
                'sin_clasificar' => $sinClasificar,
                'resumen' => $resumen,
            ];
        }

        $vagones = Vagon::query()->get([
            'equipo',
            'producto',
            'remitente',
            'estatus_viaje',
            'eta',
            'fecha_descarga',
            'fecha_situado',
            'fecha_ultimo_movimiento',
            'ton_neta',
        ]);

        foreach ($vagones as $vagon) {
            if (! self::esNitrato($vagon->producto)) {
                continue;
            }

            $tons = (float) ($vagon->ton_neta ?? 0);
            $estatus = mb_strtolower(trim((string) $vagon->estatus_viaje));
            $proveedor = trim((string) $vagon->remitente) ?: 'Sin remitente';
            $enCamino = str_contains($estatus, 'tránsito') || str_contains($estatus, 'transito');
            $yaLlego = str_contains($estatus, 'llegada') || str_contains($estatus, 'completo');

            if ($enCamino) {
                $enTransito[] = ['tons' => $tons, 'proveedor' => $proveedor];
                $resumen['transito_carros']++;
                $resumen['transito_tons'] += $tons;
                continue;
            }

            if (! $yaLlego) {
                if ($tons > 0) {
                    $sinClasificar[] = [
                        'equipo' => $vagon->equipo,
                        'proveedor' => $proveedor,
                        'tons' => $tons,
                        'estatus' => $vagon->estatus_viaje ?: 'Sin estatus',
                    ];
                }
                continue;
            }

            $resumen['llegada_carros']++;
            $resumen['llegada_tons'] += $tons;
            $fecha = self::fechaLlegada($vagon);

            if (! $fecha) {
                $sinFecha[] = [
                    'equipo' => $vagon->equipo,
                    'proveedor' => $proveedor,
                    'tons' => $tons,
                    'estatus' => $vagon->estatus_viaje,
                ];
                $resumen['sin_fecha_carros']++;
                $resumen['sin_fecha_tons'] += $tons;
                continue;
            }

            $arribados[] = ['fecha' => $fecha, 'tons' => $tons];
            if (! isset($llegadas[$fecha])) {
                $llegadas[$fecha] = ['tons' => 0.0, 'carros' => 0, 'proveedores' => []];
            }
            $llegadas[$fecha]['tons'] += $tons;
            $llegadas[$fecha]['carros']++;
            $llegadas[$fecha]['proveedores'][$proveedor] = ($llegadas[$fecha]['proveedores'][$proveedor] ?? 0) + $tons;
        }

        return [
            'llegadas' => $llegadas,
            'en_transito' => $enTransito,
            'arribados' => $arribados,
            'sin_fecha' => $sinFecha,
            'sin_clasificar' => $sinClasificar,
            'resumen' => $resumen,
        ];
    }

    private static function transitoAl(string $dia, array $movimientos): array
    {
        $tons = 0.0;
        $carros = 0;
        foreach ($movimientos['en_transito'] as $vagon) {
            $tons += $vagon['tons'];
            $carros++;
        }
        foreach ($movimientos['arribados'] as $vagon) {
            if ($vagon['fecha'] > $dia) {
                $tons += $vagon['tons'];
                $carros++;
            }
        }

        return ['tons' => $tons, 'carros' => $carros];
    }

    private static function fechaLlegada(Vagon $vagon): ?string
    {
        foreach (['fecha_descarga', 'fecha_situado', 'eta', 'fecha_ultimo_movimiento'] as $campo) {
            if ($vagon->{$campo}) {
                return $vagon->{$campo}->format('Y-m-d');
            }
        }

        return null;
    }

    private static function esNitrato($producto): bool
    {
        $producto = mb_strtoupper(trim((string) $producto));

        return $producto === '' || str_contains($producto, 'NITRATO');
    }
}
