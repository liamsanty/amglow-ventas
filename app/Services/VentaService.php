<?php

namespace App\Services;

use App\Models\Producto;
use App\Models\Venta;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VentaService
{
    /** Porcentaje de IVA que se cobra en cada venta. */
    public const IVA = 19;

    public function __construct(
        private KardexService $kardex,
        private CajaService $cajas,
    ) {}

    /**
     * Registra una venta con su detalle y descuenta el stock, todo en una transacción.
     *
     * El precio de cada producto, el IVA y el total los calcula el servidor: lo que
     * mande el navegador en esos campos no se usa. Solo se toman del formulario el
     * producto, la cantidad y el descuento de cada línea (mismo índice = misma línea).
     *
     * @param  array<string, mixed>  $datos  datos validados de la venta (sin total ni impuesto)
     * @param  array{producto_id: array<int, mixed>, cantidad: array<int, mixed>, descuento: array<int, mixed>}  $detalle
     *
     * @throws \Throwable Si falta stock o algo falla; en ese caso no queda nada guardado.
     */
    public function registrar(array $datos, int $userId, array $detalle): Venta
    {
        $lineas = $this->armarLineas($detalle);

        return DB::transaction(function () use ($datos, $userId, $lineas) {
            $caja = $this->cajas->abiertaParaVender();

            $sumas = array_sum(array_column($lineas, 'subtotal'));
            $impuesto = round($sumas * self::IVA / 100, 2);

            // La fecha la pone el servidor: el formulario puede llevar horas abierto
            $venta = Venta::create($datos + [
                'fecha_hora' => now(),
                'user_id' => $userId,
                'caja_id' => $caja->id,
                'impuesto' => $impuesto,
                'total' => round($sumas + $impuesto, 2),
            ]);

            foreach ($lineas as $linea) {
                $venta->productos()->attach($linea['producto_id'], [
                    'cantidad' => $linea['cantidad'],
                    'precio_venta' => $linea['precio_venta'],
                    'descuento' => $linea['descuento'],
                ]);

                $producto = Producto::lockForUpdate()->findOrFail($linea['producto_id']);
                if ($producto->stock < $linea['cantidad']) {
                    throw new \DomainException("No hay stock suficiente de {$producto->nombre}: quedan {$producto->stock}.");
                }

                $this->kardex->salida($producto->id, $linea['cantidad'], KardexService::VENTA, "Venta {$venta->numero_comprobante}");
            }

            $this->cajas->registrarVenta($caja, $venta);

            return $venta;
        });
    }

    /**
     * Anula la venta (queda con estado 0, oculta del listado) y devuelve al stock
     * lo que se había vendido (punto 4 de la revisión). Anular dos veces no
     * devuelve el stock dos veces.
     */
    public function anular(Venta $venta): void
    {
        DB::transaction(function () use ($venta) {
            $venta = Venta::lockForUpdate()->findOrFail($venta->id);
            if ((int) $venta->estado === 0) {
                return;
            }

            $detalle = DB::table('producto_venta')
                ->where('venta_id', $venta->id)
                ->get(['producto_id', 'cantidad']);

            foreach ($detalle as $linea) {
                $this->kardex->entrada(
                    (int) $linea->producto_id,
                    (int) $linea->cantidad,
                    KardexService::ANULACION_VENTA,
                    "Anulación de la venta {$venta->numero_comprobante}"
                );
            }

            $venta->update(['estado' => 0]);
            $this->cajas->registrarAnulacion($venta);
        });
    }

    /**
     * Precio de venta vigente de cada producto: el de su compra más reciente
     * que no esté anulada.
     *
     * @param  array<int, int>  $productoIds
     * @return array<int, float> producto_id => precio
     */
    public function preciosVigentes(array $productoIds): array
    {
        return DB::table('compra_producto')
            ->whereIn('id', KardexService::ultimasCompras($productoIds))
            ->pluck('precio_venta', 'producto_id')
            ->map(fn ($precio) => (float) $precio)
            ->all();
    }

    /**
     * Unidades y montos vendidos por producto, solo de ventas activas (no anuladas),
     * entre dos fechas opcionales (Y-m-d). Lo usan el reporte en pantalla y su PDF.
     *
     * @return Collection<int, \stdClass>
     */
    public function resumenPorProducto(?string $desde, ?string $hasta): Collection
    {
        return DB::table('producto_venta as pv')
            ->join('productos as p', 'p.id', '=', 'pv.producto_id')
            ->join('ventas as v', 'v.id', '=', 'pv.venta_id')
            ->where('v.estado', 1)
            ->when($desde, fn ($q) => $q->whereDate('v.fecha_hora', '>=', $desde))
            ->when($hasta, fn ($q) => $q->whereDate('v.fecha_hora', '<=', $hasta))
            ->select([
                'pv.producto_id',
                'p.nombre as producto',
                'p.img_path',
                DB::raw('SUM(pv.cantidad) as total_cantidad'),
                DB::raw('SUM(pv.cantidad * pv.precio_venta) as total_bruto'),
                DB::raw('SUM(pv.descuento) as total_descuento'),
                DB::raw('SUM(pv.cantidad * pv.precio_venta) - SUM(pv.descuento) as total_neto'),
            ])
            ->groupBy('pv.producto_id', 'p.nombre', 'p.img_path')
            ->orderByDesc('total_cantidad')
            ->get();
    }

    /**
     * Junta las columnas del formulario en líneas con el precio vigente y su subtotal.
     * Si un producto viene en varias líneas, se suman en una sola (punto 5 de la revisión).
     *
     * @param  array{producto_id: array<int, mixed>, cantidad: array<int, mixed>, descuento: array<int, mixed>}  $detalle
     * @return list<array{producto_id: int, cantidad: int, precio_venta: float, descuento: float, subtotal: float}>
     *
     * @throws ValidationException
     */
    private function armarLineas(array $detalle): array
    {
        $productoIds = array_map('intval', array_values($detalle['producto_id']));
        $cantidades = array_values($detalle['cantidad']);
        $descuentos = array_values($detalle['descuento']);

        if ($productoIds === []) {
            throw ValidationException::withMessages(['arrayidproducto' => 'La venta no tiene productos.']);
        }

        $precios = $this->preciosVigentes($productoIds);

        // producto_id => [cantidad, descuento] sumando las líneas repetidas
        $agrupado = [];
        foreach ($productoIds as $i => $productoId) {
            if (! isset($precios[$productoId])) {
                throw ValidationException::withMessages([
                    'arrayidproducto' => "El producto ID {$productoId} no tiene precio de venta (no se ha comprado).",
                ]);
            }

            $agrupado[$productoId] ??= ['cantidad' => 0, 'descuento' => 0.0];
            $agrupado[$productoId]['cantidad'] += (int) $cantidades[$i];
            $agrupado[$productoId]['descuento'] += round((float) ($descuentos[$i] ?? 0), 2);
        }

        $lineas = [];
        foreach ($agrupado as $productoId => ['cantidad' => $cantidad, 'descuento' => $descuento]) {
            $descuento = round($descuento, 2);
            $bruto = $cantidad * $precios[$productoId];

            if ($descuento > $bruto) {
                throw ValidationException::withMessages([
                    'arraydescuento' => "El descuento del producto ID {$productoId} es mayor que su valor.",
                ]);
            }

            $lineas[] = [
                'producto_id' => $productoId,
                'cantidad' => $cantidad,
                'precio_venta' => $precios[$productoId],
                'descuento' => $descuento,
                'subtotal' => round($bruto - $descuento, 2),
            ];
        }

        return $lineas;
    }
}
