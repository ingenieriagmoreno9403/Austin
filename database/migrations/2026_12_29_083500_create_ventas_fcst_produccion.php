<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tbl_fcst_config')) {
            Schema::create('tbl_fcst_config', function (Blueprint $table) {
                $table->id();
                $table->date('fecha_inicio')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('tbl_fcst_lineas')) {
            Schema::create('tbl_fcst_lineas', function (Blueprint $table) {
                $table->id();
                $table->string('clave', 20)->unique();
                $table->string('nombre', 80);
                $table->decimal('capacidad', 12, 3)->default(0);
                $table->unsignedTinyInteger('turnos_activo')->default(1);
                $table->decimal('inventario_inicial', 14, 3)->default(0);
                $table->decimal('fcst_venta', 12, 3)->default(0);
                $table->string('unidad', 20);
                $table->unsignedTinyInteger('orden')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('tbl_fcst_dias')) {
            Schema::create('tbl_fcst_dias', function (Blueprint $table) {
                $table->id();
                $table->date('fecha');
                $table->string('linea', 20);
                $table->boolean('activado')->default(false);
                $table->unsignedTinyInteger('turnos')->nullable();
                $table->string('notas', 180)->nullable();
                $table->timestamps();
                $table->unique(['fecha', 'linea']);
            });
        }

        if (! DB::table('tbl_fcst_config')->exists()) {
            DB::table('tbl_fcst_config')->insert([
                'fecha_inicio' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $lineas = [
            ['smd', 'SMD SM01-01', 900, 3, 0, 0, 'Sacos', 1],
            ['anfo', 'ANFO AUSCA-001', 1080, 2, 0, 0, 'Sacos', 2],
            ['phe', 'PHE', 500, 1, 0, 0, 'Cajas', 3],
            ['bulk', 'BULK', 25, 1, 0, 0, 'Tons', 4],
            ['anld', 'ANLD', 0, 0, 0, 30, 'Tons', 5],
        ];

        foreach ($lineas as [$clave, $nombre, $capacidad, $turnos, $inventario, $fcst, $unidad, $orden]) {
            if (DB::table('tbl_fcst_lineas')->where('clave', $clave)->exists()) {
                continue;
            }
            DB::table('tbl_fcst_lineas')->insert([
                'clave' => $clave,
                'nombre' => $nombre,
                'capacidad' => $capacidad,
                'turnos_activo' => $turnos,
                'inventario_inicial' => $inventario,
                'fcst_venta' => $fcst,
                'unidad' => $unidad,
                'orden' => $orden,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_fcst_dias');
        Schema::dropIfExists('tbl_fcst_lineas');
        Schema::dropIfExists('tbl_fcst_config');
    }
};
