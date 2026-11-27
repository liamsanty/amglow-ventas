<?php

namespace Tests\Feature;

use App\Models\Compra;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaDatosBase;
use Tests\TestCase;

class CompraTest extends TestCase
{
    use CreaDatosBase;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearDatosBase();
        $this->actingAs($this->usuario);
    }

    public function test_registrar_compra_suma_stock_y_guarda_detalle(): void
    {
        $producto = $this->crearProducto(stock: 2);

        $this->post(route('compras.store'), $this->datosCompra([[$producto, 5, '1500', '2000']]))
            ->assertRedirect(route('compras.index'))
            ->assertSessionHas('success');

        $this->assertSame(7, $producto->fresh()->stock);
        $this->assertDatabaseHas('compra_producto', [
            'compra_id' => Compra::sole()->id,
            'producto_id' => $producto->id,
            'cantidad' => 5,
            'precio_compra' => 1500,
            'precio_venta' => 2000,
        ]);
    }

    public function test_precios_con_separador_de_miles(): void
    {
        $producto = $this->crearProducto();

        // El formulario manda los precios con punto de miles
        $this->post(route('compras.store'), $this->datosCompra([[$producto, 1, '1.500', '2.000']], total: '1.500'));

        $this->assertDatabaseHas('compra_producto', ['precio_compra' => 1500, 'precio_venta' => 2000]);
        $this->assertEquals(1500, Compra::sole()->total);
    }

    public function test_numero_de_comprobante_no_se_repite(): void
    {
        $producto = $this->crearProducto(stock: 0);

        $this->post(route('compras.store'), $this->datosCompra([[$producto, 1]], 'C-0001'));
        $this->post(route('compras.store'), $this->datosCompra([[$producto, 1]], 'C-0001'))
            ->assertSessionHasErrors('numero_comprobante');

        $this->assertDatabaseCount('compras', 1);
        $this->assertSame(1, $producto->fresh()->stock);
    }

    public function test_faltan_datos_obligatorios(): void
    {
        $this->post(route('compras.store'), [])
            ->assertSessionHasErrors(['proveedore_id', 'comprobante_id', 'numero_comprobante', 'fecha_hora', 'total']);
    }

    public function test_compra_hace_aparecer_el_producto_en_nueva_venta(): void
    {
        $producto = $this->crearProducto(stock: 0, nombre: 'Crema hidratante');

        $this->get(route('ventas.create'))->assertDontSee('Crema hidratante');
        $this->post(route('compras.store'), $this->datosCompra([[$producto, 3]]));
        $this->get(route('ventas.create'))->assertOk()->assertSee('Crema hidratante');
    }

    public function test_precios_con_decimales(): void
    {
        $this->markTestSkipped('Bug conocido, punto 8 de la revisión (decimales x10): se activa al arreglarlo (Fase 1).');

        $producto = $this->crearProducto();
        $this->post(route('compras.store'), $this->datosCompra([[$producto, 1, '1500.5', '2000']]));

        $this->assertDatabaseHas('compra_producto', ['precio_compra' => 1500.5]);
    }

    public function test_compra_con_error_no_queda_a_medias(): void
    {
        $this->markTestSkipped('Bug conocido, punto 9 de la revisión (sin transacción): se activa al arreglarlo (Fase 1).');

        $producto = $this->crearProducto(stock: 0);
        $datos = $this->datosCompra([[$producto, 2]]);
        $datos['arrayidproducto'][] = 999999; // producto inexistente en la 2.ª línea
        $datos['arraycantidad'][] = 1;
        $datos['arrayprecioCompra'][] = '10';
        $datos['arrayprecioVenta'][] = '15';

        $this->post(route('compras.store'), $datos);

        $this->assertDatabaseCount('compras', 0);
        $this->assertSame(0, $producto->fresh()->stock);
    }

    public function test_eliminar_compra_descuenta_stock(): void
    {
        $this->markTestSkipped('Bug conocido, punto 10 de la revisión: se activa al arreglarlo (Fase 1).');

        $producto = $this->crearProducto(stock: 0);
        $this->post(route('compras.store'), $this->datosCompra([[$producto, 4]]));
        $this->delete(route('compras.destroy', Compra::sole()));

        $this->assertSame(0, $producto->fresh()->stock);
    }

    public function test_ver_compra(): void
    {
        $this->markTestSkipped('Bug conocido, punto 11 de la revisión (error 500): se activa al arreglarlo (Fase 1).');

        $producto = $this->crearProducto();
        $this->post(route('compras.store'), $this->datosCompra([[$producto, 1]]));

        $this->get(route('compras.show', Compra::sole()))->assertOk();
    }
}
