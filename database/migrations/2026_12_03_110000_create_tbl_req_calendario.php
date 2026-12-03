<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tbl_req_calendario')) {
            return;
        }

        Schema::create('tbl_req_calendario', function (Blueprint $table) {
            $table->id();
            $table->string('folio', 40)->nullable()->unique();
            $table->string('titulo', 180);
            $table->string('categoria', 120)->nullable();
            $table->unsignedBigInteger('lead_buyer_id')->nullable();
            $table->date('fecha_inicio_planeada');
            $table->date('fecha_requerida')->nullable();
            $table->string('estado', 30)->default('programada'); // programada|en_curso|completada|cancelada
            $table->unsignedBigInteger('requisicion_id')->nullable();
            $table->unsignedBigInteger('proveedor_preferido_id')->nullable();
            $table->text('notas')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['fecha_inicio_planeada']);
            $table->index(['estado']);
            $table->index(['requisicion_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_req_calendario');
    }
};
