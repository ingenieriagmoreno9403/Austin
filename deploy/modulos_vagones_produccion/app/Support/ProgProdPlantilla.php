<?php

namespace App\Support;

use App\Models\ProgProducto;
use App\Models\ProgProductoTipo;
use App\Models\ProgProdPrograma;

class ProgProdPlantilla
{
    /**
     * Columnas del Excel "Programa Embarque Explosivos" (antes de los totales calculados).
     *
     * @return array<int, array{0:string,1:?string}>
     */
    public static function columnas(): array
    {
        return [
            ['SMD', null],
            ['AUSTINITE 15', null],
            ['HYDROMITE', '2X16'],
            ['HYDROMITE', '2 1/2x16'],
            ['HYDROMITE', '2 1/2x24'],
            ['HYDROMITE', '3X16'],
            ['HYDROMITE', '4 X 16'],
            ['HYDROMITE', '4 X 24'],
            ['HYDROMITE', '5 X 24'],
            ['HYDROMITE', '6x24'],
            ['HYDROMITE', '8" X 24'],
            ['EMULEX 1', 'Emuline 1x39'],
            ['EMULEX 1', '1 1/4 X 16 EMULINE'],
            ['EMULEX 1', '1 1/2 X 16 EMULINE'],
            ['EMULEX 1', '2X16 EMULINE'],
            ['EMULEX 1', '2 1/2x16 EMULINE'],
            ['EMULEX 1', '1 x 8'],
            ['EMULEX 1', '1 x 16'],
            ['EMULEX 1', '1 x 39'],
            ['EMULEX 1', '1 1/4 X 8'],
            ['EMULEX 1', '1 1/4 X 16'],
            ['EMULEX 1', '1 1/4 X 39'],
            ['EMULEX 1', '1 1/2 X 8'],
            ['EMULEX 1', '1 1/2 X 12'],
            ['EMULEX 1', '1 1/2 X 16'],
            ['EMULEX 1', '1 1/2 X 39'],
            ['EMULEX 1', '1 1/2 X 39 CONT'],
            ['EMULEX 1', '1 3/8 x 37'],
            ['EMULEX 1', '1 3/4 X 16'],
            ['EMULEX 1', '2 X 8'],
            ['EMULEX 1', '2 X 16'],
            ['EMULEX 1', '2 1/2x16'],
            ['EMULEX 1', '2 x 39'],
            ['EMULEX 1', '3 X 8'],
            ['EMULEX 1', '3 X 16'],
            ['EMULEX 1', '3 1/2 X 35'],
            ['EMULEX 1', '4X8'],
            ['EMULEX 1', '4 x 16'],
            ['EMULEX 1', '4 x 24'],
            ['EMULEX 1', '5 x 24'],
            ['EMULEX C CONTINUO', '1X16'],
            ['EMULEX C CONTINUO', '1X39'],
            ['EMULEX C', '1 x 39'],
            ['HYDROX S', null],
            ['HYDROX U', null],
            ['NITRATO DE AMONIO (KG)', null],
            ['CORDON DETONANTE', '3PE 800'],
            ['CORDON DETONANTE', '5PE700M'],
            ['CORDON DETONANTE', '10PE-500'],
            ['PENTACORD', null],
            ['MECHA (cajas)', '1000 MTS'],
            ['MECHA (cajas)', '500 MTS'],
            ['MECHA ENSAMBLADA', '1.5'],
            ['MECHA ENSAMBLADA', '2.0'],
            ['MECHA ENSAMBLADA', '2.5'],
            ['MECHA ENSAMBLADA', '3.0'],
            ['MECHA ENSAMBLADA', '3.5'],
            ['MECHA ENSAMBLADA', '4.0'],
            ['MECHA ENSAMBLADA', '4.5'],
            ['BOOSTER', '90 gr'],
            ['BOOSTER', '150 gr'],
            ['BOOSTER', '225 gr'],
            ['BOOSTER', '340 gr'],
            ['BOOSTER', '450 gr'],
        ];
    }

    /** Agrega las columnas que falten. Devuelve cuántas se crearon. */
    public static function aplicar(ProgProdPrograma $programa): int
    {
        $maxOrden = (int) $programa->columnas()->max('orden');
        $creadas = 0;

        foreach (self::columnas() as [$productoNombre, $tipoNombre]) {
            $producto = self::producto($productoNombre);
            $tipoId = $tipoNombre ? self::tipo($producto, $tipoNombre)->id : null;

            $ya = $programa->columnas()
                ->where('producto_id', $producto->id)
                ->when($tipoId === null, fn ($q) => $q->whereNull('producto_tipo_id'), fn ($q) => $q->where('producto_tipo_id', $tipoId))
                ->exists();
            if ($ya) {
                continue;
            }

            $programa->columnas()->create([
                'producto_id' => $producto->id,
                'producto_tipo_id' => $tipoId,
                'orden' => ++$maxOrden,
            ]);
            $creadas++;
        }

        return $creadas;
    }

    private static function producto(string $nombre): ProgProducto
    {
        $existente = ProgProducto::query()->where('nombre', $nombre)->first();
        if ($existente) {
            return $existente;
        }

        $orden = ((int) ProgProducto::query()->max('orden')) + 1;

        return ProgProducto::query()->create([
            'nombre' => $nombre,
            'orden' => $orden,
            'activo' => true,
        ]);
    }

    private static function tipo(ProgProducto $producto, string $nombre): ProgProductoTipo
    {
        $existente = ProgProductoTipo::query()
            ->where('producto_id', $producto->id)
            ->where('nombre', $nombre)
            ->first();
        if ($existente) {
            return $existente;
        }

        $orden = ((int) ProgProductoTipo::query()->where('producto_id', $producto->id)->max('orden')) + 1;

        return ProgProductoTipo::query()->create([
            'producto_id' => $producto->id,
            'nombre' => $nombre,
            'orden' => $orden,
            'activo' => true,
        ]);
    }

    public static function familia(?string $producto, ?string $tipo): string
    {
        $p = mb_strtoupper(trim((string) $producto));
        $t = mb_strtoupper(trim((string) $tipo));

        if (str_contains($p, 'BOOSTER')) {
            return 'Booster (kg)';
        }
        if (str_contains($t, 'EMULINE') || str_contains($p, 'EMULINE')) {
            return 'Emuline';
        }
        if (str_contains($p, 'EMULEX C')) {
            return 'Emulex C';
        }
        if (str_contains($p, 'EMULEX')) {
            return 'Emulex 1';
        }
        if (str_contains($p, 'HYDROMITE')) {
            return 'Hydromite';
        }
        if (str_contains($p, 'HYDROX') || str_contains($p, 'NITRATO') || str_contains($p, 'AUSTINITE') || $p === 'SMD') {
            return 'Bulk (kg)';
        }
        if (str_contains($p, 'MECHA') || str_contains($p, 'CORDON') || str_contains($p, 'CAJA') || str_contains($p, 'PENTACORD')) {
            return 'Empacado';
        }

        return 'Otros';
    }
}
