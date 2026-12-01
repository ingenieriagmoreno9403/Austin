<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tbllicitacion_proveedor')) {
            return;
        }

        if (! Schema::hasColumn('tbllicitacion_proveedor', 'condiciones_rechazadas')) {
            DB::statement('ALTER TABLE `tbllicitacion_proveedor` ADD `condiciones_rechazadas` TINYINT(1) NOT NULL DEFAULT 0 AFTER `condiciones_aceptadas_at`');
        }
        if (! Schema::hasColumn('tbllicitacion_proveedor', 'condiciones_rechazo_motivo')) {
            DB::statement('ALTER TABLE `tbllicitacion_proveedor` ADD `condiciones_rechazo_motivo` TEXT NULL AFTER `condiciones_rechazadas`');
        }
        if (! Schema::hasColumn('tbllicitacion_proveedor', 'condiciones_rechazadas_at')) {
            DB::statement('ALTER TABLE `tbllicitacion_proveedor` ADD `condiciones_rechazadas_at` TIMESTAMP NULL AFTER `condiciones_rechazo_motivo`');
        }
    }

    public function down(): void
    {
        foreach (['condiciones_rechazadas_at', 'condiciones_rechazo_motivo', 'condiciones_rechazadas'] as $col) {
            if (Schema::hasTable('tbllicitacion_proveedor') && Schema::hasColumn('tbllicitacion_proveedor', $col)) {
                DB::statement("ALTER TABLE `tbllicitacion_proveedor` DROP COLUMN `{$col}`");
            }
        }
    }
};
