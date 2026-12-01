<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreaDatosBase;
use Tests\TestCase;

/**
 * Migración que anula las 5 ventas de prueba con el total x1000.
 */
class AnularVentasDePruebaTest extends TestCase
{
    use CreaDatosBase;
    use RefreshDatabase;

    private function correrMigracion(): void
    {
        $migracion = require database_path('migrations/2026_11_28_000004_anular_ventas_de_prueba_infladas.php');
        $migracion->up();
    }

    private function venta(int $id, string $numero, int $productoId, int $cantidad, float $precio, float $total, float $impuesto): void
    {
        DB::table('ventas')->insert([
            'id' => $id, 'numero_comprobante' => $numero, 'fecha_hora' => '2026-02-22 16:00:00',
            'total' => $total, 'impuesto' => $impuesto, 'estado' => 1,
            'cliente_id' => $this->clienteId, 'user_id' => $this->usuario->id,
            'comprobante_id' => $this->comprobanteId, 'caja_id' => $this->cajaId,
        ]);
        DB::table('producto_venta')->insert([
            'venta_id' => $id, 'producto_id' => $productoId, 'cantidad' => $cantidad,
            'precio_venta' => $precio, 'descuento' => 0,
        ]);
    }

    public function test_anula_las_infladas_devuelve_stock_y_no_toca_la_caja(): void
    {
        $this->crearDatosBase();
        $producto = $this->crearProducto(stock: 230);

        $this->venta(5, '123123123', $producto->id, 2, 4, 10000, 2000);       // inflada
        $this->venta(9, 'ggggggggggggg', $producto->id, 21, 4, 100000, 16000); // inflada
        $this->venta(7, '7676', $producto->id, 2, 4, 9.52, 1.52);              // cuadra: no se toca
        $this->venta(10, '123123124', $producto->id, 1, 4, 10000, 2000);       // inflada pero con otro id: no se toca

        $this->correrMigracion();
        $this->correrMigracion(); // dos veces no devuelve el stock dos veces

        $this->assertSame([5 => 0, 7 => 1, 9 => 0, 10 => 1], DB::table('ventas')->orderBy('id')->pluck('estado', 'id')->map(fn ($e) => (int) $e)->all());
        $this->assertSame(253, $producto->fresh()->stock);
        $this->assertSame(2, DB::table('kardex')->where('producto_id', $producto->id)->where('tipo_transacion', 'ANULACION_VENTA')->count());
        $this->assertSame(0, DB::table('movimientos')->count());
    }
}
