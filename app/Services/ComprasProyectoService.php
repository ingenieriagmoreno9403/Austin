<?php

namespace App\Services;

use App\Models\ComprasProyecto;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ComprasProyectoService
{
    public function activosParaSelect(): Collection
    {
        if (! Schema::hasTable('tbl_compras_proyectos')) {
            return collect();
        }

        return ComprasProyecto::query()
            ->activos()
            ->orderBy('nombre')
            ->get(['id', 'folio', 'nombre']);
    }

    public function siguienteFolio(): string
    {
        $anio = now()->format('Y');
        $prefijo = 'PRC-'.$anio.'-';
        $ultimo = ComprasProyecto::query()
            ->where('folio', 'like', $prefijo.'%')
            ->orderByDesc('id')
            ->value('folio');

        $n = 1;
        if ($ultimo && preg_match('/(\d+)$/', $ultimo, $m)) {
            $n = ((int) $m[1]) + 1;
        }

        return $prefijo.str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Normaliza proyecto_id desde request (vacío => null).
     */
    public function resolverProyectoId($valor): ?int
    {
        $id = (int) $valor;
        if ($id < 1 || ! Schema::hasTable('tbl_compras_proyectos')) {
            return null;
        }

        $existe = ComprasProyecto::query()->where('id', $id)->exists();

        return $existe ? $id : null;
    }

    /**
     * @return array{requisiciones:int,licitaciones:int,ordenes:int,monto_oc:float}
     */
    public function contadores(int $proyectoId): array
    {
        $reqs = Schema::hasColumn('tbl_requisiciones', 'proyecto_id')
            ? (int) DB::table('tbl_requisiciones')->where('proyecto_id', $proyectoId)->count()
            : 0;
        $lics = Schema::hasColumn('tbllicitacion_enc', 'proyecto_id')
            ? (int) DB::table('tbllicitacion_enc')->where('proyecto_id', $proyectoId)->count()
            : 0;
        $ocs = Schema::hasColumn('tblordencompra_enc', 'proyecto_id')
            ? (int) DB::table('tblordencompra_enc')->where('proyecto_id', $proyectoId)->count()
            : 0;

        $monto = 0.0;
        if (Schema::hasColumn('tblordencompra_enc', 'proyecto_id') && Schema::hasTable('tblordencompra_det')) {
            $monto = (float) DB::table('tblordencompra_det as d')
                ->join('tblordencompra_enc as e', 'e.id', '=', 'd.orden_compra_id')
                ->where('e.proyecto_id', $proyectoId)
                ->selectRaw('COALESCE(SUM(d.cantidad * d.costo), 0) as total')
                ->value('total');
        }

        return [
            'requisiciones' => $reqs,
            'licitaciones' => $lics,
            'ordenes' => $ocs,
            'monto_oc' => $monto,
        ];
    }

    /**
     * Expediente completo para la ficha del proyecto.
     *
     * @return array{contadores:array,requisiciones:Collection,licitaciones:Collection,ordenes:Collection}
     */
    public function expediente(int $proyectoId): array
    {
        $requisiciones = collect();
        if (Schema::hasColumn('tbl_requisiciones', 'proyecto_id')) {
            $requisiciones = DB::table('tbl_requisiciones')
                ->where('proyecto_id', $proyectoId)
                ->orderByDesc('id')
                ->get(['id', 'folio', 'estado', 'fecha_solicitud', 'fecha_requerida', 'prioridad', 'departamento']);
        }

        $licitaciones = collect();
        if (Schema::hasColumn('tbllicitacion_enc', 'proyecto_id')) {
            $licitaciones = DB::table('tbllicitacion_enc')
                ->where('proyecto_id', $proyectoId)
                ->orderByDesc('id')
                ->get(['id', 'folio', 'nombre', 'estado', 'fecha_creacion', 'fecha_limite']);
        }

        $ordenes = collect();
        if (Schema::hasColumn('tblordencompra_enc', 'proyecto_id')) {
            $ordenes = DB::table('tblordencompra_enc as e')
                ->leftJoin('tblprovedores as p', 'p.id', '=', 'e.proveedor_id')
                ->leftJoin(DB::raw('(SELECT orden_compra_id, SUM(cantidad * costo) AS monto FROM tblordencompra_det GROUP BY orden_compra_id) d'), 'd.orden_compra_id', '=', 'e.id')
                ->where('e.proyecto_id', $proyectoId)
                ->orderByDesc('e.id')
                ->get([
                    'e.id',
                    'e.folio',
                    'e.nombre',
                    'e.estado',
                    'e.fecha_creacion',
                    'e.fecha_limite',
                    'p.nombre as proveedor',
                    DB::raw('COALESCE(d.monto, 0) as monto'),
                ]);
        }

        return [
            'contadores' => $this->contadores($proyectoId),
            'requisiciones' => $requisiciones,
            'licitaciones' => $licitaciones,
            'ordenes' => $ordenes,
        ];
    }
}
