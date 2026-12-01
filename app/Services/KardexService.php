<?php

namespace App\Services;

use App\Models\Kardex;
use App\Models\Producto;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Kardex: historial de entradas y salidas de cada producto (punto 13 de la revisión).
 *
 * Cada cambio de stock (compra, venta, anulaciones y ajustes) deja una línea con
 * la cantidad, el saldo que quedó y el costo unitario. Se llama dentro de la misma
 * transacción que cambia el stock, así que si algo falla no queda nada a medias.
 */
class KardexService
{
    public const APERTURA = 'APERTURA';

    public const COMPRA = 'COMPRA';

    public const VENTA = 'VENTA';

    public const ANULACION_VENTA = 'ANULACION_VENTA';

    public const ANULACION_COMPRA = 'ANULACION_COMPRA';

    public const AJUSTE = 'AJUSTE';

    /** Nombre para mostrar de cada tipo. */
    public const NOMBRES = [
        self::APERTURA => 'Saldo inicial',
        self::COMPRA => 'Compra',
        self::VENTA => 'Venta',
        self::ANULACION_VENTA => 'Venta anulada',
        self::ANULACION_COMPRA => 'Compra anulada',
        self::AJUSTE => 'Ajuste',
    ];

    /**
     * Suma al stock y lo anota en el kardex.
     */
    public function entrada(int $productoId, int $cantidad, string $tipo, string $descripcion, ?float $costo = null): Kardex
    {
        Producto::whereKey($productoId)->increment('stock', $cantidad);

        return $this->anotar($productoId, $tipo, $descripcion, $cantidad, null, $costo);
    }

    /**
     * Resta del stock y lo anota en el kardex. Quien llama ya revisó que alcanza.
     */
    public function salida(int $productoId, int $cantidad, string $tipo, string $descripcion, ?float $costo = null): Kardex
    {
        Producto::whereKey($productoId)->decrement('stock', $cantidad);

        return $this->anotar($productoId, $tipo, $descripcion, null, $cantidad, $costo);
    }

    /**
     * Ajuste manual de inventario (conteo físico, daño, pérdida...).
     *
     * @param  'entrada'|'salida'  $sentido
     *
     * @throws ValidationException si la salida deja el stock negativo
     */
    public function ajustar(Producto $producto, string $sentido, int $cantidad, string $motivo): Kardex
    {
        return DB::transaction(function () use ($producto, $sentido, $cantidad, $motivo) {
            $producto = Producto::lockForUpdate()->findOrFail($producto->id);

            if ($sentido === 'salida') {
                if ($producto->stock < $cantidad) {
                    throw ValidationException::withMessages([
                        'cantidad' => "Solo hay {$producto->stock} en stock: no se pueden sacar {$cantidad}.",
                    ]);
                }

                return $this->salida($producto->id, $cantidad, self::AJUSTE, $motivo);
            }

            return $this->entrada($producto->id, $cantidad, self::AJUSTE, $motivo);
        });
    }

    /**
     * Costo unitario vigente: el precio de compra de la compra más reciente
     * (no anulada) del producto.
     */
    public function costoActual(int $productoId): float
    {
        return $this->costosActuales([$productoId])[$productoId] ?? 0.0;
    }

    /**
     * Id de la línea de compra más reciente de cada producto, sin contar las
     * compras anuladas. De ahí salen el precio de venta y el costo vigentes.
     *
     * @param  array<int, int>  $productoIds
     */
    public static function ultimasCompras(array $productoIds): Builder
    {
        return DB::table('compra_producto')
            ->join('compras', 'compras.id', '=', 'compra_producto.compra_id')
            ->where('compras.estado', 1)
            ->whereIn('compra_producto.producto_id', $productoIds)
            ->selectRaw('MAX(compra_producto.id)')
            ->groupBy('compra_producto.producto_id');
    }

    /**
     * Costo vigente de varios productos a la vez.
     *
     * @param  array<int, int>  $productoIds
     * @return array<int, float> producto_id => costo
     */
    public function costosActuales(array $productoIds): array
    {
        return DB::table('compra_producto')
            ->whereIn('id', self::ultimasCompras($productoIds))
            ->pluck('precio_compra', 'producto_id')
            ->map(fn ($costo) => (float) $costo)
            ->all();
    }

    private function anotar(int $productoId, string $tipo, string $descripcion, ?int $entrada, ?int $salida, ?float $costo): Kardex
    {
        return Kardex::create([
            'producto_id' => $productoId,
            'tipo_transacion' => $tipo,
            'descripcion_transaccion' => mb_substr($descripcion, 0, 191),
            'entrada' => $entrada,
            'salida' => $salida,
            'saldo' => (int) Producto::whereKey($productoId)->value('stock'),
            'costo_unitario' => round($costo ?? $this->costoActual($productoId), 2),
            'user_id' => auth()->id(),
        ]);
    }
}
