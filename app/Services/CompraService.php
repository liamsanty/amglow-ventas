<?php

namespace App\Services;

use App\Models\Compra;
use App\Models\Producto;
use Illuminate\Support\Facades\DB;

class CompraService
{
    public function __construct(private KardexService $kardex) {}

    /**
     * Registra una compra con su detalle y suma el stock, todo en una transacción
     * (punto 9 de la revisión): si algo falla no queda nada guardado.
     *
     * Los precios llegan como números sin formato ("1500.5"); el total lo calcula
     * el servidor con cantidad x precio de compra. Las compras no llevan IVA.
     * Si un producto viene en varias líneas se suman en una, con el último precio.
     *
     * @param  array<string, mixed>  $datos  datos validados de la cabecera (sin total ni impuesto)
     * @param  array{producto_id: array<int, mixed>, cantidad: array<int, mixed>, precio_compra: array<int, mixed>, precio_venta: array<int, mixed>}  $detalle
     *
     * @throws \Throwable
     */
    public function registrar(array $datos, array $detalle): Compra
    {
        $lineas = $this->armarLineas($detalle);

        return DB::transaction(function () use ($datos, $lineas) {
            $total = array_sum(array_map(fn ($l) => $l['cantidad'] * $l['precio_compra'], $lineas));

            // La fecha la pone el servidor: el formulario puede llevar horas abierto
            $compra = Compra::create($datos + [
                'fecha_hora' => now(),
                'impuesto' => 0,
                'total' => round($total, 2),
            ]);

            foreach ($lineas as $productoId => $linea) {
                $compra->productos()->attach($productoId, $linea);
                $this->kardex->entrada(
                    $productoId,
                    $linea['cantidad'],
                    KardexService::COMPRA,
                    "Compra {$compra->numero_comprobante}",
                    $linea['precio_compra']
                );
            }

            return $compra;
        });
    }

    /**
     * Anula la compra (estado 0) y descuenta del stock lo que había sumado
     * (punto 10 de la revisión). Si ya se vendió parte de esa mercancía y el
     * stock no alcanza, no se anula, para que el stock nunca quede negativo.
     * Anular dos veces no descuenta dos veces.
     *
     * @throws \DomainException si algún producto no tiene stock suficiente
     */
    public function anular(Compra $compra): void
    {
        DB::transaction(function () use ($compra) {
            $compra = Compra::lockForUpdate()->findOrFail($compra->id);
            if ((int) $compra->estado === 0) {
                return;
            }

            $detalle = DB::table('compra_producto')
                ->where('compra_id', $compra->id)
                ->get(['producto_id', 'cantidad', 'precio_compra']);

            foreach ($detalle as $linea) {
                $producto = Producto::lockForUpdate()->findOrFail($linea->producto_id);
                if ($producto->stock < $linea->cantidad) {
                    throw new \DomainException(
                        "No se puede eliminar la compra: del producto \"{$producto->nombre}\" quedan {$producto->stock} "
                        ."en stock y la compra trajo {$linea->cantidad} (ya se vendió parte)."
                    );
                }

                $this->kardex->salida(
                    $producto->id,
                    (int) $linea->cantidad,
                    KardexService::ANULACION_COMPRA,
                    "Anulación de la compra {$compra->numero_comprobante}",
                    (float) $linea->precio_compra
                );
            }

            $compra->update(['estado' => 0]);
        });
    }

    /**
     * @param  array{producto_id: array<int, mixed>, cantidad: array<int, mixed>, precio_compra: array<int, mixed>, precio_venta: array<int, mixed>}  $detalle
     * @return array<int, array{cantidad: int, precio_compra: float, precio_venta: float}> producto_id => línea
     */
    private function armarLineas(array $detalle): array
    {
        $productoIds = array_values($detalle['producto_id']);
        $cantidades = array_values($detalle['cantidad']);
        $preciosCompra = array_values($detalle['precio_compra']);
        $preciosVenta = array_values($detalle['precio_venta']);

        $lineas = [];
        foreach ($productoIds as $i => $productoId) {
            $productoId = (int) $productoId;
            $lineas[$productoId] = [
                'cantidad' => ($lineas[$productoId]['cantidad'] ?? 0) + (int) $cantidades[$i],
                'precio_compra' => round((float) $preciosCompra[$i], 2),
                'precio_venta' => round((float) $preciosVenta[$i], 2),
            ];
        }

        return $lineas;
    }
}
