<?php

namespace Tests\Feature;

use App\Models\Venta;
use App\Services\VentaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreaDatosBase;
use Tests\TestCase;

/**
 * Detalle de la venta, su PDF, la lista y el reporte por producto.
 */
class DetalleVentaTest extends TestCase
{
    use CreaDatosBase;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearDatosBase();
        $this->actingAs($this->usuario);
    }

    /** Venta de 2 × $16.000 con $1.000 de descuento: subtotal 31.000, IVA 5.890, total 36.890. */
    private function venderConDescuento(string $numero = 'V-0001'): Venta
    {
        $producto = $this->crearProductoConPrecio(16000, stock: 10);
        $this->post(route('ventas.store'), $this->datosVenta([[$producto, 2, 1000]], $numero, 'TRANSFERENCIA'))
            ->assertSessionHas('success');

        return Venta::where('numero_comprobante', $numero)->sole();
    }

    /** Punto 24: el detalle mostraba el descuento vacío y sumas calculadas en el navegador. */
    public function test_ver_venta_muestra_descuento_subtotal_iva_y_total(): void
    {
        $venta = $this->venderConDescuento();

        $this->assertSame(31000.0, $venta->subtotal);

        $this->get(route('ventas.show', $venta))
            ->assertOk()
            ->assertSeeInOrder(['$16.000', '$1.000', '$31.000'])
            ->assertSeeInOrder(['Sumas:', '$31.000', 'IVA:', '$5.890', 'Total:', '$36.890']);
    }

    /** Puntos 24 y 35: el PDF fallaba ($venta->subtotal) y no mostraba el tipo de comprobante. */
    public function test_pdf_de_la_venta(): void
    {
        $venta = $this->venderConDescuento();
        $this->crearEmpresa();

        $html = view('repdf.comprobante-venta', [
            'venta' => $venta->load('productos'),
            'empresa' => DB::table('empresa')->first(),
        ])->render();

        $this->assertStringContainsString('FACTURA', $html);
        $this->assertStringContainsString('$31.000', $html);
        $this->assertStringContainsString('$5.890', $html);
        $this->assertStringContainsString('$36.890', $html);
        $this->assertStringContainsString('Transferencia', $html);

        $this->get(route('export.pdf-comprobante-venta', ['id' => Crypt::encrypt($venta->id)]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    /** Punto 41: la columna Vendedor salía vacía. */
    public function test_lista_de_ventas_muestra_el_vendedor(): void
    {
        $this->usuario->update(['name' => 'Vendedora Ana']);
        $this->venderConDescuento();

        $this->get(route('ventas.index'))->assertOk()->assertSee('Vendedora Ana');
    }

    /** Punto 26: el reporte por producto sumaba también las ventas anuladas. */
    public function test_reporte_por_producto_no_cuenta_ventas_anuladas(): void
    {
        $this->crearEmpresa();
        $activa = $this->venderConDescuento('V-ACTIVA');
        $anulada = $this->venderConDescuento('V-ANULADA');
        $this->delete(route('ventas.destroy', $anulada));

        $resumen = app(VentaService::class)->resumenPorProducto(null, null);

        $this->assertCount(1, $resumen);
        $this->assertEquals(2, $resumen[0]->total_cantidad);
        $this->assertEquals(31000, $resumen[0]->total_neto);

        // filtra por la fecha de la venta
        $hoy = $activa->fecha_hora;
        $this->assertCount(1, app(VentaService::class)->resumenPorProducto(substr($hoy, 0, 10), null));
        $this->assertCount(0, app(VentaService::class)->resumenPorProducto(now()->addDay()->toDateString(), null));

        $this->post(route('productos.reporte'), ['fecIni' => '', 'fecFin' => ''])->assertOk()->assertSee('Producto de prueba');
        $this->get(route('export.pdf-venta-producto'))->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    private function crearEmpresa(): void
    {
        $divisaId = DB::table('divisas')->insertGetId(['codigo' => 'COP', 'nombre_completo' => 'Peso colombiano', 'simbolo' => '$']);
        DB::table('empresa')->insert([
            'nombre' => 'AMGLOW S.A.S',
            'ruc' => '900123456-7',
            'propietario' => 'Prueba',
            'direccion' => 'Calle 1',
            'divisa_id' => $divisaId,
        ]);
    }
}
