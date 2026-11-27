<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreaDatosBase;
use Tests\TestCase;

/**
 * Punto 30: indicadores del panel. Punto 31: ficha del cliente.
 */
class PanelYClienteTest extends TestCase
{
    use CreaDatosBase;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearDatosBase();
        $this->actingAs($this->usuario);
    }

    public function test_panel_muestra_ventas_caja_stock_bajo_y_mas_vendidos(): void
    {
        $producto = $this->crearProductoConPrecio(16000, stock: 10);
        $this->crearProducto(stock: 2, nombre: 'Labial casi agotado');
        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 2, 1000]], 'V-PANEL'));
        // una anulada no cuenta
        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 1]], 'V-ANULADA'));
        $this->delete(route('ventas.destroy', Venta::where('numero_comprobante', 'V-ANULADA')->sole()));

        $this->get(route('panel'))
            ->assertOk()
            ->assertSeeInOrder(['Ventas de hoy', '$36.890', '1 venta'])
            ->assertSee('Caja de prueba')
            ->assertSeeInOrder(['Productos por agotarse', 'Labial casi agotado (2)'])
            ->assertSeeInOrder(['Más vendidos del mes', 'Producto de prueba', '$31.000'])
            ->assertSee('Últimas ventas');
    }

    public function test_panel_avisa_si_no_hay_caja_abierta(): void
    {
        DB::table('cajas')->update(['estado' => 0, 'horaFec_cerrado' => now()]);

        $this->get(route('panel'))->assertOk()->assertSee('Sin caja abierta');
    }

    public function test_panel_no_muestra_la_caja_sin_permiso(): void
    {
        $vendedor = User::factory()->create(['estado' => 1]);
        $vendedor->assignRole('Vendedor');
        $vendedor->roles->first()->revokePermissionTo('ver-caja');

        $this->actingAs($vendedor)->get(route('panel'))
            ->assertOk()
            ->assertSee('Ventas de hoy')
            ->assertDontSee('Sin caja abierta')
            ->assertDontSee('Efectivo esperado');
    }

    public function test_ficha_del_cliente_con_sus_compras(): void
    {
        $producto = $this->crearProductoConPrecio(16000, stock: 10);
        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 2, 1000]], 'V-FICHA'));

        $this->get(route('clientes.show', $this->clienteId))
            ->assertOk()
            ->assertSee('Cliente de prueba')
            ->assertSee('V-FICHA')
            ->assertSee('$36.890');

        $this->get(route('clientes.index'))->assertSee(route('clientes.show', $this->clienteId));
    }
}
