<?php

namespace Database\Seeders;

use App\Models\Comprobante;
use Illuminate\Database\Seeder;

class ComprobanteSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Comprobante::insert([
            [
                'nombre' => 'Boleta',
            ],
            [
                'nombre' => 'Factura',
            ],
        ]);
    }
}
