<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const DEPT_COMPRAS = 10;

    public function up(): void
    {
        $now = now();

        if (! Schema::hasTable('tbl_compras_parametros')) {
            Schema::create('tbl_compras_parametros', function (Blueprint $table) {
                $table->id();
                $table->string('clave', 80)->unique();
                $table->text('valor')->nullable();
                $table->string('tipo', 20)->default('number'); // number|money|percent|integer
                $table->string('etiqueta', 160);
                $table->string('grupo', 60)->default('General');
                $table->string('ayuda', 255)->nullable();
                $table->unsignedInteger('orden')->default(0);
                $table->string('updated_by', 80)->nullable();
                $table->timestamps();
            });
        }

        $seeds = [
            ['clave' => 'meta_ahorro_anual', 'valor' => '3000000', 'tipo' => 'money', 'etiqueta' => 'Meta de ahorro duro anual (MXN)', 'grupo' => 'Metas', 'ayuda' => 'Meta anual contra la que se compara el ahorro duro del periodo.', 'orden' => 10],
            ['clave' => 'umbral_sum_ok', 'valor' => '70', 'tipo' => 'percent', 'etiqueta' => 'Gasto bajo gestión — OK (≥ %)', 'grupo' => 'Semaforos', 'ayuda' => null, 'orden' => 20],
            ['clave' => 'umbral_sum_warn', 'valor' => '50', 'tipo' => 'percent', 'etiqueta' => 'Gasto bajo gestión — Atención (≥ %)', 'grupo' => 'Semaforos', 'ayuda' => 'Debajo de Atención = Crítico.', 'orden' => 21],
            ['clave' => 'umbral_cobertura_ok', 'valor' => '60', 'tipo' => 'percent', 'etiqueta' => 'Cobertura contractual — OK (≥ %)', 'grupo' => 'Semaforos', 'ayuda' => null, 'orden' => 30],
            ['clave' => 'umbral_cobertura_warn', 'valor' => '40', 'tipo' => 'percent', 'etiqueta' => 'Cobertura contractual — Atención (≥ %)', 'grupo' => 'Semaforos', 'ayuda' => null, 'orden' => 31],
            ['clave' => 'umbral_lic_tiempo_ok', 'valor' => '80', 'tipo' => 'percent', 'etiqueta' => 'Licitaciones a tiempo — OK (≥ %)', 'grupo' => 'Semaforos', 'ayuda' => null, 'orden' => 40],
            ['clave' => 'umbral_lic_tiempo_warn', 'valor' => '60', 'tipo' => 'percent', 'etiqueta' => 'Licitaciones a tiempo — Atención (≥ %)', 'grupo' => 'Semaforos', 'ayuda' => null, 'orden' => 41],
            ['clave' => 'umbral_ahorro_meta_ok', 'valor' => '80', 'tipo' => 'percent', 'etiqueta' => 'Ahorro vs meta — OK (≥ %)', 'grupo' => 'Semaforos', 'ayuda' => null, 'orden' => 50],
            ['clave' => 'umbral_ahorro_meta_warn', 'valor' => '50', 'tipo' => 'percent', 'etiqueta' => 'Ahorro vs meta — Atención (≥ %)', 'grupo' => 'Semaforos', 'ayuda' => null, 'orden' => 51],
            ['clave' => 'umbral_ciclo_ok', 'valor' => '45', 'tipo' => 'integer', 'etiqueta' => 'Ciclo sourcing — OK (≤ días)', 'grupo' => 'Semaforos', 'ayuda' => null, 'orden' => 60],
            ['clave' => 'umbral_ciclo_warn', 'valor' => '75', 'tipo' => 'integer', 'etiqueta' => 'Ciclo sourcing — Atención (≤ días)', 'grupo' => 'Semaforos', 'ayuda' => null, 'orden' => 61],
            ['clave' => 'umbral_otif_ok', 'valor' => '90', 'tipo' => 'percent', 'etiqueta' => 'Entrega puntual — OK (≥ %)', 'grupo' => 'Semaforos', 'ayuda' => null, 'orden' => 70],
            ['clave' => 'umbral_otif_warn', 'valor' => '80', 'tipo' => 'percent', 'etiqueta' => 'Entrega puntual — Atención (≥ %)', 'grupo' => 'Semaforos', 'ayuda' => null, 'orden' => 71],
            ['clave' => 'dias_contrato_alerta', 'valor' => '30', 'tipo' => 'integer', 'etiqueta' => 'Días para alerta de contrato por vencer', 'grupo' => 'Alertas', 'ayuda' => 'Ventana previa al vencimiento para marcar “por vencer”.', 'orden' => 80],
            ['clave' => 'umbral_concentracion_warn', 'valor' => '40', 'tipo' => 'percent', 'etiqueta' => 'Concentración — Atención (≥ % top proveedor)', 'grupo' => 'Semaforos', 'ayuda' => null, 'orden' => 90],
            ['clave' => 'umbral_concentracion_bad', 'valor' => '55', 'tipo' => 'percent', 'etiqueta' => 'Concentración — Crítico (≥ % top proveedor)', 'grupo' => 'Semaforos', 'ayuda' => null, 'orden' => 91],
            ['clave' => 'polling_segundos', 'valor' => '20', 'tipo' => 'integer', 'etiqueta' => 'Actualización automática del dashboard (segundos)', 'grupo' => 'Alertas', 'ayuda' => 'Intervalo de refresco JSON del dashboard.', 'orden' => 100],
        ];

        foreach ($seeds as $row) {
            $exists = DB::table('tbl_compras_parametros')->where('clave', $row['clave'])->exists();
            if ($exists) {
                continue;
            }
            DB::table('tbl_compras_parametros')->insert(array_merge($row, [
                'created_at' => $now,
                'updated_at' => $now,
                'updated_by' => 'migration',
            ]));
        }

        $this->seedVista(
            'Dashboard',
            'compras/dashboard',
            'ver_compras_dashboard',
            'Ver dashboard ejecutivo de compras',
            0,
            $now
        );

        $this->seedVista(
            'Parámetros de compras',
            'compras/parametros',
            'ver_compras_parametros',
            'Administrar metas y umbrales de compras',
            9,
            $now
        );
    }

    private function seedVista(string $nombre, string $descripcion, string $accion, string $accionDesc, int $orden, $now): void
    {
        $vistaId = DB::table('tblvistas')->where('descripcion', $descripcion)->value('id');
        if ($vistaId) {
            DB::table('tblvistas')->where('id', $vistaId)->update([
                'nombre' => $nombre,
                'iddepartamento' => self::DEPT_COMPRAS,
                'orden' => $orden,
                'estado' => 1,
                'updated_at' => $now,
            ]);
            $vistaId = (int) $vistaId;
        } else {
            $vistaId = (int) DB::table('tblvistas')->insertGetId([
                'nombre' => $nombre,
                'descripcion' => $descripcion,
                'iddepartamento' => self::DEPT_COMPRAS,
                'orden' => $orden,
                'estado' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $accionId = DB::table('tblacciones')->where('nombre_accion', $accion)->value('id');
        if (! $accionId) {
            $row = [
                'nombre_accion' => $accion,
                'descripcion_accion' => $accionDesc,
                'idvista' => $vistaId,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            if (Schema::hasColumn('tblacciones', 'created_by')) {
                $row['created_by'] = 'migration';
            }
            $accionId = (int) DB::table('tblacciones')->insertGetId($row);
        } else {
            DB::table('tblacciones')->where('id', $accionId)->update([
                'idvista' => $vistaId,
                'descripcion_accion' => $accionDesc,
                'updated_at' => $now,
            ]);
            $accionId = (int) $accionId;
        }

        $perfiles = [1];
        $accionesFuente = DB::table('tblacciones')
            ->whereIn('nombre_accion', ['ver_compras_reportes', 'ver_historial_compras_proveedor', 'ver_reporte_no_existencias'])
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
        foreach (['ver_compras_dashboard', 'ver_compras_parametros'] as $accion) {
            $accionId = DB::table('tblacciones')->where('nombre_accion', $accion)->value('id');
            if ($accionId) {
                DB::table('tblperfil_acciones')->where('idaccion', $accionId)->delete();
                DB::table('tblacciones')->where('id', $accionId)->delete();
            }
        }
        DB::table('tblvistas')->whereIn('descripcion', ['compras/dashboard', 'compras/parametros'])->delete();
        Schema::dropIfExists('tbl_compras_parametros');
    }
};
