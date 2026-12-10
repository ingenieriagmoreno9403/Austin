<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Pedidos / logística (misma familia que Logística de pedidos). */
    private const DEPT = 25;

    public function up(): void
    {
        $now = now();

        if (! Schema::hasTable('tbl_vagones_importaciones')) {
            Schema::create('tbl_vagones_importaciones', function (Blueprint $table) {
                $table->id();
                $table->string('archivo_nombre', 255);
                $table->string('archivo_hash', 64)->nullable();
                $table->unsignedInteger('filas_leidas')->default(0);
                $table->unsignedInteger('insertados')->default(0);
                $table->unsignedInteger('actualizados')->default(0);
                $table->unsignedInteger('sin_cambio')->default(0);
                $table->unsignedInteger('errores')->default(0);
                $table->text('detalle_errores')->nullable();
                $table->unsignedBigInteger('usuario_id')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('tbl_vagones')) {
            Schema::create('tbl_vagones', function (Blueprint $table) {
                $table->id();
                $table->string('equipo', 40)->unique();
                $table->string('estacion', 80)->nullable();
                $table->string('via', 40)->nullable();
                $table->string('sec', 20)->nullable();
                $table->string('tipo_embarque', 80)->nullable();
                $table->string('entregar_a', 80)->nullable();
                $table->string('numero_guia', 40)->nullable();
                $table->string('numero_bol', 40)->nullable();
                $table->string('tipo_especifico_equipo', 40)->nullable();
                $table->string('tipo_generico_equipo', 40)->nullable();
                $table->string('tipo_especifico_equipo_2', 40)->nullable();
                $table->string('l_e', 10)->nullable();
                $table->string('producto', 120)->nullable();
                $table->string('grupo_producto', 80)->nullable();
                $table->string('ferrocarril_actual', 40)->nullable();
                $table->string('ultimo_movimiento', 40)->nullable();
                $table->string('estacion_ultimo_movimiento', 120)->nullable();
                $table->dateTime('fecha_ultimo_movimiento')->nullable();
                $table->dateTime('eta')->nullable();
                $table->dateTime('eti')->nullable();
                $table->string('estatus_viaje', 80)->nullable();
                $table->string('excepcion', 120)->nullable();
                $table->string('ferrocarril', 40)->nullable();
                $table->dateTime('dia_remitido')->nullable();
                $table->string('estacion_origen', 120)->nullable();
                $table->string('remitente', 160)->nullable();
                $table->string('estacion_destino', 120)->nullable();
                $table->string('consignatario', 160)->nullable();
                $table->string('ruta', 160)->nullable();
                $table->string('indicador_actividad', 20)->nullable();
                $table->string('disponible', 20)->nullable();
                $table->string('destino_en_linea', 80)->nullable();
                $table->string('estatus_situado', 40)->nullable();
                $table->dateTime('fecha_situado')->nullable();
                $table->string('longitud_carro', 40)->nullable();
                $table->decimal('ton_neta', 12, 2)->nullable();
                $table->decimal('peso_tara', 14, 2)->nullable();
                $table->decimal('peso_bruto', 14, 2)->nullable();
                $table->string('sobrepeso', 20)->nullable();
                $table->decimal('limite_carga', 14, 2)->nullable();
                $table->decimal('peso_total_carro', 14, 2)->nullable();
                $table->string('id_tren', 40)->nullable();
                $table->string('contenido_hash', 64)->nullable();
                $table->unsignedBigInteger('ultima_importacion_id')->nullable();
                $table->timestamp('ultima_actualizacion_at')->nullable();
                $table->timestamps();

                $table->index(['tipo_embarque']);
                $table->index(['estatus_viaje']);
                $table->index(['estacion']);
                $table->index(['fecha_ultimo_movimiento']);
            });
        }

        $this->seedVista(
            'Logística de vagones',
            'vagones',
            'ver_logistica_vagones',
            'Ver logística de vagones',
            5,
            $now
        );
    }

    private function seedVista(string $nombre, string $descripcion, string $accion, string $accionDesc, int $orden, $now): void
    {
        $vistaId = DB::table('tblvistas')->where('descripcion', $descripcion)->value('id');
        if ($vistaId) {
            DB::table('tblvistas')->where('id', $vistaId)->update([
                'nombre' => $nombre,
                'iddepartamento' => self::DEPT,
                'orden' => $orden,
                'estado' => 1,
                'updated_at' => $now,
            ]);
            $vistaId = (int) $vistaId;
        } else {
            $vistaId = (int) DB::table('tblvistas')->insertGetId([
                'nombre' => $nombre,
                'descripcion' => $descripcion,
                'iddepartamento' => self::DEPT,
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
                'descripcion_accion' => $accionDesc,
                'idvista' => $vistaId,
                'updated_at' => $now,
            ]);
        }

        $perfiles = [1];
        $fuente = DB::table('tblacciones')
            ->whereIn('nombre_accion', ['ver_logistica_pedidos', 'ver_compras_dashboard'])
            ->pluck('id');
        if ($fuente->isNotEmpty()) {
            $extra = DB::table('tblperfil_acciones')
                ->whereIn('idaccion', $fuente)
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
        $accionId = DB::table('tblacciones')->where('nombre_accion', 'ver_logistica_vagones')->value('id');
        if ($accionId) {
            DB::table('tblperfil_acciones')->where('idaccion', $accionId)->delete();
            DB::table('tblacciones')->where('id', $accionId)->delete();
        }
        DB::table('tblvistas')->where('descripcion', 'vagones')->delete();
        Schema::dropIfExists('tbl_vagones');
        Schema::dropIfExists('tbl_vagones_importaciones');
    }
};
