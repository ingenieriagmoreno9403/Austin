<?php

namespace App\Support;

use App\Models\ProgEmbarque;
use App\Models\ProgProdPrograma;
use Illuminate\Support\Collection;

class ResumenDiarioAbastecimiento
{
    public const COLUMNAS = [
        'smd' => ['etiqueta' => 'SMD SM01-01', 'unidad' => 'Sacos'],
        'empacado' => ['etiqueta' => 'Empacado', 'unidad' => 'Cajas'],
        'austinite' => ['etiqueta' => 'Austinite AUSCA-001', 'unidad' => 'Sacos'],
        'bulk' => ['etiqueta' => 'Bulk', 'unidad' => 'Kg'],
        'anld' => ['etiqueta' => 'ANLD', 'unidad' => 'Ton'],
    ];

    /**
     * Clasifica una columna del programa igual que las columnas calculadas
     * del Excel "Programa Embarque Explosivos".
     *
     * SMD y Austinite van aparte. Empacado suma Hydromite, Emuline y Emulex.
     * Bulk suma Hydrox S y Hydrox U. ANLD es nitrato de amonio en toneladas.
     * Mecha, cordón, booster y pentacord quedan fuera de este resumen.
     */
    public static function familia(?string $producto, ?string $tipo = null, ?string $sap = null): ?string
    {
        $texto = mb_strtoupper(trim(implode(' ', array_filter([
            (string) $producto,
            (string) $tipo,
            (string) $sap,
        ]))));

        if ($texto === '') {
            return null;
        }

        if (self::contiene($texto, ['SMD', 'SM01-01', 'SUPER MEXAMON'])) {
            return 'smd';
        }

        if (self::contiene($texto, ['AUSTINITE 15', 'AUSCA-001', 'AUSTINITE-15'])) {
            return 'austinite';
        }

        if (self::contiene($texto, ['HYDROX'])) {
            return 'bulk';
        }

        if (self::contiene($texto, ['NITRATO', 'ANLD'])) {
            return 'anld';
        }

        if (self::contiene($texto, ['HYDROMITE', 'EMULEX', 'EMULINE'])) {
            return 'empacado';
        }

        return null;
    }

    public static function programas(string $fuente): Collection
    {
        if ($fuente === 'produccion') {
            return ProgProdPrograma::query()
                ->orderByDesc('anio')
                ->orderByDesc('mes')
                ->orderByDesc('id')
                ->get(['id', 'nombre', 'mes', 'anio']);
        }

        return ProgEmbarque::query()
            ->orderByDesc('anio')
            ->orderByDesc('mes')
            ->orderByDesc('id')
            ->get(['id', 'nombre', 'mes', 'anio', 'tipo_hoja']);
    }

    public static function calcularEmbarques(?int $programaId, ?string $desde, ?string $hasta): array
    {
        $programas = self::programas('embarques');
        $programa = $programaId
            ? $programas->firstWhere('id', $programaId)
            : $programas->first();

        if (! $desde && ! $hasta && $programa) {
            [$desde, $hasta] = self::mesPrograma($programa);
        }

        $reporte = self::calcular('embarques', $programa ? (int) $programa->id : null, $desde, $hasta);
        $reporte['desde'] = $desde;
        $reporte['hasta'] = $hasta;
        $reporte['totales']['anld_kg'] = $reporte['totales']['anld'] * 1000;

        return $reporte;
    }

