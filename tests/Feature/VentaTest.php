<?php

namespace Tests\Feature;

use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaDatosBase;
use Tests\TestCase;

class VentaTest extends TestCase
{
    use CreaDatosBase;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearDatosBase();
        $this->actingAs($this->usuario);
    }

    public function test_registrar_venta_descuenta_stock_y_guarda_detalle(): void
    {
        $producto = $this->crearProducto(stock: 10);

        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 3, 25]]))
            ->assertRedirect(route('ventas.index'))
            ->assertSessionHas('success');

        $this->assertSame(7, $producto->fresh()->stock);
        $venta = Venta::sole();
        $this->assertDatabaseHas('producto_venta', [
            'venta_id' => $venta->id,
            'producto_id' => $producto->id,
            'cantidad' => 3,
            'precio_venta' => 25,
        ]);
        $this->assertNotNull($venta->caja_id);
    }

    public function test_venta_con_varios_productos(): void
    {
        $a = $this->crearProducto(stock: 5);
        $b = $this->crearProducto(stock: 8);

        $this->post(route('ventas.store'), $this->datosVenta([[$a, 2], [$b, 8]]))
            ->assertSessionHas('success');

        $this->assertSame(3, $a->fresh()->stock);
        $this->assertSame(0, $b->fresh()->stock);
        $this->assertDatabaseCount('producto_venta', 2);
    }

    public function test_stock_insuficiente_no_guarda_nada(): void
    {
        $a = $this->crearProducto(stock: 5);
        $b = $this->crearProducto(stock: 1);

        // La primera línea sí alcanza: la transacción debe deshacerla también
        $this->post(route('ventas.store'), $this->datosVenta([[$a, 2], [$b, 3]]))
            ->assertSessionHas('error');

        $this->assertSame(5, $a->fresh()->stock);
        $this->assertSame(1, $b->fresh()->stock);
        $this->assertDatabaseCount('ventas', 0);
        $this->assertDatabaseCount('producto_venta', 0);
    }

    public function test_numero_de_comprobante_no_se_repite(): void
    {
        $producto = $this->crearProducto(stock: 10);

        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 1]], 'V-0001'));
        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 1]], 'V-0001'))
            ->assertSessionHasErrors('numero_comprobante');

        $this->assertDatabaseCount('ventas', 1);
        $this->assertSame(9, $producto->fresh()->stock);
    }

    public function test_faltan_datos_obligatorios(): void
    {
        $this->post(route('ventas.store'), [])
            ->assertSessionHasErrors(['fecha_hora', 'numero_comprobante', 'total', 'cliente_id', 'comprobante_id']);
    }

    public function test_eliminar_venta_la_oculta_del_listado(): void
    {
        $producto = $this->crearProducto(stock: 10);
        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 1]], 'V-OCULTA'));

        $this->get(route('ventas.index'))->assertSee('V-OCULTA');
        $this->delete(route('ventas.destroy', Venta::sole()))->assertRedirect(route('ventas.index'));
        $this->get(route('ventas.index'))->assertDontSee('V-OCULTA');
    }

    public function test_ver_venta(): void
    {
        $producto = $this->crearProducto(stock: 10);
        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 1]]));

        $this->get(route('ventas.show', Venta::sole()))->assertOk();
    }

    public function test_total_se_guarda_tal_cual(): void
    {
        $this->markTestSkipped('Bug conocido, punto 1 de la revisión (total x1000): se activa al arreglarlo (Fase 1).');

        $producto = $this->crearProducto(stock: 10);
        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 1, 119]], total: '119'));

        $this->assertEquals(119, Venta::sole()->total);
    }

    public function test_eliminar_venta_devuelve_stock(): void
    {
        $this->markTestSkipped('Bug conocido, punto 4 de la revisión: se activa al arreglarlo (Fase 1).');

        $producto = $this->crearProducto(stock: 10);
        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 4]]));
        $this->delete(route('ventas.destroy', Venta::sole()));

        $this->assertSame(10, $producto->fresh()->stock);
    }

    public function test_mismo_producto_dos_veces_cuadra_detalle_y_stock(): void
    {
        $this->markTestSkipped('Bug conocido, punto 5 de la revisión: se activa al arreglarlo (Fase 1).');

        $producto = $this->crearProducto(stock: 10);
        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 2], [$producto, 3]]));

        $vendido = (int) \DB::table('producto_venta')->where('producto_id', $producto->id)->sum('cantidad');
        $this->assertSame(10 - $vendido, $producto->fresh()->stock);
    }
}
