<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const DEPT_COMPRAS = 10;
    private const DESCRIPCION = 'compras/reportes';
    private const ACCION = 'ver_compras_reportes';

    public function up(): void
    {
        $now = now();

        $vistaId = DB::table('tblvistas')->where('descripcion', self::DESCRIPCION)->value('id');
        if ($vistaId) {
            DB::table('tblvistas')->where('id', $vistaId)->update([
                'nombre' => 'Reportes de compras',
                'iddepartamento' => self::DEPT_COMPRAS,
                'orden' => 8,
                'estado' => 1,
                'updated_at' => $now,
            ]);
            $vistaId = (int) $vistaId;
        } else {
            $vistaId = (int) DB::table('tblvistas')->insertGetId([
                'nombre' => 'Reportes de compras',
                'descripcion' => self::DESCRIPCION,
                'iddepartamento' => self::DEPT_COMPRAS,
                'orden' => 8,
                'estado' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $accionId = DB::table('tblacciones')->where('nombre_accion', self::ACCION)->value('id');
        if (! $accionId) {
            $accion = [
                'nombre_accion' => self::ACCION,
                'descripcion_accion' => 'Ver reportes y KPIs de compras',
                'idvista' => $vistaId,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            if (Schema::hasColumn('tblacciones', 'created_by')) {
                $accion['created_by'] = 'migration';
            }
            $accionId = (int) DB::table('tblacciones')->insertGetId($accion);
        } else {
            DB::table('tblacciones')->where('id', $accionId)->update([
                'idvista' => $vistaId,
                'descripcion_accion' => 'Ver reportes y KPIs de compras',
                'updated_at' => $now,
            ]);
            $accionId = (int) $accionId;
        }

        // Perfiles que ya ven OC, historial o no existencias
        $perfiles = [1];
        $accionesFuente = DB::table('tblacciones')
            ->whereIn('nombre_accion', [
                'ver_historial_compras_proveedor',
                'ver_reporte_no_existencias',
            ])
            ->pluck('id');

        $vistaOc = DB::table('tblvistas')->where('descripcion', 'OrdenCompras')->value('id');
        if ($vistaOc) {
            $accionesFuente = $accionesFuente->merge(
                DB::table('tblacciones')->where('idvista', $vistaOc)->pluck('id')
            );
        }

        if ($accionesFuente->isNotEmpty()) {
            $extra = DB::table('tblperfil_acciones')
                ->whereIn('idaccion', $accionesFuente->unique()->values())
                ->distinct()
                ->pluck('idperfil')
                ->map(fn ($id) => (int) $id)
                ->all();
            $perfiles = array_values(array_unique(array_merge($perfiles, $extra)));
        }

        foreach ($perfiles as $idPerfil) {
            if (! DB::table('tblperfiles')->where('id', $idPerfil)->exists()) {
                continue;
            }
            $ya = DB::table('tblperfil_acciones')
                ->where('idperfil', $idPerfil)
                ->where('idaccion', $accionId)
                ->exists();
            if ($ya) {
                continue;
            }
            $row = [
                'idperfil' => $idPerfil,
                'idaccion' => $accionId,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            if (Schema::hasColumn('tblperfil_acciones', 'created_by')) {
                $row['created_by'] = 'migration';
            }
            DB::table('tblperfil_acciones')->insert($row);
        }
    }

    public function down(): void
    {
        $accionId = DB::table('tblacciones')->where('nombre_accion', self::ACCION)->value('id');
        if ($accionId) {
            DB::table('tblperfil_acciones')->where('idaccion', $accionId)->delete();
            DB::table('tblacciones')->where('id', $accionId)->delete();
        }
        DB::table('tblvistas')->where('descripcion', self::DESCRIPCION)->delete();
    }
};
