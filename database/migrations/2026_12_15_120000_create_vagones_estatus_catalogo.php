<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateVagonesEstatusCatalogo extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('tbl_vagones_estatus')) {
            Schema::create('tbl_vagones_estatus', function (Blueprint $table) {
                $table->id();
                $table->string('nombre', 80)->unique();
                $table->string('clase', 40)->default('vg-est-neutro');
                $table->boolean('activo')->default(true);
                $table->unsignedInteger('orden')->default(0);
                $table->timestamps();
            });
        }

        $defaults = [
            ['nombre' => 'En Tránsito', 'clase' => 'vg-est-transito', 'orden' => 1],
            ['nombre' => 'Llegada al destino final', 'clase' => 'vg-est-llegada', 'orden' => 2],
            ['nombre' => 'LLEGADA DESTINO FINAL', 'clase' => 'vg-est-llegada', 'orden' => 3],
            ['nombre' => 'Viaje Completo', 'clase' => 'vg-est-completo', 'orden' => 4],
            ['nombre' => 'Demorado', 'clase' => 'vg-est-alerta', 'orden' => 5],
            ['nombre' => 'Detenido', 'clase' => 'vg-est-alerta', 'orden' => 6],
        ];

        $now = now();
        foreach ($defaults as $d) {
            $exists = DB::table('tbl_vagones_estatus')->where('nombre', $d['nombre'])->exists();
            if (! $exists) {
                DB::table('tbl_vagones_estatus')->insert([
                    'nombre' => $d['nombre'],
                    'clase' => $d['clase'],
                    'activo' => 1,
                    'orden' => $d['orden'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // Trae los que ya existan en vagones y no estén en el catálogo
        if (Schema::hasTable('tbl_vagones')) {
            $existentes = DB::table('tbl_vagones')
                ->whereNotNull('estatus_viaje')
                ->where('estatus_viaje', '!=', '')
                ->distinct()
                ->pluck('estatus_viaje');
            $orden = (int) DB::table('tbl_vagones_estatus')->max('orden') + 1;
            foreach ($existentes as $nombre) {
                $nombre = trim((string) $nombre);
                if ($nombre === '') {
                    continue;
                }
                if (DB::table('tbl_vagones_estatus')->where('nombre', $nombre)->exists()) {
                    continue;
                }
                DB::table('tbl_vagones_estatus')->insert([
                    'nombre' => $nombre,
                    'clase' => $this->inferirClase($nombre),
                    'activo' => 1,
                    'orden' => $orden++,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    private function inferirClase(string $nombre): string
    {
        $v = mb_strtolower($nombre);
        if (str_contains($v, 'tránsito') || str_contains($v, 'transito')) {
            return 'vg-est-transito';
        }
        if (str_contains($v, 'llegada')) {
            return 'vg-est-llegada';
        }
        if (str_contains($v, 'completo')) {
            return 'vg-est-completo';
        }
        if (str_contains($v, 'demor') || str_contains($v, 'retras') || str_contains($v, 'excep') || str_contains($v, 'deten')) {
            return 'vg-est-alerta';
        }

        return 'vg-est-neutro';
    }

    public function down()
    {
        Schema::dropIfExists('tbl_vagones_estatus');
    }
}