    public static function calcular(string $fuente, ?int $programaId, ?string $desde, ?string $hasta): array
    {
        $fuente = $fuente === 'produccion' ? 'produccion' : 'embarques';
        $programas = self::programas($fuente);
        $programa = $programaId
            ? $programas->firstWhere('id', $programaId)
            : $programas->first();

        $vacio = [
            'fuente' => $fuente,
            'programa' => $programa,
            'programas' => $programas,
            'desde' => $desde,
            'hasta' => $hasta,
            'dias' => [],
            'totales' => self::totalesVacios(),
            'detalle' => [],
            'fuera' => [],
            'filas' => 0,
            'sin_fecha' => 0,
        ];

        if (! $programa) {
            return $vacio;
        }

        $modelo = $fuente === 'produccion'
            ? ProgProdPrograma::query()->find($programa->id)
            : ProgEmbarque::query()->find($programa->id);

        if (! $modelo) {
            return $vacio;
        }

        $columnas = $modelo->columnas()->with(['producto', 'tipo'])->get();
        $mapa = [];
        foreach ($columnas as $columna) {
            $mapa[$columna->id] = [
                'familia' => self::familia(
                    $columna->producto->nombre ?? null,
                    $columna->tipo->nombre ?? null,
                    $columna->tipo->sap_item_code ?? $columna->producto->sap_item_code ?? null
                ),
                'producto' => trim(($columna->producto->nombre ?? 'Producto') . ' ' . ($columna->tipo->nombre ?? '')),
            ];
        }

        $dias = [];
        $detalle = [];
        $fuera = [];
        $filas = 0;
        $sinFecha = 0;

        $filasModelo = $modelo->filas()->with('cantidades')->get();
        foreach ($filasModelo as $fila) {
            $fecha = optional($fila->fecha_embarque)->format('Y-m-d');
            if (! $fecha) {
                $sinFecha++;
                $fecha = 'sin-fecha';
            }

            if ($fecha !== 'sin-fecha') {
                if ($desde && $fecha < $desde) {
                    continue;
                }
                if ($hasta && $fecha > $hasta) {
                    continue;
                }
            } elseif ($desde || $hasta) {
                continue;
            }

            $filas++;
            if (! isset($dias[$fecha])) {
                $dias[$fecha] = self::totalesVacios();
                $dias[$fecha]['fecha'] = $fecha;
                $dias[$fecha]['clientes'] = 0;
            }
            $dias[$fecha]['clientes']++;

            $linea = [
                'fecha' => $fecha,
                'cliente' => $fila->cliente_nombre,
                'empresa' => $fila->empresa,
                'smd' => 0.0,
                'empacado' => 0.0,
                'austinite' => 0.0,
                'bulk' => 0.0,
                'anld' => 0.0,
            ];

            foreach ($fila->cantidades as $cantidad) {
                if ($cantidad->cantidad === null) {
                    continue;
                }
                $info = $mapa[$cantidad->columna_id] ?? null;
                if (! $info) {
                    continue;
                }

                $valor = (float) $cantidad->cantidad;
                $familia = $info['familia'];
                if ($familia === null) {
                    if ($valor != 0.0) {
                        $clave = $info['producto'];
                        $fuera[$clave] = ($fuera[$clave] ?? 0) + $valor;
                    }
                    continue;
                }

                if ($familia === 'anld') {
                    $valor = $valor / 1000;
                }

                $dias[$fecha][$familia] += $valor;
                $linea[$familia] += $valor;
            }

            $detalle[] = $linea;
        }

        ksort($dias);
        $totales = self::totalesVacios();
        foreach ($dias as $dia) {
            foreach (array_keys(self::COLUMNAS) as $clave) {
                $totales[$clave] += $dia[$clave];
            }
        }

        ksort($fuera);

        return [
            'fuente' => $fuente,
            'programa' => $programa,
            'programas' => $programas,
            'desde' => $desde,
            'hasta' => $hasta,
            'dias' => array_values($dias),
            'totales' => $totales,
            'detalle' => $detalle,
            'fuera' => $fuera,
            'filas' => $filas,
            'sin_fecha' => $sinFecha,
        ];
    }

    private static function mesPrograma($programa): array
    {
        $mes = (int) ($programa->mes ?? 0);
        $anio = (int) ($programa->anio ?? 0);
        if ($mes < 1 || $mes > 12 || $anio < 2020) {
            return [null, null];
        }

        $inicio = \Carbon\Carbon::create($anio, $mes, 1);

        return [$inicio->toDateString(), $inicio->copy()->endOfMonth()->toDateString()];
    }

    private static function totalesVacios(): array
    {
        return [
            'smd' => 0.0,
            'empacado' => 0.0,
            'austinite' => 0.0,
            'bulk' => 0.0,
            'anld' => 0.0,
        ];
    }

    private static function contiene(string $texto, array $piezas): bool
    {
        foreach ($piezas as $pieza) {
            if (str_contains($texto, $pieza)) {
                return true;
            }
        }

        return false;
    }
}
