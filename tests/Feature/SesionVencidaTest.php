<?php

namespace Tests\Feature;

use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Un formulario enviado con la sesión vencida ya no muestra "419 Page Expired".
 * (En las pruebas Laravel no revisa el token CSRF, así que se simula la excepción.)
 */
class SesionVencidaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Route::middleware('web')->post('/_prueba-token-vencido', fn () => throw new TokenMismatchException);
    }

    public function test_vuelve_al_formulario_con_aviso_y_sin_la_contrasena(): void
    {
        $this->from('/login')
            ->post('/_prueba-token-vencido', ['email' => 'ana@example.test', 'password' => 'secreta'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('sesion')
            ->assertSessionHas('error')
            ->assertSessionHasInput('email', 'ana@example.test')
            ->assertSessionMissing('_old_input.password');

        $this->get('/login')->assertSee('la sesión venció');
    }

    public function test_peticiones_json_siguen_con_419(): void
    {
        $this->postJson('/_prueba-token-vencido')->assertStatus(419);
    }
}
