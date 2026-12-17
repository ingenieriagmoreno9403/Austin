<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const DEPT = 25;

    public function up(): void
    {
        $now = now();

        DB::table('tblvistas')->where('descripcion', 'programacion-embarques')->update([
            'nombre' => 'Embarques Ventas/Compras',
            'updated_at' => $now,
        ]);
        DB::table('tblacciones')->where('nombre_accion', 'ver_programacion_embarques')->update([
            'descripcion_accion' => 'Embarques ventas/compras',
            'updated_at' => $now,
        ]);

        if (! Schema::hasTable('tbl_prog_prod_programas')) {
            Schema::create('tbl_prog_prod_programas', function (Blueprint $table) {
                $table->id();
                $table->string('nombre', 160);
                $table->unsignedTinyInteger('mes')->nullable();
                $table->unsignedSmallInteger('anio')->nullable();
                $table->unsignedBigInteger('usuario_id')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('tbl_prog_prod_columnas')) {
            Schema::create('tbl_prog_prod_columnas', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('programa_id');
                $table->unsignedBigInteger('producto_id');
                $table->unsignedBigInteger('producto_tipo_id')->nullable();
                $table->unsignedInteger('orden')->default(0);
                $table->timestamps();

                $table->foreign('programa_id')->references('id')->on('tbl_prog_prod_programas')->onDelete('cascade');
                $table->foreign('producto_id')->references('id')->on('tbl_prog_productos')->onDelete('cascade');
                $table->foreign('producto_tipo_id')->references('id')->on('tbl_prog_producto_tipos')->onDelete('cascade');
                $table->index(['programa_id', 'orden']);
            });
        }

        if (! Schema::hasTable('tbl_prog_prod_filas')) {
            Schema::create('tbl_prog_prod_filas', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('programa_id');
                $table->string('cliente_nombre', 180);
                $table->date('fecha_embarque')->nullable();
                $table->string('pagador', 120)->nullable();
                $table->string('itinerario', 80)->nullable();
                $table->string('transportista', 160)->nullable();
                $table->text('instrucciones')->nullable();
                $table->text('notas')->nullable();
                $table->unsignedInteger('orden')->default(0);
                $table->timestamps();

                $table->foreign('programa_id')->references('id')->on('tbl_prog_prod_programas')->onDelete('cascade');
                $table->index(['programa_id', 'fecha_embarque']);
            });
        }

        if (! Schema::hasTable('tbl_prog_prod_cantidades')) {
            Schema::create('tbl_prog_prod_cantidades', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('fila_id');
                $table->unsignedBigInteger('columna_id');
                $table->decimal('cantidad', 14, 2)->nullable();
                $table->timestamps();

                $table->foreign('fila_id')->references('id')->on('tbl_prog_prod_filas')->onDelete('cascade');
                $table->foreign('columna_id')->references('id')->on('tbl_prog_prod_columnas')->onDelete('cascade');
                $table->unique(['fila_id', 'columna_id']);
            });
        }

        $this->seedVista($now);
    }

    private function seedVista($now): void
    {
        $vistaId = DB::table('tblvistas')->where('descripcion', 'programa-produccion')->value('id');
        if ($vistaId) {
            DB::table('tblvistas')->where('id', $vistaId)->update([
                'nombre' => 'Producción explosivos',
                'iddepartamento' => self::DEPT,
                'orden' => 7,
                'estado' => 1,
                'updated_at' => $now,
            ]);
            $vistaId = (int) $vistaId;
        } else {
            $vistaId = (int) DB::table('tblvistas')->insertGetId([
                'nombre' => 'Producción explosivos',
                'descripcion' => 'programa-produccion',
                'iddepartamento' => self::DEPT,
                'orden' => 7,
                'estado' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $accionId = DB::table('tblacciones')->where('nombre_accion', 'ver_programa_produccion')->value('id');
        if (! $accionId) {
            $row = [
                'nombre_accion' => 'ver_programa_produccion',
                'descripcion_accion' => 'Produccion explosivos',
                'idvista' => $vistaId,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            if (Schema::hasColumn('tblacciones', 'created_by')) {
                $row['created_by'] = 'migration';
            }
            $accionId = (int) DB::table('tblacciones')->insertGetId($row);
        }

        $perfiles = [1, 28];
        $fuente = DB::table('tblacciones')->where('nombre_accion', 'ver_programacion_embarques')->value('id');
        if ($fuente) {
            $extra = DB::table('tblperfil_acciones')
                ->where('idaccion', $fuente)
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
        Schema::dropIfExists('tbl_prog_prod_cantidades');
        Schema::dropIfExists('tbl_prog_prod_filas');
        Schema::dropIfExists('tbl_prog_prod_columnas');
        Schema::dropIfExists('tbl_prog_prod_programas');

        $accionId = DB::table('tblacciones')->where('nombre_accion', 'ver_programa_produccion')->value('id');
        if ($accionId) {
            DB::table('tblperfil_acciones')->where('idaccion', $accionId)->delete();
            DB::table('tblacciones')->where('id', $accionId)->delete();
        }
        DB::table('tblvistas')->where('descripcion', 'programa-produccion')->delete();

        DB::table('tblvistas')->where('descripcion', 'programacion-embarques')->update([
            'nombre' => 'Programación de embarques',
        ]);
    }
};
