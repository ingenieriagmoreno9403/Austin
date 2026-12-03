<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const DEPT_COMPRAS = 10;

    public function up(): void
    {
        $now = now();

        if (! Schema::hasTable('tbl_compras_proyectos')) {
            Schema::create('tbl_compras_proyectos', function (Blueprint $table) {
                $table->id();
                $table->string('folio', 40)->unique();
                $table->string('nombre', 160);
                $table->text('descripcion')->nullable();
                $table->unsignedBigInteger('responsable_id')->nullable();
                $table->date('fecha_inicio')->nullable();
                $table->date('fecha_fin')->nullable();
                $table->char('estado', 1)->default('A'); // A=Activo I=Inactivo
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('tbl_requisiciones') && ! Schema::hasColumn('tbl_requisiciones', 'proyecto_id')) {
            Schema::table('tbl_requisiciones', function (Blueprint $table) {
                $table->unsignedBigInteger('proyecto_id')->nullable()->after('destino_compra');
            });
        }

        if (Schema::hasTable('tbllicitacion_enc') && ! Schema::hasColumn('tbllicitacion_enc', 'proyecto_id')) {
            Schema::table('tbllicitacion_enc', function (Blueprint $table) {
                $table->unsignedBigInteger('proyecto_id')->nullable()->after('requisicion_id');
            });
        }

        if (Schema::hasTable('tblordencompra_enc') && ! Schema::hasColumn('tblordencompra_enc', 'proyecto_id')) {
            Schema::table('tblordencompra_enc', function (Blueprint $table) {
                $table->unsignedBigInteger('proyecto_id')->nullable()->after('referencia_requisicion_id');
            });
        }

        $this->seedVista(
            'Proyectos de compra',
            'compras/proyectos',
            'ver_compras_proyectos',
            'Ver proyectos de compra',
            2,
            $now
        );
    }

    private function seedVista(string $nombre, string $descripcion, string $accion, string $accionDesc, int $orden, $now): void
    {
        $vistaId = DB::table('tblvistas')->where('descripcion', $descripcion)->value('id');
        if ($vistaId) {
            DB::table('tblvistas')->where('id', $vistaId)->update([
                'nombre' => $nombre,
                'iddepartamento' => self::DEPT_COMPRAS,
                'orden' => $orden,
                'estado' => 1,
                'updated_at' => $now,
            ]);
            $vistaId = (int) $vistaId;
        } else {
            $vistaId = (int) DB::table('tblvistas')->insertGetId([
                'nombre' => $nombre,
                'descripcion' => $descripcion,
                'iddepartamento' => self::DEPT_COMPRAS,
                'orden' => $orden,
                'estado' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $accionId = DB::table('tblacciones')->where('nombre_accion', $accion)->value('id');
        if (! $accionId) {
            $row = [
                'nombre_accion' => $accion,
                'descripcion_accion' => $accionDesc,
                'idvista' => $vistaId,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            if (Schema::hasColumn('tblacciones', 'created_by')) {
                $row['created_by'] = 'migration';
            }
            $accionId = (int) DB::table('tblacciones')->insertGetId($row);
        } else {
            DB::table('tblacciones')->where('id', $accionId)->update([
                'descripcion_accion' => $accionDesc,
                'idvista' => $vistaId,
                'updated_at' => $now,
            ]);
        }

        $perfiles = [1];
        $accionesFuente = DB::table('tblacciones')
            ->whereIn('nombre_accion', ['ver_compras_dashboard', 'ver_compras_reportes', 'ver_compras_parametros'])
            ->pluck('id');

        if ($accionesFuente->isNotEmpty()) {
            $extra = DB::table('tblperfil_acciones')
                ->whereIn('idaccion', $accionesFuente->unique()->values())
                ->distinct()
                ->pluck('idperfil')
                ->map(fn ($id) => (int) $id)
                ->all();
            $perfiles = array_values(array_unique(array_merge($perfiles, $extra)));
        }

        foreach ($perfiles as $idPerfil) {
            if (! DB::table('tblperfiles')->where('id', $idPerfil)->exists()) {
                continue;
            }
            $ya = DB::table('tblperfil_acciones')
                ->where('idperfil', $idPerfil)
                ->where('idaccion', $accionId)
                ->exists();
            if ($ya) {
                continue;
            }
            $row = [
                'idperfil' => $idPerfil,
                'idaccion' => $accionId,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            if (Schema::hasColumn('tblperfil_acciones', 'created_by')) {
                $row['created_by'] = 'migration';
            }
            DB::table('tblperfil_acciones')->insert($row);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tblordencompra_enc') && Schema::hasColumn('tblordencompra_enc', 'proyecto_id')) {
            Schema::table('tblordencompra_enc', function (Blueprint $table) {
                $table->dropColumn('proyecto_id');
            });
        }
        if (Schema::hasTable('tbllicitacion_enc') && Schema::hasColumn('tbllicitacion_enc', 'proyecto_id')) {
            Schema::table('tbllicitacion_enc', function (Blueprint $table) {
                $table->dropColumn('proyecto_id');
            });
        }
        if (Schema::hasTable('tbl_requisiciones') && Schema::hasColumn('tbl_requisiciones', 'proyecto_id')) {
            Schema::table('tbl_requisiciones', function (Blueprint $table) {
                $table->dropColumn('proyecto_id');
            });
        }

        Schema::dropIfExists('tbl_compras_proyectos');
    }
};
