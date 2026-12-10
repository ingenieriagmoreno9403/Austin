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

        if (! Schema::hasTable('tbl_prog_productos')) {
            Schema::create('tbl_prog_productos', function (Blueprint $table) {
                $table->id();
                $table->string('nombre', 120)->unique();
                $table->unsignedInteger('orden')->default(0);
                $table->boolean('activo')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('tbl_prog_producto_tipos')) {
            Schema::create('tbl_prog_producto_tipos', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('producto_id');
                $table->string('nombre', 120);
                $table->unsignedInteger('orden')->default(0);
                $table->boolean('activo')->default(true);
                $table->timestamps();

                $table->foreign('producto_id')->references('id')->on('tbl_prog_productos')->onDelete('cascade');
                $table->unique(['producto_id', 'nombre']);
            });
        }

        if (! Schema::hasTable('tbl_prog_embarques')) {
            Schema::create('tbl_prog_embarques', function (Blueprint $table) {
                $table->id();
                $table->string('nombre', 160);
                $table->unsignedTinyInteger('mes')->nullable();
                $table->unsignedSmallInteger('anio')->nullable();
                $table->string('tipo_hoja', 30)->default('EXPLOSIVO');
                $table->unsignedBigInteger('usuario_id')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('tbl_prog_embarque_columnas')) {
            Schema::create('tbl_prog_embarque_columnas', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('programa_id');
                $table->unsignedBigInteger('producto_id');
                $table->unsignedBigInteger('producto_tipo_id')->nullable();
                $table->unsignedInteger('orden')->default(0);
                $table->timestamps();

                $table->foreign('programa_id')->references('id')->on('tbl_prog_embarques')->onDelete('cascade');
                $table->foreign('producto_id')->references('id')->on('tbl_prog_productos')->onDelete('cascade');
                $table->foreign('producto_tipo_id')->references('id')->on('tbl_prog_producto_tipos')->onDelete('cascade');
                $table->index(['programa_id', 'orden']);
            });
        }

        if (! Schema::hasTable('tbl_prog_embarque_filas')) {
            Schema::create('tbl_prog_embarque_filas', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('programa_id');
                $table->string('empresa', 40)->nullable();
                $table->string('cliente_codigo', 40)->nullable();
                $table->string('cliente_nombre', 180);
                $table->string('referencia', 160)->nullable();
                $table->date('fecha_embarque')->nullable();
                $table->string('paga_flete_custodia', 100)->nullable();
                $table->text('comentarios')->nullable();
                $table->unsignedInteger('orden')->default(0);
                $table->timestamps();

                $table->foreign('programa_id')->references('id')->on('tbl_prog_embarques')->onDelete('cascade');
                $table->index(['programa_id', 'fecha_embarque']);
            });
        }

        if (! Schema::hasTable('tbl_prog_embarque_cantidades')) {
            Schema::create('tbl_prog_embarque_cantidades', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('fila_id');
                $table->unsignedBigInteger('columna_id');
                $table->decimal('cantidad', 14, 2)->nullable();
                $table->timestamps();

                $table->foreign('fila_id')->references('id')->on('tbl_prog_embarque_filas')->onDelete('cascade');
                $table->foreign('columna_id')->references('id')->on('tbl_prog_embarque_columnas')->onDelete('cascade');
                $table->unique(['fila_id', 'columna_id']);
            });
        }

        $this->seedCatalogoExplosivos($now);
        $this->seedVista($now);
    }

    private function seedCatalogoExplosivos($now): void
    {
        $catalogo = [
            'SMD' => [],
            'AUSTINITE 15' => [],
            'AUSTINITE BD' => [],
            'HYDROMITE' => [
                '8" X 24', '6x24', '5 X 24', '4 X 24', '4 X 16', '3X16', '2X16', '2 1/2x16', '2 1/2x24',
            ],
            'EMULEX 1' => [
                '1 x 8', '1 x 16', '1 x 39', 'Emuline 1x39',
                '1 1/4 X 8', '1 1/4 X 16', '1 1/4 X 16 EMULINE', '1 1/4 X 39',
                '1 1/2 X 16 EMULINE', '1 1/2 X 8', '1 1/2 X 12', '1 1/2 X 16', '1 1/2 X 39', '1 1/2 X 39 CONT',
                '1 3/4 X 16', '1 3/8 x 37',
                '2X16 EMULINE', '2 X 16', '2 1/2x16', '2 X 8', '2 x 39', '2 1/2x16 EMULINE',
                '3 X 8', '3 X 16', '3 1/2 X 35',
                '4X8', '4 x 16', '4 x 24', '5 x 24',
            ],
            'EMULEX C CONTINUO' => ['1X16', '1X39'],
            'EMULEX C' => ['1 x 39'],
            'HYDROX S' => [],
            'HYDROX U' => [],
            'NITRATO DE AMONIO (KG)' => [],
            'MECHA (cajas)' => ['1000 MTS'],
            'CORDON DETONANTE' => ['3PE 800', '5PE700M', '10PE-500'],
            'MECHA ENSAMBLADA' => ['1.5', '2.0', '2.5', '3.0', '3.5', '4.0', '4.5'],
            'CAJAS' => [],
        ];

        $ordenProd = 1;
        foreach ($catalogo as $nombre => $tipos) {
            $prodId = DB::table('tbl_prog_productos')->where('nombre', $nombre)->value('id');
            if (! $prodId) {
                $prodId = (int) DB::table('tbl_prog_productos')->insertGetId([
                    'nombre' => $nombre,
                    'orden' => $ordenProd,
                    'activo' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            $ordenProd++;

            $ordenTipo = 1;
            foreach ($tipos as $tipoNombre) {
                $exists = DB::table('tbl_prog_producto_tipos')
                    ->where('producto_id', $prodId)
                    ->where('nombre', $tipoNombre)
                    ->exists();
                if (! $exists) {
                    DB::table('tbl_prog_producto_tipos')->insert([
                        'producto_id' => $prodId,
                        'nombre' => $tipoNombre,
                        'orden' => $ordenTipo,
                        'activo' => 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
                $ordenTipo++;
            }
        }
    }

    private function seedVista($now): void
    {
        $vistaId = DB::table('tblvistas')->where('descripcion', 'programacion-embarques')->value('id');
        if ($vistaId) {
            DB::table('tblvistas')->where('id', $vistaId)->update([
                'nombre' => 'Programación de embarques',
                'iddepartamento' => self::DEPT,
                'orden' => 6,
                'estado' => 1,
                'updated_at' => $now,
            ]);
            $vistaId = (int) $vistaId;
        } else {
            $vistaId = (int) DB::table('tblvistas')->insertGetId([
                'nombre' => 'Programación de embarques',
                'descripcion' => 'programacion-embarques',
                'iddepartamento' => self::DEPT,
                'orden' => 6,
                'estado' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $accionId = DB::table('tblacciones')->where('nombre_accion', 'ver_programacion_embarques')->value('id');
        if (! $accionId) {
            $row = [
                'nombre_accion' => 'ver_programacion_embarques',
                'descripcion_accion' => 'Ver programación de embarques de Dinamita',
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
        $fuente = DB::table('tblacciones')->where('nombre_accion', 'ver_logistica_vagones')->value('id');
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
        $accionId = DB::table('tblacciones')->where('nombre_accion', 'ver_programacion_embarques')->value('id');
        if ($accionId) {
            DB::table('tblperfil_acciones')->where('idaccion', $accionId)->delete();
            DB::table('tblacciones')->where('id', $accionId)->delete();
        }
        DB::table('tblvistas')->where('descripcion', 'programacion-embarques')->delete();
        Schema::dropIfExists('tbl_prog_embarque_cantidades');
        Schema::dropIfExists('tbl_prog_embarque_filas');
        Schema::dropIfExists('tbl_prog_embarque_columnas');
        Schema::dropIfExists('tbl_prog_embarques');
        Schema::dropIfExists('tbl_prog_producto_tipos');
        Schema::dropIfExists('tbl_prog_productos');
    }
};
