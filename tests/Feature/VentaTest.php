<?php

namespace Tests\Feature;

use App\Models\User;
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
        $producto = $this->crearProductoConPrecio(25, stock: 10);

        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 3]]))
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
        $a = $this->crearProductoConPrecio(10, stock: 5);
        $b = $this->crearProductoConPrecio(10, stock: 8);

        $this->post(route('ventas.store'), $this->datosVenta([[$a, 2], [$b, 8]]))
            ->assertSessionHas('success');

        $this->assertSame(3, $a->fresh()->stock);
        $this->assertSame(0, $b->fresh()->stock);
        $this->assertDatabaseCount('producto_venta', 2);
    }

    public function test_stock_insuficiente_no_guarda_nada(): void
    {
        $a = $this->crearProductoConPrecio(10, stock: 5);
        $b = $this->crearProductoConPrecio(10, stock: 1);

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
        $producto = $this->crearProductoConPrecio(10, stock: 10);

        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 1]], 'V-0001'));
        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 1]], 'V-0001'))
            ->assertSessionHasErrors('numero_comprobante');

        $this->assertDatabaseCount('ventas', 1);
        $this->assertSame(9, $producto->fresh()->stock);
    }

    public function test_faltan_datos_obligatorios(): void
    {
        $this->post(route('ventas.store'), [])
            ->assertSessionHasErrors(['fecha_hora', 'numero_comprobante', 'cliente_id', 'comprobante_id', 'arrayidproducto']);
    }

    public function test_eliminar_venta_la_oculta_del_listado(): void
    {
        $producto = $this->crearProductoConPrecio(10, stock: 10);
        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 1]], 'V-OCULTA'));

        $this->get(route('ventas.index'))->assertSee('V-OCULTA');
        $this->delete(route('ventas.destroy', Venta::sole()))->assertRedirect(route('ventas.index'));
        $this->get(route('ventas.index'))->assertDontSee('V-OCULTA');
    }

    public function test_ver_venta(): void
    {
        $producto = $this->crearProductoConPrecio(10, stock: 10);
        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 1]]));

        $this->get(route('ventas.show', Venta::sole()))->assertOk();
    }

    // Punto 1: totales < $1.000 se guardaban x1000
    public function test_total_e_iva_los_calcula_el_servidor(): void
    {
        $producto = $this->crearProductoConPrecio(100, stock: 10);
        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 1]]))
            ->assertSessionHas('success');

        $venta = Venta::sole();
        $this->assertEquals(19, $venta->impuesto);
        $this->assertEquals(119, $venta->total);
    }

    public function test_total_con_decimales_y_descuento(): void
    {
        $a = $this->crearProductoConPrecio(1500.5, stock: 10);
        $b = $this->crearProductoConPrecio(99.99, stock: 10);

        // (2 x 1500,50 - 1,00) + 3 x 99,99 = 3000 + 299,97 = 3299,97 ; IVA 626,99
        $this->post(route('ventas.store'), $this->datosVenta([[$a, 2, 1], [$b, 3]]))
            ->assertSessionHas('success');

        $venta = Venta::sole();
        $this->assertEquals(626.99, $venta->impuesto);
        $this->assertEquals(3926.96, $venta->total);
        $this->assertDatabaseHas('producto_venta', ['producto_id' => $a->id, 'precio_venta' => 1500.5, 'descuento' => 1]);
    }

    // Punto 2: ventas de $1.000.000 o más no pasaban
    public function test_venta_de_mas_de_un_millon(): void
    {
        $producto = $this->crearProductoConPrecio(1000000, stock: 5);
        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 2]]))
            ->assertSessionHas('success');

        $this->assertEquals(2380000, Venta::sole()->total);
    }

    // Punto 6: el servidor no se fía del precio, total ni usuario que manda el navegador
    public function test_ignora_precio_total_y_usuario_del_navegador(): void
    {
        $otro = User::factory()->create();
        $producto = $this->crearProductoConPrecio(50, stock: 10);

        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 2]]) + [
            'arrayprecioventa' => [1],
            'total' => '1',
            'impuesto' => '0',
            'user_id' => $otro->id,
        ])->assertSessionHas('success');

        $venta = Venta::sole();
        $this->assertEquals(119, $venta->total);
        $this->assertSame($this->usuario->id, $venta->user_id);
        $this->assertDatabaseHas('producto_venta', ['producto_id' => $producto->id, 'precio_venta' => 50]);
    }

    public function test_usa_el_precio_de_la_compra_mas_reciente(): void
    {
        $producto = $this->crearProductoConPrecio(10, stock: 10);
        $this->ponerPrecioVenta($producto, 20);

        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 1]]));

        $this->assertDatabaseHas('producto_venta', ['producto_id' => $producto->id, 'precio_venta' => 20]);
    }

    public function test_descuento_mayor_que_el_valor_no_se_acepta(): void
    {
        $producto = $this->crearProductoConPrecio(10, stock: 10);

        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 2, 21]]))
            ->assertSessionHasErrors('arraydescuento');

        $this->assertDatabaseCount('ventas', 0);
        $this->assertSame(10, $producto->fresh()->stock);
    }

    public function test_producto_sin_precio_no_se_vende(): void
    {
        $producto = $this->crearProducto(stock: 10);

        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 1]]))
            ->assertSessionHasErrors('arrayidproducto');

        $this->assertDatabaseCount('ventas', 0);
    }

    public function test_cantidad_invalida_no_se_acepta(): void
    {
        $producto = $this->crearProductoConPrecio(10, stock: 10);

        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 0]]))
            ->assertSessionHasErrors('arraycantidad.0');

        $this->assertDatabaseCount('ventas', 0);
    }

    // Punto 4: eliminar una venta no devolvía el stock
    public function test_eliminar_venta_devuelve_stock(): void
    {
        $a = $this->crearProductoConPrecio(10, stock: 10);
        $b = $this->crearProductoConPrecio(10, stock: 5);
        $this->post(route('ventas.store'), $this->datosVenta([[$a, 4], [$b, 5]]));
        $this->assertSame(6, $a->fresh()->stock);

        $this->delete(route('ventas.destroy', Venta::sole()))
            ->assertSessionHas('success');

        $this->assertSame(10, $a->fresh()->stock);
        $this->assertSame(5, $b->fresh()->stock);
        $this->assertSame(0, (int) Venta::sole()->estado);
    }

    public function test_eliminar_dos_veces_no_devuelve_stock_de_mas(): void
    {
        $producto = $this->crearProductoConPrecio(10, stock: 10);
        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 4]]));
        $venta = Venta::sole();

        $this->delete(route('ventas.destroy', $venta));
        $this->delete(route('ventas.destroy', $venta));

        $this->assertSame(10, $producto->fresh()->stock);
    }

    // Punto 5: el mismo producto en dos líneas guardaba una sola, pero el stock bajaba por ambas
    public function test_mismo_producto_dos_veces_cuadra_detalle_y_stock(): void
    {
        $producto = $this->crearProductoConPrecio(10, stock: 10);
        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 2, 1], [$producto, 3, 2]]))
            ->assertSessionHas('success');

        $vendido = (int) \DB::table('producto_venta')->where('producto_id', $producto->id)->sum('cantidad');
        $this->assertSame(5, $vendido);
        $this->assertSame(5, $producto->fresh()->stock);
        $this->assertDatabaseHas('producto_venta', ['producto_id' => $producto->id, 'cantidad' => 5, 'descuento' => 3]);
        $this->assertDatabaseCount('producto_venta', 1);

        // (5 x 10 - 3) = 47 ; IVA 8,93
        $this->assertEquals(55.93, Venta::sole()->total);
    }

    public function test_producto_repetido_revisa_stock_con_la_suma(): void
    {
        $producto = $this->crearProductoConPrecio(10, stock: 4);

        // Cada línea alcanza sola, pero juntas piden 5
        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 2], [$producto, 3]]))
            ->assertSessionHas('error');

        $this->assertSame(4, $producto->fresh()->stock);
        $this->assertDatabaseCount('ventas', 0);
    }

    // Punto 7: en "Nueva venta" salían productos repetidos
    public function test_nueva_venta_muestra_cada_producto_una_vez_con_su_ultimo_precio(): void
    {
        $producto = $this->crearProductoConPrecio(10, stock: 5);
        $this->ponerPrecioVenta($producto, 20); // otra compra, mismo segundo
        $sinPrecio = $this->crearProducto(stock: 5);
        $agotado = $this->crearProductoConPrecio(10, stock: 0);

        $html = $this->get(route('ventas.create'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'value="'.$producto->id.'-5-'));
        $this->assertStringContainsString('value="'.$producto->id.'-5-20"', $html);
        $this->assertStringNotContainsString('value="'.$sinPrecio->id.'-', $html);
        $this->assertStringNotContainsString('value="'.$agotado->id.'-', $html);
    }
}
