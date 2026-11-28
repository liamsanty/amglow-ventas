<?php

namespace Tests\Feature;

use App\Models\Caja;
use App\Models\Movimiento;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaDatosBase;
use Tests\TestCase;

/**
 * Punto 13 de la revisión (caja): apertura, movimientos de venta, retiros y cierre.
 */
class CajaTest extends TestCase
{
    use CreaDatosBase;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearDatosBase();
        $this->actingAs($this->usuario);
    }

    private function cerrarCajaDePrueba(): void
    {
        Caja::whereKey($this->cajaId)->update(['estado' => 0, 'horaFec_cerrado' => now()]);
    }

    public function test_venta_deja_movimiento_con_su_metodo_de_pago(): void
    {
        $producto = $this->crearProductoConPrecio(1000, stock: 5);

        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 2]], 'V-T', 'TARJETA'))
            ->assertSessionHas('success');

        $venta = Venta::sole();
        $this->assertSame('TARJETA', $venta->metodo_pago);
        $this->assertSame($this->cajaId, (int) $venta->caja_id);

        $mov = Movimiento::sole();
        $this->assertSame('VENTA', $mov->tipo);
        $this->assertSame('TARJETA', $mov->metodo_pago);
        $this->assertEquals(2380, $mov->monto); // 2 x 1.000 + IVA
        $this->assertSame($venta->id, $mov->venta_id);
    }

    public function test_sin_caja_abierta_no_se_vende(): void
    {
        $this->cerrarCajaDePrueba();
        $producto = $this->crearProductoConPrecio(1000, stock: 5);

        $this->get(route('ventas.create'))->assertOk()->assertSee('No hay caja abierta');

        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 1]]))
            ->assertSessionHasErrors('caja');

        $this->assertDatabaseCount('ventas', 0);
        $this->assertSame(5, $producto->fresh()->stock);
    }

    public function test_metodo_de_pago_invalido(): void
    {
        $producto = $this->crearProductoConPrecio(1000, stock: 5);

        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 1]], 'V-1', 'BITCOIN'))
            ->assertSessionHasErrors('metodo_pago');
    }

    public function test_abrir_caja_solo_si_no_hay_otra_abierta(): void
    {
        $this->post(route('cajas.store'), ['saldo_inicial' => 50000])
            ->assertSessionHasErrors('saldo_inicial');

        $this->cerrarCajaDePrueba();

        $this->post(route('cajas.store'), ['saldo_inicial' => 50000])->assertRedirect();
        $nueva = Caja::latest('id')->first();
        $this->assertTrue($nueva->estaAbierta());
        $this->assertEquals(50000, $nueva->saldo_inicial);
        $this->assertSame($this->usuario->id, (int) $nueva->user_id);
    }

    public function test_resumen_retiro_anulacion_y_cierre(): void
    {
        Caja::whereKey($this->cajaId)->update(['saldo_inicial' => 10000]);
        $producto = $this->crearProductoConPrecio(1000, stock: 10);

        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 5]], 'V-EF'));           // 5.950 efectivo
        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 1]], 'V-TR', 'TRANSFERENCIA')); // 1.190
        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 1]], 'V-AN'));           // 1.190, se anula
        $this->delete(route('ventas.destroy', Venta::where('numero_comprobante', 'V-AN')->sole()));

        // efectivo = 10.000 + 5.950 + 1.190 - 1.190 = 15.950
        $this->post(route('cajas.retirar', $this->cajaId), ['monto' => 20000, 'descripcion' => 'Demasiado'])
            ->assertSessionHasErrors('monto');
        $this->post(route('cajas.retirar', $this->cajaId), ['monto' => 5950, 'descripcion' => 'Pago proveedor'])
            ->assertSessionHas('success');

        $this->get(route('cajas.show', $this->cajaId))
            ->assertOk()
            ->assertSee('$10.000')   // efectivo esperado
            ->assertSee('Retiro: Pago proveedor');

        $this->post(route('cajas.cerrar', $this->cajaId), ['efectivo_contado' => 9500])
            ->assertSessionHas('success');

        $caja = Caja::find($this->cajaId);
        $this->assertFalse($caja->estaAbierta());
        $this->assertEquals(10000, $caja->saldo_esperado);
        $this->assertEquals(9500, $caja->saldo_final);

        // Cerrada: ni retiros ni otro cierre
        $this->post(route('cajas.retirar', $this->cajaId), ['monto' => 1, 'descripcion' => 'x'])
            ->assertSessionHasErrors('caja');
        $this->post(route('cajas.cerrar', $this->cajaId), ['efectivo_contado' => 1])
            ->assertSessionHasErrors('caja');
    }

    public function test_listado_de_cajas(): void
    {
        $this->get(route('cajas.index'))
            ->assertOk()
            ->assertSee('Caja de prueba')
            ->assertSee('Abierta');
    }

    /** Punto 42: cerrar caja confirma con un modal, no con confirm() del navegador. */
    public function test_cerrar_caja_confirma_con_modal(): void
    {
        $this->get(route('cajas.show', $this->cajaId))
            ->assertOk()
            ->assertDontSee('confirm(', false)
            ->assertSee('data-bs-target="#modal-cerrar-caja"', false)
            ->assertSee('form="form-cerrar-caja"', false);
    }

    public function test_vendedor_puede_abrir_y_cerrar_caja(): void
    {
        $this->cerrarCajaDePrueba();
        $vendedor = User::factory()->create(['estado' => 1]);
        $vendedor->assignRole('Vendedor');
        $this->actingAs($vendedor);

        $this->get(route('cajas.index'))->assertOk();
        $this->post(route('cajas.store'), ['saldo_inicial' => 0])->assertRedirect();
        $caja = Caja::latest('id')->first();
        $this->post(route('cajas.cerrar', $caja), ['efectivo_contado' => 0])->assertSessionHas('success');
    }

    public function test_anular_venta_vieja_sin_movimiento_no_toca_la_caja(): void
    {
        $producto = $this->crearProductoConPrecio(1000, stock: 10);
        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 1]], 'V-VIEJA'));
        Movimiento::query()->delete(); // como las ventas de antes del módulo de caja

        $this->delete(route('ventas.destroy', Venta::sole()))->assertSessionHas('success');

        $this->assertSame(0, (int) Venta::sole()->estado);
        $this->assertDatabaseCount('movimientos', 0);
    }

    public function test_anular_venta_pide_caja_abierta_y_no_toca_cajas_cerradas(): void
    {
        $producto = $this->crearProductoConPrecio(1000, stock: 10);
        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 1]], 'V-1'));
        $this->cerrarCajaDePrueba();

        $this->delete(route('ventas.destroy', Venta::sole()))
            ->assertSessionHas('error', 'Para anular esta venta hay que abrir la caja: el dinero se devuelve desde la caja abierta.');

        $this->assertSame(1, (int) Venta::sole()->estado);
        $this->assertSame(9, $producto->fresh()->stock); // la transacción no dejó nada a medias
        $this->assertSame(0, Movimiento::where('tipo', 'ANULACION')->count());

        // Con caja nueva abierta, la devolución sale de ella
        $this->post(route('cajas.store'), ['saldo_inicial' => 5000]);
        $this->delete(route('ventas.destroy', Venta::sole()))->assertSessionHas('success');
        $this->assertSame(Caja::latest('id')->value('id'), (int) Movimiento::where('tipo', 'ANULACION')->sole()->caja_id);
    }

    public function test_anular_en_efectivo_exige_que_alcance_el_efectivo(): void
    {
        $producto = $this->crearProductoConPrecio(1000, stock: 10);
        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 1]], 'V-1')); // 1.190 en efectivo
        $this->post(route('cajas.retirar', $this->cajaId), ['monto' => 1000, 'descripcion' => 'Pago']);

        $this->delete(route('ventas.destroy', Venta::sole()))
            ->assertSessionHas('error', 'En caja hay $190 en efectivo: no alcanza para devolver esta venta ($1.190).');
        $this->assertSame(1, (int) Venta::sole()->estado);

        // Por transferencia no sale efectivo de la caja: se puede anular igual
        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 5]], 'V-2', 'TRANSFERENCIA'));
        $this->delete(route('ventas.destroy', Venta::where('numero_comprobante', 'V-2')->sole()))
            ->assertSessionHas('success');
    }
}
