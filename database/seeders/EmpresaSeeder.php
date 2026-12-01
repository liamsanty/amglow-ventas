<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Datos de la empresa que salen en el comprobante PDF. Solo se crean si no hay
 * ninguna; luego se cambian en la base con los datos reales del negocio.
 */
class EmpresaSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('empresa')->exists()) {
            return;
        }

        DB::table('empresa')->insert([
            'nombre' => 'Mi empresa',
            'ruc' => '000000000-0',
            'propietario' => 'Propietario',
            'direccion' => 'Dirección',
            'ubicacion' => 'Colombia',
            'abreviatura_impuesto' => 'IVA',
            'porventaje_impuesto' => 19,
            'divisa_id' => DB::table('divisas')->where('codigo', 'COP')->value('id'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
