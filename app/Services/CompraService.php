<?php

namespace App\Services;

use App\Models\Compra;
use App\Models\Producto;
use Illuminate\Support\Facades\DB;

class CompraService
{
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

            $compra = Compra::create($datos + [
                'impuesto' => 0,
                'total' => round($total, 2),
            ]);

            foreach ($lineas as $productoId => $linea) {
                $compra->productos()->attach($productoId, $linea);
                Producto::whereKey($productoId)->increment('stock', $linea['cantidad']);
            }

            return $compra;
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
