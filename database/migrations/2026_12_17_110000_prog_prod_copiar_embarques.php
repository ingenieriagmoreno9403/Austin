<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tbl_prog_prod_programas') && ! Schema::hasColumn('tbl_prog_prod_programas', 'embarque_origen_id')) {
            Schema::table('tbl_prog_prod_programas', function (Blueprint $table) {
                $table->unsignedBigInteger('embarque_origen_id')->nullable()->after('usuario_id');
            });
        }

        if (Schema::hasTable('tbl_prog_prod_filas')) {
            Schema::table('tbl_prog_prod_filas', function (Blueprint $table) {
                if (! Schema::hasColumn('tbl_prog_prod_filas', 'embarque_fila_id')) {
                    $table->unsignedBigInteger('embarque_fila_id')->nullable()->after('programa_id');
                }
                if (! Schema::hasColumn('tbl_prog_prod_filas', 'empresa')) {
                    $table->string('empresa', 40)->nullable()->after('embarque_fila_id');
                }
                if (! Schema::hasColumn('tbl_prog_prod_filas', 'cliente_codigo')) {
                    $table->string('cliente_codigo', 40)->nullable()->after('empresa');
                }
                if (! Schema::hasColumn('tbl_prog_prod_filas', 'referencia')) {
                    $table->string('referencia', 160)->nullable()->after('fecha_embarque');
                }
                if (! Schema::hasColumn('tbl_prog_prod_filas', 'paga_flete_custodia')) {
                    $table->string('paga_flete_custodia', 100)->nullable()->after('referencia');
                }
                if (! Schema::hasColumn('tbl_prog_prod_filas', 'comentarios')) {
                    $table->text('comentarios')->nullable()->after('paga_flete_custodia');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tbl_prog_prod_programas') && Schema::hasColumn('tbl_prog_prod_programas', 'embarque_origen_id')) {
            Schema::table('tbl_prog_prod_programas', function (Blueprint $table) {
                $table->dropColumn('embarque_origen_id');
            });
        }

        if (Schema::hasTable('tbl_prog_prod_filas')) {
            Schema::table('tbl_prog_prod_filas', function (Blueprint $table) {
                $cols = array_values(array_filter([
                    Schema::hasColumn('tbl_prog_prod_filas', 'embarque_fila_id') ? 'embarque_fila_id' : null,
                    Schema::hasColumn('tbl_prog_prod_filas', 'empresa') ? 'empresa' : null,
                    Schema::hasColumn('tbl_prog_prod_filas', 'cliente_codigo') ? 'cliente_codigo' : null,
                    Schema::hasColumn('tbl_prog_prod_filas', 'referencia') ? 'referencia' : null,
                    Schema::hasColumn('tbl_prog_prod_filas', 'paga_flete_custodia') ? 'paga_flete_custodia' : null,
                    Schema::hasColumn('tbl_prog_prod_filas', 'comentarios') ? 'comentarios' : null,
                ]));
                if ($cols) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
