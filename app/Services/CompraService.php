<?php

namespace App\Services;

use App\Models\Compra;
use App\Models\Producto;
use Illuminate\Support\Facades\DB;

class CompraService
{
    /**
     * Registra una compra con su detalle y suma el stock.
     *
     * Bug conocido (punto 9 de la revisión): no usa transacción, así que si falla
     * a mitad de camino la compra queda guardada a medias. Se arregla en la Fase 1.
     *
     * $datos son los datos validados de la compra; $detalle trae las columnas del
     * detalle tal como llegan del formulario (mismo índice = misma línea).
     *
     * @param  array<string, mixed>  $datos
     * @param  array{producto_id: array<int, mixed>, cantidad: array<int, mixed>, precio_compra: array<int, mixed>, precio_venta: array<int, mixed>}  $detalle
     */
    public function registrar(array $datos, array $detalle): Compra
    {
        $datos['total'] = $this->aNumero($datos['total']);
        $datos['impuesto'] = (float) $datos['impuesto'] * 1000;

        $compra = Compra::create($datos);

        $productoIds = $detalle['producto_id'];
        $cantidades = $detalle['cantidad'];
        $preciosCompra = $detalle['precio_compra'];
        $preciosVenta = $detalle['precio_venta'];

        for ($i = 0; $i < count($productoIds); $i++) {
            $compra->productos()->syncWithoutDetaching([
                $productoIds[$i] => [
                    'cantidad' => (int) $cantidades[$i],
                    'precio_compra' => $this->aNumero($preciosCompra[$i]),
                    'precio_venta' => $this->aNumero($preciosVenta[$i]),
                ],
            ]);

            $producto = Producto::findOrFail($productoIds[$i]);

            DB::table('productos')
                ->where('id', $producto->id)
                ->update([
                    'stock' => $producto->stock + (int) $cantidades[$i],
                ]);
        }

        return $compra;
    }

    /**
     * Convierte un valor con formato "1.500,5" a número.
     *
     * Bug conocido (punto 8): toma siempre el punto como separador de miles,
     * así que "1500.5" queda en 15005.
     */
    private function aNumero(mixed $valor): float
    {
        return (float) str_replace(',', '.', str_replace('.', '', (string) $valor));
    }
}
