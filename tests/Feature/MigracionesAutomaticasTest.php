<?php

namespace Tests\Feature;

use App\Support\MigracionesAutomaticas;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MigracionesAutomaticasTest extends TestCase
{
    private string $carpeta;

    private string $huella;

    protected function setUp(): void
    {
        parent::setUp();

        // Base con la estructura real (por si esta prueba corre primero)
        if (! Schema::hasTable('migrations')) {
            Artisan::call('migrate', ['--force' => true]);
        }

        $temporal = storage_path('framework/testing/migraciones-'.uniqid());
        $this->carpeta = $temporal.'/migrations';
        $this->huella = $temporal.'/migraciones.huella';
        File::ensureDirectoryExists($this->carpeta);
    }

    protected function tearDown(): void
    {
        foreach (['prueba_auto_a', 'prueba_auto_b'] as $tabla) {
            Schema::dropIfExists($tabla);
            DB::table('migrations')->where('migration', 'like', "%{$tabla}")->delete();
        }
        File::deleteDirectory(dirname($this->carpeta));

        parent::tearDown();
    }

    public function test_aplica_migraciones_nuevas_una_sola_vez(): void
    {
        $migraciones = new MigracionesAutomaticas($this->carpeta, $this->huella);
        $this->crearMigracion('2099_01_01_000001_crear_prueba_auto_a', 'prueba_auto_a');

        $this->assertTrue($migraciones->ejecutarSiHaceFalta());
        $this->assertTrue(Schema::hasTable('prueba_auto_a'));

        // Sin archivos nuevos no vuelve a correr
        $this->assertFalse($migraciones->ejecutarSiHaceFalta());

        // Llega otra migración en el siguiente despliegue
        $this->crearMigracion('2099_01_01_000002_crear_prueba_auto_b', 'prueba_auto_b');
        $this->assertTrue($migraciones->ejecutarSiHaceFalta());
        $this->assertTrue(Schema::hasTable('prueba_auto_b'));
    }

    public function test_si_falla_espera_antes_de_reintentar(): void
    {
        $migraciones = new MigracionesAutomaticas($this->carpeta, $this->huella);
        File::put($this->carpeta.'/2099_01_01_000003_rota.php', '<?php return new class extends Illuminate\Database\Migrations\Migration { public function up(): void { throw new RuntimeException("falla"); } };');

        $this->assertFalse($migraciones->ejecutarSiHaceFalta());
        $this->assertTrue($migraciones->hayCambios());
        $this->assertTrue($migraciones->esperandoTrasFallo()); // la siguiente visita no la vuelve a correr

        // Pasada la espera, se reintenta
        $viejo = time() - MigracionesAutomaticas::ESPERA_TRAS_FALLO - 1;
        File::put($this->huella.'.fallo', $migraciones->huellaActual().'|'.$viejo);
        $this->assertFalse($migraciones->esperandoTrasFallo());

        // Un despliegue nuevo (otra lista de migraciones) se intenta enseguida
        File::put($this->huella.'.fallo', $migraciones->huellaActual().'|'.time());
        File::delete($this->carpeta.'/2099_01_01_000003_rota.php');
        $this->crearMigracion('2099_01_01_000004_crear_prueba_auto_a', 'prueba_auto_a');
        $this->assertTrue($migraciones->ejecutarSiHaceFalta());
        $this->assertFileDoesNotExist($this->huella.'.fallo');
    }

    public function test_las_migraciones_de_caja_y_kardex_se_pueden_repetir(): void
    {
        // Simula un fallo a la mitad: las columnas ya quedaron y migrate vuelve a correr up()
        foreach (['2026_11_28_000001_kardex_completo', '2026_11_28_000002_caja_y_movimientos'] as $nombre) {
            $migracion = require database_path("migrations/{$nombre}.php");
            $migracion->up();
        }

        $this->assertTrue(Schema::hasColumn('kardex', 'user_id'));
        $this->assertTrue(Schema::hasColumn('ventas', 'metodo_pago'));
    }

    public function test_el_middleware_solo_actua_con_auto_migrate(): void
    {
        $servicio = $this->mock(MigracionesAutomaticas::class);

        config(['app.auto_migrate' => false]);
        $servicio->shouldNotReceive('ejecutarSiHaceFalta');
        $this->get('/login')->assertOk();

        config(['app.auto_migrate' => true]);
        $servicio->shouldReceive('ejecutarSiHaceFalta')->once()->andReturnFalse();
        $this->get('/login')->assertOk();
    }

    private function crearMigracion(string $nombre, string $tabla): void
    {
        File::put($this->carpeta."/{$nombre}.php", <<<PHP
        <?php
        use Illuminate\Database\Migrations\Migration;
        use Illuminate\Database\Schema\Blueprint;
        use Illuminate\Support\Facades\Schema;

        return new class extends Migration {
            public function up(): void
            {
                Schema::create('{$tabla}', function (Blueprint \$t) { \$t->id(); });
            }
        };
        PHP);
    }
}
