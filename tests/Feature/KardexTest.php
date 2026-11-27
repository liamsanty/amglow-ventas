<?php

namespace Tests\Feature;

use App\Models\Compra;
use App\Models\Kardex;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaDatosBase;
use Tests\TestCase;

/**
 * Puntos 13 y 14 de la revisión: cada cambio de stock queda en el kardex y
 * el inventario se puede consultar y ajustar.
 */
class KardexTest extends TestCase
{
    use CreaDatosBase;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearDatosBase();
        $this->actingAs($this->usuario);
    }

    public function test_compra_anota_entrada_con_su_costo(): void
    {
        $producto = $this->crearProducto(stock: 2);

        $this->post(route('compras.store'), $this->datosCompra([[$producto, 5, '1500', '2000']], 'C-77'))
            ->assertSessionHas('success');

        $mov = Kardex::sole();
        $this->assertSame('COMPRA', $mov->tipo_transacion);
        $this->assertSame(5, $mov->entrada);
        $this->assertNull($mov->salida);
        $this->assertSame(7, $mov->saldo);
        $this->assertEquals(1500, $mov->costo_unitario);
        $this->assertSame('Compra C-77', $mov->descripcion_transaccion);
        $this->assertSame($this->usuario->id, $mov->user_id);
    }

    public function test_venta_anota_salida_con_el_costo_de_compra(): void
    {
        $producto = $this->crearProducto(stock: 10);
        $this->ponerPrecioVenta($producto, 25);

        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 3]], 'V-9'))
            ->assertSessionHas('success');

        $mov = Kardex::sole();
        $this->assertSame('VENTA', $mov->tipo_transacion);
        $this->assertSame(3, $mov->salida);
        $this->assertSame(7, $mov->saldo);
        $this->assertEquals(25, $mov->costo_unitario);
        $this->assertSame('Venta V-9', $mov->descripcion_transaccion);
    }

    public function test_venta_fallida_no_deja_kardex(): void
    {
        $a = $this->crearProductoConPrecio(10, stock: 5);
        $b = $this->crearProductoConPrecio(10, stock: 1);

        $this->post(route('ventas.store'), $this->datosVenta([[$a, 2], [$b, 3]]));

        $this->assertDatabaseCount('kardex', 0);
    }

    public function test_anular_venta_y_compra_anota_el_regreso(): void
    {
        $producto = $this->crearProductoConPrecio(25, stock: 10);

        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 4]]));
        $this->delete(route('ventas.destroy', Venta::sole()));

        $this->post(route('compras.store'), $this->datosCompra([[$producto, 6, '20', '25']], 'C-ANULAR'));
        $this->delete(route('compras.destroy', Compra::where('numero_comprobante', 'C-ANULAR')->sole()));

        $tipos = Kardex::orderBy('id')->get(['tipo_transacion', 'entrada', 'salida', 'saldo'])
            ->map(fn ($m) => [$m->tipo_transacion, $m->entrada, $m->salida, $m->saldo])
            ->all();

        $this->assertSame([
            ['VENTA', null, 4, 6],
            ['ANULACION_VENTA', 4, null, 10],
            ['COMPRA', 6, null, 16],
            ['ANULACION_COMPRA', null, 6, 10],
        ], $tipos);
        $this->assertSame(10, $producto->fresh()->stock);
    }

    public function test_pantalla_de_inventario_y_kardex(): void
    {
        $producto = $this->crearProductoConPrecio(1200, stock: 3);
        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 1]], 'V-PANTALLA'));

        $this->get(route('inventario.index'))
            ->assertOk()
            ->assertSee($producto->nombre)
            ->assertSee('$2.400'); // 2 en stock x costo 1.200

        $this->get(route('inventario.kardex', $producto))
            ->assertOk()
            ->assertSee('V-PANTALLA');
    }

    public function test_ajuste_de_entrada_y_salida(): void
    {
        $producto = $this->crearProducto(stock: 5);

        $this->post(route('inventario.guardarAjuste', $producto), [
            'sentido' => 'salida', 'cantidad' => 2, 'motivo' => 'Se rompieron',
        ])->assertRedirect(route('inventario.kardex', $producto));
        $this->post(route('inventario.guardarAjuste', $producto), [
            'sentido' => 'entrada', 'cantidad' => 10, 'motivo' => 'Conteo físico',
        ]);

        $this->assertSame(13, $producto->fresh()->stock);
        $this->assertDatabaseHas('kardex', ['tipo_transacion' => 'AJUSTE', 'salida' => 2, 'saldo' => 3, 'descripcion_transaccion' => 'Ajuste: Se rompieron']);
        $this->assertDatabaseHas('kardex', ['tipo_transacion' => 'AJUSTE', 'entrada' => 10, 'saldo' => 13]);
    }

    public function test_ajuste_no_deja_stock_negativo(): void
    {
        $producto = $this->crearProducto(stock: 2);

        $this->post(route('inventario.guardarAjuste', $producto), [
            'sentido' => 'salida', 'cantidad' => 3, 'motivo' => 'Pérdida',
        ])->assertSessionHasErrors('cantidad');

        $this->assertSame(2, $producto->fresh()->stock);
        $this->assertDatabaseCount('kardex', 0);
    }

    public function test_ajuste_pide_motivo_y_cantidad(): void
    {
        $producto = $this->crearProducto(stock: 2);

        $this->post(route('inventario.guardarAjuste', $producto), ['sentido' => 'entrada'])
            ->assertSessionHasErrors(['cantidad', 'motivo']);
    }

    public function test_vendedor_no_ve_ni_ajusta_inventario(): void
    {
        $vendedor = User::factory()->create(['estado' => 1]);
        $vendedor->assignRole('Vendedor');
        $producto = $this->crearProducto(stock: 2);

        $this->actingAs($vendedor);
        $this->get(route('inventario.index'))->assertForbidden();
        $this->get(route('inventario.kardex', $producto))->assertForbidden();
        $this->post(route('inventario.guardarAjuste', $producto), [
            'sentido' => 'entrada', 'cantidad' => 1, 'motivo' => 'x',
        ])->assertForbidden();
    }
}
