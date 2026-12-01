<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Tipos de documento, tipos de comprobante y la moneda (peso colombiano).
 */
class CatalogosBaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['CC', 'Pasaporte', 'NIT', 'CE'] as $tipo) {
            DB::table('documentos')->updateOrInsert(['tipo_documento' => $tipo], ['created_at' => now(), 'updated_at' => now()]);
        }

        foreach (['FACTURA', 'BOLETA', 'NOTA DE CREDITO'] as $tipo) {
            DB::table('comprobantes')->updateOrInsert(['tipo_comprobante' => $tipo], ['estado' => 1, 'created_at' => now(), 'updated_at' => now()]);
        }

        DB::table('divisas')->updateOrInsert(
            ['codigo' => 'COP'],
            ['nombre_completo' => 'Peso Colombiano', 'simbolo' => '$', 'created_at' => now(), 'updated_at' => now()],
        );
    }
}
