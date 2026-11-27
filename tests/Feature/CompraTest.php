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

    public function test_total_lo_calcula_el_servidor(): void
    {
        $a = $this->crearProducto();
        $b = $this->crearProducto();

        // 3 x 1500 + 2 x 250,25 = 5000,50 ; lo que mande el navegador en total no se usa
        $this->post(route('compras.store'), $this->datosCompra([[$a, 3, '1500', '2000'], [$b, 2, '250.25', '300']]) + ['total' => '1'])
            ->assertSessionHas('success');

        $this->assertEquals(5000.5, Compra::sole()->total);
        $this->assertEquals(0, Compra::sole()->impuesto);
    }

    public function test_precio_de_venta_debe_ser_mayor_que_el_de_compra(): void
    {
        $producto = $this->crearProducto(stock: 0);

        $this->post(route('compras.store'), $this->datosCompra([[$producto, 1, '2000', '1500']]))
            ->assertSessionHasErrors('arrayprecioVenta.0');

        $this->assertDatabaseCount('compras', 0);
    }

    public function test_compra_sin_productos_no_se_acepta(): void
    {
        $this->post(route('compras.store'), $this->datosCompra([]))
            ->assertSessionHasErrors('arrayidproducto');
    }

    public function test_mismo_producto_dos_veces_suma_en_una_linea(): void
    {
        $producto = $this->crearProducto(stock: 0);

        $this->post(route('compras.store'), $this->datosCompra([[$producto, 2, '10', '15'], [$producto, 3, '12', '18']]))
            ->assertSessionHas('success');

        $this->assertSame(5, $producto->fresh()->stock);
        $this->assertDatabaseCount('compra_producto', 1);
        $this->assertDatabaseHas('compra_producto', ['cantidad' => 5, 'precio_compra' => 12, 'precio_venta' => 18]);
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
            ->assertSessionHasErrors(['proveedore_id', 'comprobante_id', 'numero_comprobante', 'fecha_hora', 'arrayidproducto']);
    }

    public function test_compra_hace_aparecer_el_producto_en_nueva_venta(): void
    {
        $producto = $this->crearProducto(stock: 0, nombre: 'Crema hidratante');

        $this->get(route('ventas.create'))->assertDontSee('Crema hidratante');
        $this->post(route('compras.store'), $this->datosCompra([[$producto, 3]]));
        $this->get(route('ventas.create'))->assertOk()->assertSee('Crema hidratante');
    }

    // Punto 8: los decimales quedaban x10 (1500.5 -> 15005)
    public function test_precios_con_decimales(): void
    {
        $producto = $this->crearProducto();
        $this->post(route('compras.store'), $this->datosCompra([[$producto, 2, '1500.5', '2000.75']]))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('compra_producto', ['precio_compra' => 1500.5, 'precio_venta' => 2000.75]);
        $this->assertEquals(3001, Compra::sole()->total);
    }

    public function test_producto_inexistente_no_guarda_nada(): void
    {
        $producto = $this->crearProducto(stock: 0);
        $datos = $this->datosCompra([[$producto, 2]]);
        $datos['arrayidproducto'][] = 999999; // producto inexistente en la 2.ª línea
        $datos['arraycantidad'][] = 1;
        $datos['arrayprecioCompra'][] = '10';
        $datos['arrayprecioVenta'][] = '15';

        $this->post(route('compras.store'), $datos)->assertSessionHasErrors('arrayidproducto.1');

        $this->assertDatabaseCount('compras', 0);
        $this->assertSame(0, $producto->fresh()->stock);
    }

    // Puntos 9 y 12: un error a mitad de camino no deja la compra a medias y se avisa
    public function test_compra_con_error_no_queda_a_medias(): void
    {
        $a = $this->crearProducto(stock: 0);
        $b = $this->crearProducto(stock: 0);

        // Falla al guardar la 2.ª línea, cuando la compra y la 1.ª ya se escribieron
        \DB::listen(function ($query) use ($b) {
            if (str_starts_with($query->sql, 'insert into `compra_producto`') && in_array($b->id, $query->bindings, true)) {
                throw new \RuntimeException('Falla simulada');
            }
        });

        $this->from(route('compras.create'))
            ->post(route('compras.store'), $this->datosCompra([[$a, 2], [$b, 3]], 'C-FALLA'))
            ->assertRedirect(route('compras.create'))
            ->assertSessionHas('error')
            ->assertSessionHasInput('numero_comprobante', 'C-FALLA');

        $this->assertDatabaseCount('compras', 0);
        $this->assertDatabaseCount('compra_producto', 0);
        $this->assertSame(0, $a->fresh()->stock);
    }

    // Punto 10: eliminar una compra no descontaba el stock
    public function test_eliminar_compra_descuenta_stock(): void
    {
        $producto = $this->crearProducto(stock: 0);
        $this->post(route('compras.store'), $this->datosCompra([[$producto, 4]]));
        $compra = Compra::sole();

        $this->delete(route('compras.destroy', $compra))->assertSessionHas('success');
        $this->delete(route('compras.destroy', $compra)); // la segunda vez no descuenta de nuevo

        $this->assertSame(0, $producto->fresh()->stock);
        $this->assertSame(0, (int) $compra->fresh()->estado);
    }

    public function test_no_se_elimina_compra_si_ya_se_vendio_la_mercancia(): void
    {
        $producto = $this->crearProducto(stock: 0);
        $this->post(route('compras.store'), $this->datosCompra([[$producto, 4]]));
        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 3]]))->assertSessionHas('success');

        $this->delete(route('compras.destroy', Compra::sole()))->assertSessionHas('error');

        $this->assertSame(1, $producto->fresh()->stock);
        $this->assertSame(1, (int) Compra::sole()->estado);
    }

    // Punto 11 (error 500 por una columna que no existe) y 25 (faltaba el precio de venta)
    public function test_ver_compra(): void
    {
        $producto = $this->crearProducto(nombre: 'Crema de manos');
        $this->post(route('compras.store'), $this->datosCompra([[$producto, 3, '1500.5', '2750.25']]));

        $this->get(route('compras.show', Compra::sole()))
            ->assertOk()
            ->assertSeeInOrder(['Crema de manos', '3', '1500.50', '2750.25']);
    }
}
