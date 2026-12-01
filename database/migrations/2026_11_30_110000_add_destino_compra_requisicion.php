<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tbl_requisiciones') && ! Schema::hasColumn('tbl_requisiciones', 'destino_compra')) {
            DB::statement("ALTER TABLE `tbl_requisiciones` ADD `destino_compra` VARCHAR(30) NULL AFTER `estado`");
        }

        if (Schema::hasTable('tblordencompra_enc') && ! Schema::hasColumn('tblordencompra_enc', 'referencia_requisicion_id')) {
            DB::statement('ALTER TABLE `tblordencompra_enc` ADD `referencia_requisicion_id` BIGINT UNSIGNED NULL AFTER `referencia_licitacion_id`');
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tbl_requisiciones') && Schema::hasColumn('tbl_requisiciones', 'destino_compra')) {
            DB::statement('ALTER TABLE `tbl_requisiciones` DROP COLUMN `destino_compra`');
        }
        if (Schema::hasTable('tblordencompra_enc') && Schema::hasColumn('tblordencompra_enc', 'referencia_requisicion_id')) {
            DB::statement('ALTER TABLE `tblordencompra_enc` DROP COLUMN `referencia_requisicion_id`');
        }
    }
};
