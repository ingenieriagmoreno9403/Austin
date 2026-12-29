<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tbl_ansol_config')) {
            Schema::create('tbl_ansol_config', function (Blueprint $table) {
                $table->id();
                $table->date('fecha_inicio')->nullable();
                $table->decimal('inventario_planta', 14, 3)->default(0);
                $table->decimal('factor_smd', 8, 3)->default(22.1);
                $table->decimal('factor_empacado', 8, 3)->default(17.8);
                $table->decimal('factor_bulk', 8, 3)->default(0.87);
                $table->decimal('bodega', 14, 3)->default(0);
                $table->decimal('tanques', 14, 3)->default(0);
                $table->decimal('fcst_diario', 14, 3)->nullable();
                $table->timestamps();
            });
        }

        if (! DB::table('tbl_ansol_config')->exists()) {
            DB::table('tbl_ansol_config')->insert([
                'fecha_inicio' => null,
                'inventario_planta' => 0,
                'factor_smd' => 22.1,
                'factor_empacado' => 17.8,
                'factor_bulk' => 0.87,
                'bodega' => 0,
                'tanques' => 0,
                'fcst_diario' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_ansol_config');
    }
};
