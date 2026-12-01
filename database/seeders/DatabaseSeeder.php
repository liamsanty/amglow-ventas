<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Datos mínimos para una instalación nueva (base vacía, después de migrar).
 * Se puede correr más de una vez: no duplica nada.
 *
 * Los permisos y los roles Administrador y Vendedor los crean las migraciones.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CatalogosBaseSeeder::class,
            EmpresaSeeder::class,
            UserSeeder::class,
        ]);
    }
}
