<?php

use App\Support\VagonColumnas;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tbl_vagones') && ! Schema::hasColumn('tbl_vagones', 'campos_manuales')) {
            Schema::table('tbl_vagones', function (Blueprint $table) {
                $table->json('campos_manuales')->nullable()->after('contenido_hash');
            });
        }

        if (! Schema::hasTable(VagonColumnas::TABLA)) {
            Schema::create(VagonColumnas::TABLA, function (Blueprint $table) {
                $table->id();
                $table->string('clave', 60)->unique();
                $table->string('etiqueta', 80)->nullable();
                $table->boolean('visible')->default(true);
                $table->boolean('editable')->default(false);
                $table->unsignedInteger('orden')->default(0);
                $table->timestamps();
            });
        }

        $now = now();
        $orden = 0;
        foreach (VagonColumnas::definiciones() as $clave => $d) {
            $existe = DB::table(VagonColumnas::TABLA)->where('clave', $clave)->exists();
            if (! $existe) {
                DB::table(VagonColumnas::TABLA)->insert([
                    'clave' => $clave,
                    'etiqueta' => null,
                    'visible' => $d['visible'] ? 1 : 0,
                    'editable' => $d['editable'] ? 1 : 0,
                    'orden' => $orden,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            $orden++;
        }
    }

    public function down(): void
    {
        Schema::dropIfExists(VagonColumnas::TABLA);

        if (Schema::hasTable('tbl_vagones') && Schema::hasColumn('tbl_vagones', 'campos_manuales')) {
            Schema::table('tbl_vagones', function (Blueprint $table) {
                $table->dropColumn('campos_manuales');
            });
        }
    }
};
