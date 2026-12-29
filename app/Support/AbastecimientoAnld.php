<?php

namespace App\Support;

use App\Models\Vagon;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AbastecimientoAnld
{
    public static function disponible(): bool
    {
        return Schema::hasTable('tbl_anld_config') && VentasFcstProduccion::disponible();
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

        $anfo = self::serie($fcst, 'anfo', 'produccion');
        $venta = self::serie($fcst, 'anld', 'venta');
        $fcstVenta = self::serie($fcst, 'anld', 'fcst');
        $movimientos = self::movimientosVagones();
        $planta = (float) $config['inventario_planta'];
        $factor = (float) $config['factor_anfo'] ?: 23;
        $filas = [];
        $totales = [
            'produccion_anfo' => 0.0,
            'demanda_dinamita' => 0.0,
            'demanda_venta' => 0.0,
            'fcst_venta' => 0.0,
            'consumo' => 0.0,
            'llegadas' => 0.0,
        ];

        foreach (CarbonPeriod::create($inicio, $hasta) as $fecha) {
            $dia = $fecha->toDateString();
            $sacos = (float) ($anfo[$dia] ?? 0);
            $demandaDinamita = $sacos * $factor / 1000;
            $demandaVenta = (float) ($venta[$dia] ?? 0);
            $consumo = $demandaDinamita + $demandaVenta;
            $llegada = $movimientos['llegadas'][$dia] ?? ['tons' => 0.0, 'carros' => 0, 'proveedores' => []];
            $transito = self::transitoAl($dia, $movimientos);
            $fin = $planta - $consumo + (float) $llegada['tons'];
            $carros = $planta - (float) $config['bodega'];

            if ($dia >= $desde) {
                $filas[] = [
                    'fecha' => $dia,
                    'mes' => (int) $fecha->format('n'),
                    'transito' => $transito['tons'],
                    'carros_transito' => $transito['carros'],
                    'planta' => $planta,
                    'planta_fin' => $fin,
                    'fuera' => (float) $config['fuera_especificacion'],
                    'total' => $planta + $transito['tons'] + (float) $config['fuera_especificacion'],
                    'produccion_anfo' => $sacos,
                    'demanda_dinamita' => $demandaDinamita,
                    'demanda_venta' => $demandaVenta,
                    'fcst_venta' => (float) ($fcstVenta[$dia] ?? 0),
                    'consumo' => $consumo,
                    'llegadas' => (float) $llegada['tons'],
                    'carros_llegada' => (int) $llegada['carros'],
                    'proveedores' => $llegada['proveedores'],
                    'bodega' => (float) $config['bodega'],
                    'carros' => $carros,
                    'revisar' => $carros < 0,
                ];

                $totales['produccion_anfo'] += $sacos;
                $totales['demanda_dinamita'] += $demandaDinamita;
                $totales['demanda_venta'] += $demandaVenta;
                $totales['fcst_venta'] += (float) ($fcstVenta[$dia] ?? 0);
                $totales['consumo'] += $consumo;
                $totales['llegadas'] += (float) $llegada['tons'];
            }

            $planta = $fin;
        }

        $dias = max(1, count($filas));
        $fcstDiario = $config['fcst_diario'] !== null
            ? (float) $config['fcst_diario']
            : $totales['consumo'] / $dias;

        foreach ($filas as &$fila) {
            $fila['fcst'] = $fcstDiario;
            if ($fcstDiario == 0.0) {
                $fila['accuracy'] = $fila['consumo'] == 0.0 ? 1.0 : 0.0;
            } else {
                $fila['accuracy'] = $fila['consumo'] / $fcstDiario;
            }
        }
        unset($fila);

        return [
            'programa' => $visible['programa'],
            'programas' => $visible['programas'],
            'desde' => $desde,
            'hasta' => $hasta,
            'fecha_inicio' => $inicio,
            'config' => $config,
            'filas' => $filas,
            'totales' => $totales,
            'sacos' => $factor > 0 ? $totales['demanda_dinamita'] * 1000 / $factor : 0,
            'vagones' => $movimientos['resumen'],
            'sin_fecha' => $movimientos['sin_fecha'],
            'sin_clasificar' => $movimientos['sin_clasificar'],
            'fcst_diario' => $fcstDiario,
            'inventario_final' => $planta,
        ];
    }

    public static function guardar(array $data): void
    {
        $id = DB::table('tbl_anld_config')->value('id');
        $valores = [
            'fecha_inicio' => $data['fecha_inicio'] ?: null,
            'inventario_planta' => (float) ($data['inventario_planta'] ?? 0),
            'factor_anfo' => (float) ($data['factor_anfo'] ?? 23),
            'bodega' => (float) ($data['bodega'] ?? 0),
            'fuera_especificacion' => (float) ($data['fuera_especificacion'] ?? 0),
            'fcst_diario' => ($data['fcst_diario'] ?? '') === '' ? null : (float) $data['fcst_diario'],
            'updated_at' => now(),
        ];

        if ($id) {
            DB::table('tbl_anld_config')->where('id', $id)->update($valores);
            return;
        }

        $valores['created_at'] = now();
        DB::table('tbl_anld_config')->insert($valores);
    }

    private static function config(): array
    {
        $row = DB::table('tbl_anld_config')->orderBy('id')->first();

        return [
            'fecha_inicio' => $row->fecha_inicio ?? null,
            'inventario_planta' => (float) ($row->inventario_planta ?? 0),
            'factor_anfo' => (float) ($row->factor_anfo ?? 23),
            'bodega' => (float) ($row->bodega ?? 0),
            'fuera_especificacion' => (float) ($row->fuera_especificacion ?? 0),
            'fcst_diario' => isset($row->fcst_diario) && $row->fcst_diario !== null ? (float) $row->fcst_diario : null,
        ];
    }

    private static function serie(array $fcst, string $bloque, string $campo): array
    {
        $mapa = [];
        foreach ($fcst['bloques'][$bloque]['filas'] ?? [] as $fila) {
            $mapa[$fila['fecha']] = (float) $fila[$campo];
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
            'nitrato_sin_densidad_carros' => 0,
            'nitrato_sin_densidad_tons' => 0.0,
            'nitrato_sin_densidad_transito' => 0,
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
            'grupo_producto',
            'remitente',
            'estatus_viaje',
            'eta',
            'fecha_descarga',
            'fecha_situado',
            'fecha_ultimo_movimiento',
            'ton_neta',
        ]);

        foreach ($vagones as $vagon) {
            $tons = (float) ($vagon->ton_neta ?? 0);
            $estatus = mb_strtolower(trim((string) $vagon->estatus_viaje));
            $enCamino = str_contains($estatus, 'tránsito') || str_contains($estatus, 'transito');

            if (! self::esAnld($vagon->producto, $vagon->grupo_producto)) {
                if (self::esNitratoSinDensidad($vagon->producto, $vagon->grupo_producto)) {
                    $resumen['nitrato_sin_densidad_carros']++;
                    $resumen['nitrato_sin_densidad_tons'] += $tons;
                    if ($enCamino) {
                        $resumen['nitrato_sin_densidad_transito']++;
                    }
                }
                continue;
            }

            $proveedor = trim((string) $vagon->remitente) ?: 'Sin remitente';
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

    private static function esAnld(?string $producto, ?string $grupo): bool
    {
        $texto = mb_strtoupper(trim(($producto ?? '') . ' ' . ($grupo ?? '')));

        return str_contains($texto, 'ANLD')
            || str_contains($texto, 'BAJA DENSIDAD')
            || str_contains($texto, 'LOW DENSITY');
    }

    private static function esNitratoSinDensidad(?string $producto, ?string $grupo): bool
    {
        $texto = mb_strtoupper(trim(($producto ?? '') . ' ' . ($grupo ?? '')));

        return str_contains($texto, 'NITRATO') && ! self::esAnld($producto, $grupo);
    }
}
