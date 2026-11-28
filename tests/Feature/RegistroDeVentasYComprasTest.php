<?php

namespace Tests\Feature;

use App\Models\Compra;
use App\Models\Venta;
use App\Services\KardexService;
use App\Services\VentaService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreaDatosBase;
use Tests\TestCase;

/**
 * Arreglos de la revisión final en el registro de ventas y compras.
 */
class RegistroDeVentasYComprasTest extends TestCase
{
    use CreaDatosBase;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearDatosBase();
        $this->actingAs($this->usuario);
    }

    public function test_compra_anulada_no_cuenta_para_precio_ni_costo(): void
    {
        $producto = $this->crearProductoConPrecio(20, stock: 10);
        $this->ponerPrecioVenta($producto, 2); // compra con el precio mal...
        DB::table('compras')->where('id', DB::table('compras')->max('id'))->update(['estado' => 0]); // ...y anulada

        $this->assertSame([$producto->id => 20.0], app(VentaService::class)->preciosVigentes([$producto->id]));
        $this->assertSame(20.0, app(KardexService::class)->costoActual($producto->id));

        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 1]]));
        $this->assertDatabaseHas('producto_venta', ['producto_id' => $producto->id, 'precio_venta' => 20]);
    }

    public function test_la_fecha_la_pone_el_servidor(): void
    {
        $producto = $this->crearProductoConPrecio(10, stock: 10);

        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 1]]) + ['fecha_hora' => '2020-01-01 08:00:00'])
            ->assertRedirect(route('ventas.index'));
        $this->post(route('compras.store'), $this->datosCompra([[$producto, 1]]) + ['fecha_hora' => '2020-01-01 08:00:00'])
            ->assertRedirect(route('compras.index'));

        $this->assertTrue(Carbon::parse(Venta::sole()->fecha_hora)->isToday());
        $this->assertTrue(Carbon::parse(Compra::where('numero_comprobante', 'C-0001')->sole()->fecha_hora)->isToday());
    }

    public function test_producto_desactivado_no_se_vende_ni_se_compra(): void
    {
        $producto = $this->crearProductoConPrecio(10, stock: 10);
        $producto->update(['estado' => 0]);

        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 1]]))
            ->assertSessionHasErrors('arrayidproducto.0');
        $this->post(route('compras.store'), $this->datosCompra([[$producto, 1]]))
            ->assertSessionHasErrors('arrayidproducto.0');

        $this->assertSame(10, $producto->fresh()->stock);
    }

    public function test_cantidad_tiene_tope(): void
    {
        $producto = $this->crearProductoConPrecio(10, stock: 10);

        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 1000001]]))
            ->assertSessionHasErrors('arraycantidad.0');
        $this->post(route('compras.store'), $this->datosCompra([[$producto, 1000001]]))
            ->assertSessionHasErrors('arraycantidad.0');
    }

    public function test_numero_de_comprobante_repetido_lo_frena_la_base(): void
    {
        $producto = $this->crearProductoConPrecio(10, stock: 10);
        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 1]], 'V-DOBLE'));

        // Como si el segundo envío hubiera pasado la validación al mismo tiempo que el primero
        $this->expectException(QueryException::class);
        DB::table('ventas')->insert(Venta::sole()->only([
            'numero_comprobante', 'fecha_hora', 'impuesto', 'total', 'cliente_id', 'user_id', 'comprobante_id',
        ]));
    }

    public function test_falta_de_stock_se_avisa_con_el_nombre_del_producto(): void
    {
        $producto = $this->crearProductoConPrecio(10, stock: 1);

        // Se salta la validación del formulario para llegar a la revisión dentro de la transacción
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage("No hay stock suficiente de {$producto->nombre}: quedan 1.");

        app(VentaService::class)->registrar(
            ['numero_comprobante' => 'V-X', 'cliente_id' => $this->clienteId, 'comprobante_id' => $this->comprobanteId, 'metodo_pago' => 'EFECTIVO'],
            $this->usuario->id,
            ['producto_id' => [$producto->id], 'cantidad' => [2], 'descuento' => [0]],
        );
    }

    public function test_total_de_compra_de_mas_de_cien_millones(): void
    {
        $producto = $this->crearProducto(stock: 0);

        $this->post(route('compras.store'), $this->datosCompra([[$producto, 20, '6000000', '7000000']]))
            ->assertRedirect(route('compras.index'));

        $this->assertDatabaseHas('compras', ['numero_comprobante' => 'C-0001', 'total' => 120000000]);
    }
}
