<?php

namespace Tests\Feature;

use App\Models\Producto;
use App\Models\User;
use Database\Seeders\DemoTiendaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreaDatosBase;
use Tests\TestCase;

/**
 * Datos de demostración del sitio de pruebas (DemoTiendaSeeder).
 */
class DatosDemoTest extends TestCase
{
    use CreaDatosBase;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        // La historia se arma hacia atrás desde "ahora": se fija la fecha para
        // que la prueba dé lo mismo el día y la hora en que corra.
        Carbon::setTestNow(Carbon::parse('2026-11-27 15:00', 'America/Bogota'));
        $this->crearDatosBase();
        $vendedor = User::factory()->create(['estado' => 1]);
        $vendedor->assignRole('Vendedor');
    }

    public function test_crea_una_tienda_coherente_y_cuadrada(): void
    {
        // Otro código que use mt_rand antes no debe cambiar los datos
        mt_rand();

        app(DemoTiendaSeeder::class)->run();

        $demo = Producto::where('codigo', 'like', 'AMG-%')->get();
        $this->assertCount(28, $demo);
        Storage::disk('public')->assertExists('productos/amg-f01.jpg');
        $this->assertSame('amg-f01.jpg', $demo->firstWhere('codigo', 'AMG-F01')->img_path);

        // El stock de cada producto es el último saldo de su kardex
        foreach ($demo as $producto) {
            $saldo = DB::table('kardex')->where('producto_id', $producto->id)->orderByDesc('id')->value('saldo');
            $this->assertSame((int) $producto->stock, (int) $saldo, $producto->codigo);
        }

        $ventas = DB::table('ventas')->where('numero_comprobante', 'like', 'FV-%');
        $this->assertGreaterThan(100, (clone $ventas)->count());
        $this->assertSame(2, (clone $ventas)->where('estado', 0)->count());
        $this->assertGreaterThan(5, DB::table('compras')->where('numero_comprobante', 'like', 'FC-%')->count());

        // Una sola caja abierta (la de hoy) y las demás cerradas
        $this->assertLessThanOrEqual(1, DB::table('cajas')->where('estado', 1)->whereNull('horaFec_cerrado')->count());
        $this->assertGreaterThan(25, DB::table('cajas')->whereNotNull('horaFec_cerrado')->count());

        // Hay productos por agotarse para el aviso del panel
        $this->assertGreaterThanOrEqual(2, Producto::where('estado', 1)->where('stock', '<=', 5)->count());

        // No deja el reloj movido ni al usuario cambiado
        $this->assertNull(now()->getTestNow());
        $this->assertGuest();
    }

    public function test_solo_corre_una_vez(): void
    {
        app(DemoTiendaSeeder::class)->run();
        $ventas = DB::table('ventas')->count();

        app(DemoTiendaSeeder::class)->run();

        $this->assertSame($ventas, DB::table('ventas')->count());
        $this->assertSame(28, Producto::where('codigo', 'like', 'AMG-%')->count());
    }

    public function test_la_migracion_no_hace_nada_fuera_de_staging(): void
    {
        $migracion = require database_path('migrations/2026_11_29_000002_datos_de_demostracion_en_staging.php');
        $migracion->up();

        $this->assertSame(0, Producto::where('codigo', 'like', 'AMG-%')->count());
    }

    public function test_en_produccion_el_seeder_no_hace_nada(): void
    {
        $this->app['env'] = 'production';

        app(DemoTiendaSeeder::class)->run();

        $this->assertSame(0, Producto::where('codigo', 'like', 'AMG-%')->count());
    }
}
