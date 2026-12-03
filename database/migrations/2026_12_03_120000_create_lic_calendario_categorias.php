<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tbl_lic_calendario_categorias')) {
            Schema::create('tbl_lic_calendario_categorias', function (Blueprint $table) {
                $table->id();
                $table->string('codigo', 20);
                $table->string('nombre', 160);
                $table->unsignedBigInteger('padre_id')->nullable();
                $table->unsignedBigInteger('tipo_param_id')->nullable(); // vínculo opcional a tipo de parámetros
                $table->unsignedInteger('orden')->default(0);
                $table->boolean('activo')->default(true);
                $table->timestamps();
                $table->unique('codigo');
            });
        }

        if (! Schema::hasTable('tbl_lic_calendario_plan')) {
            Schema::create('tbl_lic_calendario_plan', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('categoria_id');
                $table->unsignedSmallInteger('anio');
                $table->unsignedTinyInteger('mes'); // 1-12
                $table->string('etiqueta', 120)->nullable();
                $table->unsignedBigInteger('licitacion_id')->nullable();
                $table->timestamps();
                $table->unique(['categoria_id', 'anio', 'mes', 'licitacion_id'], 'lic_cal_plan_unique');
            });
        }

        $now = now();
        $padreId = DB::table('tbl_lic_calendario_categorias')->where('codigo', '01')->value('id');
        if (! $padreId) {
            $padreId = (int) DB::table('tbl_lic_calendario_categorias')->insertGetId([
                'codigo' => '01',
                'nombre' => 'Materiales directos',
                'padre_id' => null,
                'tipo_param_id' => null,
                'orden' => 1,
                'activo' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $hijos = [
            ['codigo' => '01.1', 'nombre' => 'Estratégicos', 'tipo' => 1, 'orden' => 1],
            ['codigo' => '01.2', 'nombre' => 'Restringidos', 'tipo' => 2, 'orden' => 2],
            ['codigo' => '01.3', 'nombre' => 'Empaque y envases', 'tipo' => null, 'orden' => 3],
        ];

        foreach ($hijos as $h) {
            if (DB::table('tbl_lic_calendario_categorias')->where('codigo', $h['codigo'])->exists()) {
                continue;
            }
            DB::table('tbl_lic_calendario_categorias')->insert([
                'codigo' => $h['codigo'],
                'nombre' => $h['nombre'],
                'padre_id' => $padreId,
                'tipo_param_id' => $h['tipo'],
                'orden' => $h['orden'],
                'activo' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Planes ejemplo SOLO si no hay: meses planeados sin inventar licitaciones nuevas
        // Se dejan vacíos; los íconos salen de licitaciones reales ligadas por tipo_param_id.
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_lic_calendario_plan');
        Schema::dropIfExists('tbl_lic_calendario_categorias');
    }
};
