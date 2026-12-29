<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tbl_anld_config')) {
            Schema::create('tbl_anld_config', function (Blueprint $table) {
                $table->id();
                $table->date('fecha_inicio')->nullable();
                $table->decimal('inventario_planta', 14, 3)->default(0);
                $table->decimal('factor_anfo', 8, 3)->default(23);
                $table->decimal('bodega', 14, 3)->default(0);
                $table->decimal('fuera_especificacion', 14, 3)->default(0);
                $table->decimal('fcst_diario', 14, 3)->nullable();
                $table->timestamps();
            });
        }

        if (! DB::table('tbl_anld_config')->exists()) {
            DB::table('tbl_anld_config')->insert([
                'fecha_inicio' => null,
                'inventario_planta' => 0,
                'factor_anfo' => 23,
                'bodega' => 0,
                'fuera_especificacion' => 0,
                'fcst_diario' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_anld_config');
    }
};
