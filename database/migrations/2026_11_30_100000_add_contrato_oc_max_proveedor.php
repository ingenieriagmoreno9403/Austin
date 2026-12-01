<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tblprovedores')) {
            return;
        }

        if (! Schema::hasColumn('tblprovedores', 'contrato_oc_max')) {
            DB::statement('ALTER TABLE `tblprovedores` ADD `contrato_oc_max` INT NULL AFTER `contrato_valor`');
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tblprovedores') && Schema::hasColumn('tblprovedores', 'contrato_oc_max')) {
            DB::statement('ALTER TABLE `tblprovedores` DROP COLUMN `contrato_oc_max`');
        }
    }
};
