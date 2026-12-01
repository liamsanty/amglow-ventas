<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Revisión final:
 * - El número de comprobante de ventas y compras queda único en la base. La
 *   validación ya lo exigía, pero un doble envío podía colarse entre la
 *   validación y el guardado y registrar (y descontar stock) dos veces.
 * - compras.total pasa a decimal(12,2), como ventas.total (antes el tope era $99.999.999,99).
 *
 * Se puede correr más de una vez. Si una tabla ya tiene números repetidos, ese
 * índice no se crea (queda anotado en el log) para no frenar las demás migraciones.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['ventas', 'compras'] as $tabla) {
            $indice = "{$tabla}_numero_comprobante_unique";
            if (Schema::hasIndex($tabla, $indice)) {
                continue;
            }

            $repetidos = DB::table($tabla)
                ->select('numero_comprobante')
                ->groupBy('numero_comprobante')
                ->havingRaw('COUNT(*) > 1')
                ->pluck('numero_comprobante');

            if ($repetidos->isNotEmpty()) {
                Log::warning("No se creó {$indice}: hay números repetidos", $repetidos->all());

                continue;
            }

            Schema::table($tabla, fn (Blueprint $t) => $t->unique('numero_comprobante', $indice));
        }

        Schema::table('compras', function (Blueprint $table) {
            $table->decimal('total', 12, 2)->nullable()->change();
        });
    }

    public function down(): void
    {
        foreach (['ventas', 'compras'] as $tabla) {
            $indice = "{$tabla}_numero_comprobante_unique";
            if (Schema::hasIndex($tabla, $indice)) {
                Schema::table($tabla, fn (Blueprint $t) => $t->dropUnique($indice));
            }
        }

        Schema::table('compras', function (Blueprint $table) {
            $table->decimal('total', 10, 2)->nullable()->change();
        });
    }
};
