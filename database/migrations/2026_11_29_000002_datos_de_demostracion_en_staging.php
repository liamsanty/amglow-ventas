<?php

use Database\Seeders\DemoTiendaSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Llena el sitio de pruebas (APP_ENV=staging) con una tienda de demostración:
 * productos con foto, proveedores, clientes y unas semanas de compras, ventas
 * y caja. Se hace como migración porque el servidor no tiene consola y así se
 * aplica sola tras el despliegue (AUTO_MIGRATE).
 *
 * En producción y en cualquier otro entorno no hace nada.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (app()->environment('staging')) {
            app(DemoTiendaSeeder::class)->run();
        }
    }

    public function down(): void
    {
        // Los datos de demostración no se borran solos.
    }
};
