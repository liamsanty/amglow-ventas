<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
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

    public function test_recordarme_deja_cookie_de_30_dias(): void
    {
        $usuario = User::factory()->create(['estado' => 1]);

        $respuesta = $this->post('/login', ['email' => $usuario->email, 'password' => 'password', 'remember' => '1']);

        $cookie = collect($respuesta->headers->getCookies())
            ->first(fn ($c) => $c->getName() === Auth::guard()->getRecallerName());
        $this->assertNotNull($cookie);
        $dias = ($cookie->getExpiresTime() - time()) / 86400;
        $this->assertEqualsWithDelta(30, $dias, 1);
        $this->assertNotNull($usuario->fresh()->remember_token);
    }

    public function test_sin_recordarme_no_hay_cookie(): void
    {
        $usuario = User::factory()->create(['estado' => 1]);

        $respuesta = $this->post('/login', ['email' => $usuario->email, 'password' => 'password']);

        $respuesta->assertCookieMissing(Auth::guard()->getRecallerName());
    }

    public function test_la_cookie_de_recordarme_deja_entrar_sin_sesion(): void
    {
        $usuario = $this->usuarioRecordado();

        $this->withCookie(Auth::guard()->getRecallerName(), $this->recaller($usuario))
            ->get(route('panel'))
            ->assertOk();

        $this->assertAuthenticatedAs($usuario);
    }

    public function test_cambiar_la_contrasena_invalida_la_cookie(): void
    {
        $usuario = $this->usuarioRecordado();
        $cookieVieja = $this->recaller($usuario);

        $usuario->update(['password' => Hash::make('otra-clave-123')]);

        $this->withCookie(Auth::guard()->getRecallerName(), $cookieVieja)
            ->get(route('panel'))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_desactivar_al_usuario_invalida_la_cookie(): void
    {
        $usuario = $this->usuarioRecordado();
        $cookieVieja = $this->recaller($usuario);

        $usuario->update(['estado' => 0]);

        $this->withCookie(Auth::guard()->getRecallerName(), $cookieVieja)
            ->get(route('panel'))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_cerrar_sesion_invalida_la_cookie(): void
    {
        $usuario = $this->usuarioRecordado();
        $cookieVieja = $this->recaller($usuario);

        $this->actingAs($usuario)->post('/logout');
        Auth::forgetGuards();

        $this->withCookie(Auth::guard()->getRecallerName(), $cookieVieja)
            ->get(route('panel'))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    private function usuarioRecordado(): User
    {
        $usuario = User::factory()->create(['estado' => 1]);
        $usuario->assignRole('Administrador');
        $usuario->forceFill(['remember_token' => Str::random(60)])->save();

        return $usuario->fresh();
    }

    private function recaller(User $usuario): string
    {
        return $usuario->id.'|'.$usuario->remember_token.'|'.$usuario->password;
    }

    public function test_usuario_inactivo_no_puede_entrar(): void
    {
        $usuario = User::factory()->create(['estado' => 0]);

        $this->post('/login', ['email' => $usuario->email, 'password' => 'password']);

        $this->assertGuest();
    }
}
