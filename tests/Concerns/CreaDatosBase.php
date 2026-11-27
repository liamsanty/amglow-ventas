<?php

namespace Tests\Concerns;

use App\Models\Producto;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Datos mínimos para registrar compras y ventas en las pruebas.
 */
trait CreaDatosBase
{
    protected User $usuario;

    protected int $clienteId;

    protected int $proveedorId;

    protected int $comprobanteId;

    protected int $cajaId;

    protected function crearDatosBase(): void
    {
        $this->usuario = User::factory()->create(['estado' => 1]);
        $this->usuario->assignRole('Administrador');

        $documentoId = DB::table('documentos')->insertGetId(['tipo_documento' => 'CC', 'created_at' => now()]);

        $this->clienteId = DB::table('clientes')->insertGetId([
            'persona_id' => $this->crearPersona($documentoId, 'Cliente de prueba', '100'),
            'created_at' => now(),
        ]);
        $this->proveedorId = DB::table('proveedores')->insertGetId([
            'persona_id' => $this->crearPersona($documentoId, 'Proveedor de prueba', '200'),
            'created_at' => now(),
        ]);

        $this->comprobanteId = DB::table('comprobantes')->insertGetId(['tipo_comprobante' => 'Factura', 'created_at' => now()]);

        // Caja abierta: sin ella no se puede vender
        $this->cajaId = DB::table('cajas')->insertGetId([
            'nombre' => 'Caja de prueba',
            'horaFec_abierto' => now(),
            'saldo_inicial' => 0,
            'user_id' => $this->usuario->id,
            'created_at' => now(),
        ]);
    }

    protected function crearProducto(int $stock = 10, string $nombre = 'Producto de prueba'): Producto
    {
        static $consecutivo = 0;
        $consecutivo++;

        $caracteristicaId = DB::table('caracteristicas')->insertGetId(['nombre' => "Marca {$consecutivo}", 'created_at' => now()]);
        $marcaId = DB::table('marcas')->insertGetId(['caracteristica_id' => $caracteristicaId, 'created_at' => now()]);

        return Producto::create([
            'codigo' => "P{$consecutivo}",
            'nombre' => $nombre,
            'stock' => $stock,
            'marca_id' => $marcaId,
        ]);
    }

    /**
     * Producto que ya se compró, así que tiene precio de venta (sin tocar su stock).
     */
    protected function crearProductoConPrecio(float $precioVenta, int $stock = 10): Producto
    {
        $producto = $this->crearProducto($stock);
        $this->ponerPrecioVenta($producto, $precioVenta);

        return $producto;
    }

    /**
     * Registra una compra directa en la base para dejarle al producto ese precio de venta.
     */
    protected function ponerPrecioVenta(Producto $producto, float $precioVenta): void
    {
        static $compra = 0;
        $compra++;

        $compraId = DB::table('compras')->insertGetId([
            'fecha_hora' => now(),
            'impuesto' => 0,
            'numero_comprobante' => "C-PRECIO-{$compra}",
            'total' => 0,
            'proveedore_id' => $this->proveedorId,
            'comprobante_id' => $this->comprobanteId,
            'created_at' => now(),
        ]);
        DB::table('compra_producto')->insert([
            'compra_id' => $compraId,
            'producto_id' => $producto->id,
            'cantidad' => 1,
            'precio_compra' => $precioVenta,
            'precio_venta' => $precioVenta,
            'created_at' => now(),
        ]);
    }

    /**
     * Datos de una venta como los manda el formulario "Nueva venta".
     * Precio, IVA y total no se mandan: los calcula el servidor.
     *
     * @param  array<int, array{0: Producto, 1: int, 2?: float}>  $lineas  [producto, cantidad, descuento]
     */
    protected function datosVenta(array $lineas, string $numero = 'V-0001', string $metodoPago = 'EFECTIVO'): array
    {
        return [
            'fecha_hora' => now()->format('Y-m-d H:i:s'),
            'numero_comprobante' => $numero,
            'cliente_id' => $this->clienteId,
            'comprobante_id' => $this->comprobanteId,
            'metodo_pago' => $metodoPago,
            'arrayidproducto' => array_map(fn ($l) => $l[0]->id, $lineas),
            'arraycantidad' => array_map(fn ($l) => $l[1], $lineas),
            'arraydescuento' => array_map(fn ($l) => $l[2] ?? 0, $lineas),
        ];
    }

    /**
     * Datos de una compra como los manda el formulario "Nueva compra".
     * El total no se manda: lo calcula el servidor.
     *
     * @param  array<int, array{0: Producto, 1: int, 2?: string, 3?: string}>  $lineas  [producto, cantidad, precio compra, precio venta]
     */
    protected function datosCompra(array $lineas, string $numero = 'C-0001'): array
    {
        return [
            'fecha_hora' => now()->format('Y-m-d H:i:s'),
            'numero_comprobante' => $numero,
            'proveedore_id' => $this->proveedorId,
            'comprobante_id' => $this->comprobanteId,
            'arrayidproducto' => array_map(fn ($l) => $l[0]->id, $lineas),
            'arraycantidad' => array_map(fn ($l) => $l[1], $lineas),
            'arrayprecioCompra' => array_map(fn ($l) => $l[2] ?? '10', $lineas),
            'arrayprecioVenta' => array_map(fn ($l) => $l[3] ?? '15', $lineas),
        ];
    }

    private function crearPersona(int $documentoId, string $nombre, string $numero): int
    {
        return DB::table('personas')->insertGetId([
            'razon_social' => $nombre,
            'direccion' => 'Calle 1',
            'tipo_persona' => 'natural',
            'documento_id' => $documentoId,
            'numero_documento' => $numero,
            'created_at' => now(),
        ]);
    }
}
