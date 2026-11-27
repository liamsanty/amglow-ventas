<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Puntos 15, 16 y 20 de la revisión.
 */
class UsuariosTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Role::findOrCreate('Administrador');
        Role::findOrCreate('Vendedor');
        $this->admin = User::factory()->create(['estado' => 1]);
        $this->admin->assignRole('Administrador');
    }

    public function test_pantallas_de_crear_y_editar_cargan(): void
    {
        $this->actingAs($this->admin);

        $this->get(route('users.create'))->assertOk()->assertSee('Vendedor');
        $this->get(route('users.edit', $this->admin))->assertOk()->assertSee($this->admin->email);
    }

    public function test_crea_usuario_con_rol(): void
    {
        $this->actingAs($this->admin)->post(route('users.store'), [
            'name' => 'Nuevo vendedor',
            'email' => 'nuevo@example.com',
            'password' => 'clave-segura',
            'password_confirmation' => 'clave-segura',
            'role' => 'Vendedor',
        ])->assertRedirect(route('users.index'));

        $nuevo = User::where('email', 'nuevo@example.com')->firstOrFail();
        $this->assertTrue($nuevo->hasRole('Vendedor'));
        $this->assertTrue(Hash::check('clave-segura', $nuevo->password));
        $this->assertSame(1, (int) $nuevo->estado);
    }

    public function test_crear_usuario_valida_datos(): void
    {
        $this->actingAs($this->admin)->post(route('users.store'), [
            'email' => $this->admin->email,
            'password' => 'corta',
            'password_confirmation' => 'otra',
            'role' => 'NoExiste',
        ])->assertSessionHasErrors(['name', 'email', 'password', 'role']);
    }

    public function test_edita_usuario_sin_cambiar_contrasena(): void
    {
        $otro = User::factory()->create(['estado' => 1]);
        $otro->assignRole('Vendedor');
        $claveAntes = $otro->password;

        $this->actingAs($this->admin)->patch(route('users.update', $otro), [
            'name' => 'Nombre nuevo',
            'email' => $otro->email,
            'password' => '',
            'password_confirmation' => '',
            'role' => 'Administrador',
            'estado' => 1,
        ])->assertRedirect(route('users.index'));

        $otro->refresh();
        $this->assertSame('Nombre nuevo', $otro->name);
        $this->assertSame($claveAntes, $otro->password);
        $this->assertTrue($otro->hasRole('Administrador'));
        $this->assertFalse($otro->hasRole('Vendedor'));
    }

    public function test_no_puede_desactivarse_ni_cambiarse_el_rol_a_si_mismo(): void
    {
        $this->actingAs($this->admin)->patch(route('users.update', $this->admin), [
            'name' => $this->admin->name,
            'email' => $this->admin->email,
            'role' => 'Vendedor',
            'estado' => 0,
        ])->assertSessionHas('error');

        $this->assertTrue($this->admin->fresh()->hasRole('Administrador'));
        $this->assertSame(1, (int) $this->admin->fresh()->estado);

        $this->delete(route('users.destroy', $this->admin))->assertSessionHas('error');
        $this->assertSame(1, (int) $this->admin->fresh()->estado);
    }

    public function test_eliminar_usuario_lo_desactiva_y_no_toca_roles(): void
    {
        $otro = User::factory()->create(['estado' => 1]);

        $this->actingAs($this->admin)->delete(route('users.destroy', $otro))
            ->assertRedirect(route('users.index'));

        $this->assertSame(0, (int) $otro->fresh()->estado);
        // Punto 15: antes este botón borraba el rol con el mismo id
        $this->assertSame(2, Role::count());
    }

    public function test_usuario_desactivado_con_sesion_abierta_sale_al_siguiente_clic(): void
    {
        $otro = User::factory()->create(['estado' => 1]);
        $this->actingAs($otro);
        $otro->update(['estado' => 0]);

        $this->get(route('panel'))->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
