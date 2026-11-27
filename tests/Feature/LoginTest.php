<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['captcha.sitekey' => null, 'captcha.secret' => null]);
    }

    public function test_entra_con_correo_y_contrasena_correctos(): void
    {
        $usuario = User::factory()->create(['estado' => 1]);

        $this->post('/login', ['email' => $usuario->email, 'password' => 'password'])
            ->assertRedirect(route('panel'));

        $this->assertAuthenticatedAs($usuario);
    }

    public function test_no_entra_con_contrasena_incorrecta(): void
    {
        $usuario = User::factory()->create(['estado' => 1]);

        $this->post('/login', ['email' => $usuario->email, 'password' => 'otra'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors();

        $this->assertGuest();
    }

    public function test_pide_correo_y_contrasena(): void
    {
        $this->post('/login', [])->assertSessionHasErrors(['email', 'password']);
        $this->assertGuest();
    }

    public function test_bloquea_tras_cinco_intentos_por_minuto(): void
    {
        $usuario = User::factory()->create(['estado' => 1]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $usuario->email, 'password' => 'otra']);
        }

        $this->post('/login', ['email' => $usuario->email, 'password' => 'password'])->assertStatus(429);
    }

    public function test_cerrar_sesion(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    /** Punto 28: cerrar sesión por GET permitía sacar a alguien con un enlace. */
    public function test_cerrar_sesion_por_get_no_funciona(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/logout')->assertStatus(405);
        $this->assertAuthenticated();
    }

    /** Punto 28: al entrar se crea una sesión nueva. */
    public function test_al_entrar_cambia_el_id_de_sesion(): void
    {
        $usuario = User::factory()->create(['estado' => 1]);
        $this->startSession();
        $antes = session()->getId();

        $this->post('/login', ['email' => $usuario->email, 'password' => 'password']);

        $this->assertAuthenticatedAs($usuario);
        $this->assertNotSame($antes, session()->getId());
    }

    public function test_usuario_inactivo_no_puede_entrar(): void
    {
        $usuario = User::factory()->create(['estado' => 0]);

        $this->post('/login', ['email' => $usuario->email, 'password' => 'password']);

        $this->assertGuest();
    }
}
