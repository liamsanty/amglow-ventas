<?php

namespace App\Services;

use App\Models\Caja;
use App\Models\Producto;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;

class VentaService
{
    /**
     * Registra una venta con su detalle y descuenta el stock, todo en una transacción.
     *
     * $datos son los datos validados de la venta; $detalle trae las columnas del
     * detalle tal como llegan del formulario (mismo índice = misma línea).
     *
     * @param  array<string, mixed>  $datos
     * @param  array{producto_id: array<int, mixed>, cantidad: array<int, mixed>, precio_venta: array<int, mixed>, descuento: array<int, mixed>}  $detalle
     *
     * @throws \Throwable Si falta stock o algo falla; en ese caso no queda nada guardado.
     */
    public function registrar(array $datos, array $detalle): Venta
    {
        return DB::transaction(function () use ($datos, $detalle) {
            $caja = Caja::where('nombre', 'CAJ01SUC01')->firstOrFail();

            $venta = Venta::create($datos);
            // Bug conocido (punto 1 de la revisión): multiplica por 1000
            $venta->total *= 1000;
            $venta->impuesto *= 1000;
            $venta->caja_id = $caja->id;
            $venta->save();

            $productoIds = $detalle['producto_id'];
            $cantidades = $detalle['cantidad'];
            $preciosVenta = $detalle['precio_venta'];
            $descuentos = $detalle['descuento'];

            for ($i = 0; $i < count($productoIds); $i++) {
                // Bug conocido (punto 5): si el producto se repite, se guarda una sola línea
                $venta->productos()->syncWithoutDetaching([
                    $productoIds[$i] => [
                        'cantidad' => $cantidades[$i],
                        'precio_venta' => $preciosVenta[$i],
                        'descuento' => $descuentos[$i],
                    ],
                ]);

                $producto = Producto::findOrFail($productoIds[$i]);

                $cantidad = (int) $cantidades[$i];
                if ($producto->stock < $cantidad) {
                    throw new \Exception("Stock insuficiente para producto ID {$producto->id}");
                }

                $producto->decrement('stock', $cantidad);
            }

            return $venta;
        });
    }
}
