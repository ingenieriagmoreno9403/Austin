<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddFechaDescargaVagones extends Migration
{
    public function up()
    {
        if (Schema::hasTable('tbl_vagones') && ! Schema::hasColumn('tbl_vagones', 'fecha_descarga')) {
            Schema::table('tbl_vagones', function (Blueprint $table) {
                $table->dateTime('fecha_descarga')->nullable()->after('fecha_situado');
            });
        }

        if (Schema::hasTable('tbl_vagones_columnas')) {
            $exists = DB::table('tbl_vagones_columnas')->where('clave', 'fecha_descarga')->exists();
            if (! $exists) {
                $orden = (int) DB::table('tbl_vagones_columnas')->where('clave', 'fecha_situado')->value('orden');
                if ($orden <= 0) {
                    $orden = (int) DB::table('tbl_vagones_columnas')->max('orden');
                }
                $now = now();
                DB::table('tbl_vagones_columnas')->insert([
                    'clave' => 'fecha_descarga',
                    'etiqueta' => null,
                    'visible' => 1,
                    'editable' => 1,
                    'orden' => $orden + 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                DB::table('tbl_vagones_columnas')
                    ->where('clave', 'fecha_descarga')
                    ->update([
                        'visible' => 1,
                        'editable' => 1,
                        'updated_at' => now(),
                    ]);
            }
        }
    }

    public function down()
    {
        if (Schema::hasTable('tbl_vagones_columnas')) {
            DB::table('tbl_vagones_columnas')->where('clave', 'fecha_descarga')->delete();
        }

        if (Schema::hasTable('tbl_vagones') && Schema::hasColumn('tbl_vagones', 'fecha_descarga')) {
            Schema::table('tbl_vagones', function (Blueprint $table) {
                $table->dropColumn('fecha_descarga');
            });
        }
    }
}
