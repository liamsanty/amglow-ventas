<?php

use App\Services\KardexService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Anula las 5 ventas de prueba del 22-feb-2026 (ids 5 a 9) que quedaron con el
 * total x1000 por el bug del punto 1. Pedido del usuario el 27-nov-2026.
 *
 * Devuelve el stock y lo anota en el kardex, como cualquier anulación, pero NO
 * deja movimiento en la caja: son de antes de que existiera la caja y su total
 * está inflado (sumaría un "reembolso" falso de hasta $100.000).
 *
 * Solo toca las que siguen activas, tienen ese número de comprobante y no
 * cuadran con su detalle, así que en otra base no hace nada.
 */
return new class extends Migration
{
    private const VENTAS = [
        5 => '123123123',
        6 => '123123123123123',
        7 => '7676',
        8 => 'asdfa123123',
        9 => 'ggggggggggggg',
    ];

    public function up(): void
    {
        $kardex = app(KardexService::class);

        DB::transaction(function () use ($kardex) {
            foreach (self::VENTAS as $id => $numero) {
                $venta = DB::table('ventas')
                    ->where('id', $id)->where('numero_comprobante', $numero)->where('estado', 1)
                    ->lockForUpdate()->first();
                if (! $venta) {
                    continue;
                }

                $detalle = DB::table('producto_venta')->where('venta_id', $id)->get(['producto_id', 'cantidad', 'precio_venta', 'descuento']);
                $lineas = $detalle->sum(fn ($l) => $l->cantidad * $l->precio_venta - $l->descuento);
                if (abs((float) $venta->total - (float) $venta->impuesto - $lineas) <= 1) {
                    continue; // cuadra: no es una de las infladas
                }

                foreach ($detalle as $linea) {
                    $kardex->entrada(
                        (int) $linea->producto_id,
                        (int) $linea->cantidad,
                        KardexService::ANULACION_VENTA,
                        "Anulación de la venta de prueba {$numero} (total inflado)"
                    );
                }

                DB::table('ventas')->where('id', $id)->update(['estado' => 0, 'updated_at' => now()]);
            }
        });
    }

    public function down(): void
    {
        // No se deshace: volver a activarlas descontaría otra vez el stock.
    }
};
