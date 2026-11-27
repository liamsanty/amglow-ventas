<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Punto 29: en una base nueva, `php artisan db:seed` deja la app lista para entrar.
 */
class InstalacionNuevaTest extends TestCase
{
    use RefreshDatabase;

    public function test_seed_crea_catalogos_empresa_y_administrador(): void
    {
        config(['app.admin.email' => 'duena@example.test']);
        config(['app.admin.password' => 'clave-de-instalacion']);

        $this->seed();

        $this->assertEqualsCanonicalizing(['CC', 'Pasaporte', 'NIT', 'CE'], DB::table('documentos')->pluck('tipo_documento')->all());
        $this->assertSame(3, DB::table('comprobantes')->count());
        $this->assertSame(1, DB::table('empresa')->count());

        $admin = User::where('email', 'duena@example.test')->sole();
        $this->assertTrue($admin->hasRole('Administrador'));

        $this->post('/login', ['email' => 'duena@example.test', 'password' => 'clave-de-instalacion'])
            ->assertRedirect(route('panel'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_seed_se_puede_correr_dos_veces(): void
    {
        $this->seed();
        $this->seed();

        $this->assertSame(4, DB::table('documentos')->count());
        $this->assertSame(3, DB::table('comprobantes')->count());
        $this->assertSame(1, DB::table('divisas')->count());
        $this->assertSame(1, DB::table('empresa')->count());
        $this->assertSame(1, User::count());
    }
}
