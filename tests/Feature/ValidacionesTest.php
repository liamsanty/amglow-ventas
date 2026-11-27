<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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

    /** Punto 28: cambiar la contraseña pide la actual. */
    public function test_cambiar_contrasena_pide_la_actual(): void
    {
        $this->get(route('password.edit'))->assertOk()->assertViewIs('auth.edit-password');

        $this->from(route('password.edit'))
            ->put(route('password.update'), [
                'current_password' => 'equivocada',
                'password' => 'clave-nueva-1',
                'password_confirmation' => 'clave-nueva-1',
            ])
            ->assertRedirect(route('password.edit'))
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('password', $this->usuario->fresh()->password));
    }

    public function test_cambiar_contrasena_valida_la_nueva(): void
    {
        $this->from(route('password.edit'))
            ->put(route('password.update'), [
                'current_password' => 'password',
                'password' => 'corta',
                'password_confirmation' => 'otra',
            ])
            ->assertSessionHasErrors('password');
    }

    public function test_cambiar_contrasena(): void
    {
        $this->put(route('password.update'), [
            'current_password' => 'password',
            'password' => 'clave-nueva-1',
            'password_confirmation' => 'clave-nueva-1',
        ])
            ->assertRedirect(route('panel'))
            ->assertSessionHas('success', 'Contraseña actualizada');

        $this->assertTrue(Hash::check('clave-nueva-1', $this->usuario->fresh()->password));
    }
}
