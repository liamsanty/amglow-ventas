<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Punto 2 de la revisión: con decimal(8,2) una venta no puede pasar de $999.999,99.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ventas', function (Blueprint $table) {
            $table->decimal('impuesto', 12, 2)->change();
            $table->decimal('total', 12, 2)->change();
        });

        Schema::table('producto_venta', function (Blueprint $table) {
            $table->decimal('descuento', 12, 2)->change();
        });
    }

    public function down(): void
    {
        Schema::table('ventas', function (Blueprint $table) {
            $table->decimal('impuesto', 8, 2)->change();
            $table->decimal('total', 8, 2)->change();
        });

        Schema::table('producto_venta', function (Blueprint $table) {
            $table->decimal('descuento', 8, 2)->change();
        });
    }
};
