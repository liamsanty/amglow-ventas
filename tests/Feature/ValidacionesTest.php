<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Validaciones de roles y del cambio de contraseña.
 */
class ValidacionesTest extends TestCase
{
    use RefreshDatabase;

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->usuario = User::factory()->create(['estado' => 1]);
        $this->usuario->assignRole('Administrador');
        $this->actingAs($this->usuario);
    }

    public function test_crear_rol_pide_nombre_y_permisos(): void
    {
        $this->from(route('roles.create'))
            ->post(route('roles.store'), [])
            ->assertRedirect(route('roles.create'))
            ->assertSessionHasErrors(['name', 'permission']);

        $this->assertSame(2, Role::count()); // solo Administrador y Vendedor, de la migración
    }

    public function test_crear_rol_no_repite_nombre(): void
    {
        Role::create(['name' => 'bodeguero']);

        $this->from(route('roles.create'))
            ->post(route('roles.store'), ['name' => 'bodeguero', 'permission' => ['1']])
            ->assertRedirect(route('roles.create'))
            ->assertSessionHasErrors('name')
            ->assertSessionHasInput('name', 'bodeguero');
    }

    public function test_editar_rol_permite_conservar_su_nombre(): void
    {
        $rol = Role::create(['name' => 'bodeguero']);
        Role::create(['name' => 'cajero']);

        $this->put(route('roles.update', $rol), ['name' => 'bodeguero', 'permission' => ['1']])
            ->assertSessionDoesntHaveErrors('name');

        $this->from(route('roles.edit', $rol))
            ->put(route('roles.update', $rol), ['name' => 'cajero'])
            ->assertRedirect(route('roles.edit', $rol))
            ->assertSessionHasErrors(['name', 'permission']);
    }

    public function test_cambiar_contrasena_pide_correo_existente(): void
    {
        $this->from(route('showForgotPassword'))
            ->post(route('editPassword'), ['email' => 'nadie@ejemplo.com'])
            ->assertRedirect(route('showForgotPassword'))
            ->assertSessionHasErrors('email')
            ->assertSessionHasInput('email', 'nadie@ejemplo.com');

        $this->from(route('showForgotPassword'))
            ->post(route('editPassword'), ['email' => 'no-es-correo'])
            ->assertSessionHasErrors('email');
    }

    public function test_cambiar_contrasena_con_el_correo_propio_muestra_el_formulario(): void
    {
        $this->post(route('editPassword'), ['email' => $this->usuario->email])
            ->assertOk()
            ->assertViewIs('auth.edit-password');
    }

    public function test_cambiar_contrasena_de_otra_cuenta_no_se_permite(): void
    {
        $otro = User::factory()->create(['estado' => 1]);

        $this->from(route('showForgotPassword'))
            ->post(route('editPassword'), ['email' => $otro->email])
            ->assertRedirect(route('showForgotPassword'))
            ->assertSessionHasErrors('email');
    }
}
