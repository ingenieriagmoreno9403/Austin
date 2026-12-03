<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tblproveedores_atencion', function (Blueprint $table) {
            if (!Schema::hasColumn('tblproveedores_atencion', 'telefono')) {
                $table->string('telefono', 20)->nullable()->after('puesto');
            }
            if (!Schema::hasColumn('tblproveedores_atencion', 'correo')) {
                $table->string('correo', 150)->nullable()->after('telefono');
            }
            if (!Schema::hasColumn('tblproveedores_atencion', 'estado')) {
                $table->char('estado', 1)->default('A')->after('correo')->comment('A=Activo, I=Inactivo');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tblproveedores_atencion', function (Blueprint $table) {
            if (Schema::hasColumn('tblproveedores_atencion', 'estado')) {
                $table->dropColumn('estado');
            }
            if (Schema::hasColumn('tblproveedores_atencion', 'correo')) {
                $table->dropColumn('correo');
            }
            if (Schema::hasColumn('tblproveedores_atencion', 'telefono')) {
                $table->dropColumn('telefono');
            }
        });
    }
};
