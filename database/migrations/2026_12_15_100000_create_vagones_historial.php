<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateVagonesHistorial extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('tbl_vagones_historial')) {
            Schema::create('tbl_vagones_historial', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('vagon_id')->index();
                $table->string('equipo', 40)->index();
                $table->string('origen', 20); // importacion | manual
                $table->unsignedBigInteger('importacion_id')->nullable()->index();
                $table->unsignedBigInteger('usuario_id')->nullable();
                $table->json('snapshot_anterior')->nullable();
                $table->json('cambios')->nullable();
                $table->boolean('cambio_estatus')->default(false)->index();
                $table->string('estatus_viaje_anterior', 80)->nullable();
                $table->string('estatus_viaje_nuevo', 80)->nullable();
                $table->string('tipo_embarque_anterior', 80)->nullable();
                $table->string('tipo_embarque_nuevo', 80)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('tbl_vagones_historial');
    }
}
