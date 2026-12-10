<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tbl_prog_productos') && ! Schema::hasColumn('tbl_prog_productos', 'sap_item_code')) {
            Schema::table('tbl_prog_productos', function (Blueprint $table) {
                $table->string('sap_item_code', 80)->nullable()->after('nombre');
                $table->string('sap_item_name', 220)->nullable()->after('sap_item_code');
            });
        }

        if (Schema::hasTable('tbl_prog_producto_tipos') && ! Schema::hasColumn('tbl_prog_producto_tipos', 'sap_item_code')) {
            Schema::table('tbl_prog_producto_tipos', function (Blueprint $table) {
                $table->string('sap_item_code', 80)->nullable()->after('nombre');
                $table->string('sap_item_name', 220)->nullable()->after('sap_item_code');
            });
        }

        // Precargar códigos SAP de Austin encontrados en tbl_pv_producto_cliente_catalogo
        $prodSap = [
            'AUSTINITE 15' => ['AUSCA-001', 'AUSTINITE-15'],
            'HYDROX S' => ['HYXS01-01.2', 'Emulsión de Nitrato de Amonio'],
            'HYDROX U' => ['HYXU01-02', 'Emulsión de Nitrato de Amonio (Hydrox U)'],
            'NITRATO DE AMONIO (KG)' => ['PMP-02-002', 'NITRATO AMONIO COMPRADO'],
        ];

        foreach ($prodSap as $nombre => [$code, $sapName]) {
            DB::table('tbl_prog_productos')
                ->where('nombre', $nombre)
                ->whereNull('sap_item_code')
                ->update(['sap_item_code' => $code, 'sap_item_name' => $sapName]);
        }

        $tipoSap = [
            'HYDROMITE' => [
                '8" X 24' => ['HYMX03-06', 'HYDROMITE 3 8 X 24'],
                '5 X 24' => ['HYMX03-07', 'HYDROMITE 3 5 X 24'],
                '4 X 24' => ['HYMX03-04', 'HYDROMITE 3 4 X 24'],
                '4 X 16' => ['HYMX03-03', 'HYDROMITE 3 4 X 16'],
                '3X16' => ['HYMX03-01', 'HYDROMITE 3 3 X 16'],
                '2 1/2x16' => ['HYMX03-08', 'HYDROMITE 3 2 1/2 X 16'],
            ],
            'EMULEX 1' => [
                '1 x 8' => ['EMX01-01', 'EMULEX 1 1 X 8'],
                '1 x 16' => ['EMX01-02', 'EMULEX 1 1 X 16'],
                '1 x 39' => ['EMX01-03', 'EMULEX 1 1 X 39'],
                '1 1/4 X 16' => ['EMX01-05', 'EMULEX 1 1 1/4 X 16'],
                '1 1/4 X 39' => ['EMX01-06', 'EMULEX 1 1 1/4 X 39'],
                '1 1/2 X 8' => ['EMX01-07', 'EMULEX 1 1 1/2 X 8'],
                '1 1/2 X 16' => ['EMX01-09', 'EMULEX 1 1 1/2 X 16'],
                '1 1/2 X 39' => ['EMX01-10', 'EMULEX 1 1 1/2 X 39'],
                '1 3/8 x 37' => ['EMX01-28', 'EMULEX 1 1 3/8 X 37'],
                '2 X 8' => ['EMX01-11', 'EMULEX 1 2 X 8'],
                '2 X 16' => ['EMX01-12', 'EMULEX 1 2 X 16'],
                '2 1/2x16' => ['EMX01-25B', 'EMULEX 1 2 1/2 X 16 (917)'],
                '3 X 8' => ['EMX01-14', 'EMULEX 1 3 X 8'],
                '3 X 16' => ['EMX01-15', 'EMULEX 1 3 X 16'],
                '4X8' => ['EMX01-17', 'EMULEX 1 4 X 8'],
                '4 x 16' => ['EMX01-18', 'EMULEX 1 4 X 16'],
                '4 x 24' => ['EMX01-19', 'EMULEX 1 4 X 24'],
            ],
            'EMULEX C CONTINUO' => [
                '1X39' => ['EMX00-01C', 'EMULEX C 1 X 39 (CONTINUO)'],
            ],
            'EMULEX C' => [
                '1 x 39' => ['EMX00-01', 'EMULEX C 1 X 39'],
            ],
            'MECHA (cajas)' => [
                '1000 MTS' => ['REPE-1000', 'MECHA DE 1000 MTS.(PRESENTACION 500 METROS)'],
            ],
            'CORDON DETONANTE' => [
                '3PE 800' => ['REPE-3PE', 'CORDON DETONANTE 3PE 800 MTS.'],
                '5PE700M' => ['REPE-5PE', 'CORDON DETONANTE 5PE 700 MTS.'],
                '10PE-500' => ['REPE-CD10', 'CORDON DETONANTE 10PE 500MTS.'],
            ],
            'MECHA ENSAMBLADA' => [
                '2.0' => ['MEE-2.0', 'MECHA ENSAMBLADA DE 2.0 METROS'],
                '2.5' => ['MEE-2.5', 'MECHA ENSAMBLADA DE 2.5 METROS'],
                '3.0' => ['MEE-3.0', 'MECHA ENSAMBLADA DE 3.0 METROS'],
                '3.5' => ['MEE-3.5', 'MECHA ENSAMBLADA DE 3.5 METROS'],
                '4.0' => ['MEE-4.0', 'MECHA ENSAMBLADA DE 4.0 METROS'],
                '4.5' => ['MEE-4.5', 'MECHA ENSAMBLADA DE 4.5 METROS'],
            ],
        ];

        foreach ($tipoSap as $prodNombre => $tipos) {
            $pid = DB::table('tbl_prog_productos')->where('nombre', $prodNombre)->value('id');
            if (! $pid) {
                continue;
            }
            foreach ($tipos as $tipoNombre => [$code, $sapName]) {
                DB::table('tbl_prog_producto_tipos')
                    ->where('producto_id', $pid)
                    ->where('nombre', $tipoNombre)
                    ->whereNull('sap_item_code')
                    ->update(['sap_item_code' => $code, 'sap_item_name' => $sapName]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tbl_prog_producto_tipos') && Schema::hasColumn('tbl_prog_producto_tipos', 'sap_item_code')) {
            Schema::table('tbl_prog_producto_tipos', function (Blueprint $table) {
                $table->dropColumn(['sap_item_code', 'sap_item_name']);
            });
        }
        if (Schema::hasTable('tbl_prog_productos') && Schema::hasColumn('tbl_prog_productos', 'sap_item_code')) {
            Schema::table('tbl_prog_productos', function (Blueprint $table) {
                $table->dropColumn(['sap_item_code', 'sap_item_name']);
            });
        }
    }
};
