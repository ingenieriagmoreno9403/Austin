<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class VentasFcstProduccion
{
    public const LINEAS = [
        'smd' => ['venta' => 'smd', 'divisor' => 1, 'inventario' => true],
        'anfo' => ['venta' => 'austinite', 'divisor' => 1, 'inventario' => true],
        'phe' => ['venta' => 'empacado', 'divisor' => 1, 'inventario' => true],
        'bulk' => ['venta' => 'bulk', 'divisor' => 1000, 'inventario' => true],
        'anld' => ['venta' => 'anld', 'divisor' => 1, 'inventario' => false],
    ];

    public static function disponible(): bool
    {
        return Schema::hasTable('tbl_fcst_lineas') && Schema::hasTable('tbl_fcst_dias');
    }

    public static function calcular(string $fuente, ?int $programaId, ?string $desde, ?string $hasta): array
    {
        $resumen = ResumenDiarioAbastecimiento::calcular($fuente, $programaId, null, null);
        $programa = $resumen['programa'];

        [$desde, $hasta] = self::rango($programa, $desde, $hasta);
        $fechaInicio = self::fechaInicio($desde);
        if ($desde < $fechaInicio) {
            $desde = $fechaInicio;
        }
        if ($hasta < $desde) {
            $hasta = $desde;
        }

        $lineas = self::lineas();
        $ventas = self::ventasPorFecha($resumen['dias']);
        $captura = self::captura($fechaInicio, Carbon::parse($hasta)->addDay()->toDateString());

        $bloques = [];
        foreach ($lineas as $linea) {
            $bloques[$linea['clave']] = self::bloque($linea, $fechaInicio, $desde, $hasta, $ventas, $captura);
        }

        return [
            'fuente' => $resumen['fuente'],
            'programa' => $programa,
            'programas' => $resumen['programas'],
            'desde' => $desde,
            'hasta' => $hasta,
            'fecha_inicio' => $fechaInicio,
            'lineas' => $lineas,
            'bloques' => $bloques,
        ];
    }

    public static function guardar(array $data): void
    {
        $fechaInicio = $data['fecha_inicio'] ?? null;
        DB::table('tbl_fcst_config')->update([
            'fecha_inicio' => $fechaInicio ?: null,
            'updated_at' => now(),
        ]);

        $turnosLinea = [];
        foreach (($data['lineas'] ?? []) as $clave => $linea) {
            if (! isset(self::LINEAS[$clave])) {
                continue;
            }
            $turnosLinea[$clave] = max(0, (int) ($linea['turnos_activo'] ?? 0));
            DB::table('tbl_fcst_lineas')->where('clave', $clave)->update([
                'capacidad' => (float) ($linea['capacidad'] ?? 0),
                'turnos_activo' => $turnosLinea[$clave],
                'inventario_inicial' => (float) ($linea['inventario_inicial'] ?? 0),
                'fcst_venta' => (float) ($linea['fcst_venta'] ?? 0),
                'updated_at' => now(),
            ]);
        }

        foreach (($data['dias'] ?? []) as $fecha => $lineas) {
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $fecha)) {
                continue;
            }
            foreach ($lineas as $clave => $dia) {
                if (! isset(self::LINEAS[$clave])) {
                    continue;
                }
                $turnos = $dia['turnos'] ?? null;
                $turnosGuardar = null;
                if ($turnos !== null && $turnos !== '') {
                    $turnos = max(0, (int) $turnos);
                    $turnosGuardar = $turnos === ($turnosLinea[$clave] ?? null) ? null : $turnos;
                }
                DB::table('tbl_fcst_dias')->updateOrInsert(
                    ['fecha' => $fecha, 'linea' => $clave],
                    [
                        'activado' => ! empty($dia['activado']),
                        'turnos' => $turnosGuardar,
                        'notas' => trim((string) ($dia['notas'] ?? '')) ?: null,
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }
        }
    }

    private static function bloque(array $linea, string $inicio, string $desde, string $hasta, array $ventas, array $captura): array
    {
        $clave = $linea['clave'];
        $meta = self::LINEAS[$clave];
        $inventario = (float) $linea['inventario_inicial'];
        $filas = [];
        $totales = ['turnos' => 0, 'produccion' => 0.0, 'venta' => 0.0, 'fcst' => 0.0, 'alertas' => 0];

        $finCalculo = Carbon::parse($hasta)->addDay()->toDateString();
        foreach (CarbonPeriod::create($inicio, $finCalculo) as $fecha) {
            $dia = $fecha->toDateString();
            $guardado = $captura[$dia][$clave] ?? null;
            $activado = (bool) ($guardado['activado'] ?? false);
            $turnos = $guardado['turnos'] ?? null;
            if ($turnos === null) {
                $turnos = (int) $linea['turnos_activo'];
            }
            $produccion = (float) $linea['capacidad'] * (int) $turnos;
            $venta = self::venta($ventas, $dia, $meta);
            $ventaSiguiente = self::venta($ventas, $fecha->copy()->addDay()->toDateString(), $meta);
            $fcst = $activado ? (float) $linea['fcst_venta'] : 0.0;

            if ($meta['inventario']) {
                $inventario = $inventario + $produccion - $venta;
            }

            if ($dia < $desde || $dia > $hasta) {
                continue;
            }

            $recomendacion = '';
            if ($meta['inventario'] && $ventaSiguiente > $inventario) {
                $recomendacion = 'Activar producción';
                $totales['alertas']++;
            }

            $filas[] = [
                'fecha' => $dia,
                'mes' => (int) $fecha->format('n'),
                'notas' => $guardado['notas'] ?? '',
                'activado' => $activado,
                'capacidad' => (float) $linea['capacidad'],
                'turnos' => (int) $turnos,
                'produccion' => $produccion,
                'venta' => $venta,
                'fcst' => $fcst,
                'inventario' => $meta['inventario'] ? $inventario : null,
                'recomendacion' => $recomendacion,
            ];

            $totales['turnos'] += (int) $turnos;
            $totales['produccion'] += $produccion;
            $totales['venta'] += $venta;
            $totales['fcst'] += $fcst;
        }

        return [
            'linea' => $linea,
            'filas' => $filas,
            'totales' => $totales,
            'inventario_final' => $meta['inventario'] ? $inventario : null,
        ];
    }

    private static function venta(array $ventas, string $fecha, array $meta): float
    {
        $valor = (float) ($ventas[$fecha][$meta['venta']] ?? 0);

        return $meta['divisor'] > 0 ? $valor / $meta['divisor'] : $valor;
    }

    private static function ventasPorFecha(array $dias): array
    {
        $mapa = [];
        foreach ($dias as $dia) {
            if (($dia['fecha'] ?? '') === 'sin-fecha') {
                continue;
            }
            $mapa[$dia['fecha']] = $dia;
        }

        return $mapa;
    }

    private static function lineas(): array
    {
        return DB::table('tbl_fcst_lineas')
            ->orderBy('orden')
            ->get()
            ->map(fn ($linea) => (array) $linea)
            ->all();
    }

    private static function captura(string $desde, string $hasta): array
    {
        $mapa = [];
        $filas = DB::table('tbl_fcst_dias')
            ->whereBetween('fecha', [$desde, $hasta])
            ->get();

        foreach ($filas as $fila) {
            $mapa[$fila->fecha][$fila->linea] = [
                'activado' => (bool) $fila->activado,
                'turnos' => $fila->turnos === null ? null : (int) $fila->turnos,
                'notas' => $fila->notas,
            ];
        }

        return $mapa;
    }

    private static function fechaInicio(string $desde): string
    {
        $guardada = Schema::hasTable('tbl_fcst_config')
            ? DB::table('tbl_fcst_config')->value('fecha_inicio')
            : null;

        return $guardada ?: $desde;
    }

    private static function rango($programa, ?string $desde, ?string $hasta): array
    {
        if ($desde && $hasta) {
            return [$desde, $hasta];
        }

        $mes = (int) ($programa->mes ?? 0);
        $anio = (int) ($programa->anio ?? 0);
        if ($mes >= 1 && $mes <= 12 && $anio >= 2020) {
            $inicio = Carbon::create($anio, $mes, 1);
        } else {
            $inicio = now()->startOfMonth();
        }

        return [
            $desde ?: $inicio->toDateString(),
            $hasta ?: $inicio->copy()->endOfMonth()->toDateString(),
        ];
    }
}
