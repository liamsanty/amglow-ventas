<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Un rol con permisos de Usuarios y Roles que no es Administrador no puede
 * darse más poder del que tiene (revisión final).
 */
class EscaladaDePrivilegiosTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $supervisor;

    private Role $rolSupervisor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['estado' => 1]);
        $this->admin->assignRole('Administrador');

        $this->rolSupervisor = Role::create(['name' => 'Supervisor']);
        $this->rolSupervisor->givePermissionTo([
            'ver-usuario', 'crear-usuario', 'editar-usuario', 'eliminar-usuario',
            'ver-rol', 'crear-rol', 'editar-rol', 'ver-venta',
        ]);
        $this->supervisor = User::factory()->create(['estado' => 1]);
        $this->supervisor->assignRole('Supervisor');
    }

    /** @return array<string, mixed> */
    private function datosUsuario(string $rol, string $email = 'nuevo@example.test'): array
    {
        return [
            'name' => 'Nuevo', 'email' => $email, 'password' => 'Clave-segura-1',
            'password_confirmation' => 'Clave-segura-1',
            'role' => $rol, 'estado' => 1,
        ];
    }

    public function test_no_crea_usuarios_administradores(): void
    {
        $this->actingAs($this->supervisor)->post(route('users.store'), $this->datosUsuario('Administrador'))
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('users', ['email' => 'nuevo@example.test']);
        $this->actingAs($this->supervisor)->get(route('users.create'))->assertDontSee('value="Administrador"', false);
    }

    public function test_no_edita_ni_desactiva_a_un_administrador(): void
    {
        $claveAntes = $this->admin->password;

        $this->actingAs($this->supervisor)->get(route('users.edit', $this->admin))->assertRedirect(route('users.index'));
        $this->actingAs($this->supervisor)
            ->put(route('users.update', $this->admin), $this->datosUsuario('Administrador', $this->admin->email))
            ->assertSessionHas('error');
        $this->actingAs($this->supervisor)->delete(route('users.destroy', $this->admin))->assertSessionHas('error');

        $this->admin->refresh();
        $this->assertSame($claveAntes, $this->admin->password);
        $this->assertSame(1, (int) $this->admin->estado);
    }

    public function test_no_sube_a_otro_usuario_a_administrador(): void
    {
        $vendedor = User::factory()->create(['estado' => 1]);
        $vendedor->assignRole('Supervisor');

        $this->actingAs($this->supervisor)
            ->put(route('users.update', $vendedor), $this->datosUsuario('Administrador', $vendedor->email))
            ->assertSessionHas('error');

        $this->assertFalse($vendedor->fresh()->hasRole('Administrador'));
    }

    public function test_no_edita_su_propio_rol_ni_el_de_administrador(): void
    {
        $todos = Permission::pluck('id')->map(fn ($id) => (string) $id)->all();

        $this->actingAs($this->supervisor)
            ->put(route('roles.update', $this->rolSupervisor), ['name' => 'Supervisor', 'permission' => $todos])
            ->assertSessionHas('error');
        $this->actingAs($this->supervisor)->get(route('roles.edit', Role::findByName('Administrador')))
            ->assertRedirect(route('roles.index'));

        $this->assertFalse($this->rolSupervisor->fresh()->hasPermissionTo('eliminar-rol'));
    }

    public function test_solo_da_permisos_que_tiene(): void
    {
        $ids = fn (string ...$n) => Permission::whereIn('name', $n)->pluck('id')->map(fn ($id) => (string) $id)->all();

        $this->actingAs($this->supervisor)
            ->post(route('roles.store'), ['name' => 'Poderoso', 'permission' => $ids('ver-venta', 'eliminar-venta')])
            ->assertSessionHas('error');
        $this->assertDatabaseMissing('roles', ['name' => 'Poderoso']);

        $this->actingAs($this->supervisor)
            ->post(route('roles.store'), ['name' => 'Consulta', 'permission' => $ids('ver-venta')])
            ->assertRedirect(route('roles.index'));
        $this->assertTrue(Role::findByName('Consulta')->hasPermissionTo('ver-venta'));
    }

    public function test_el_administrador_sigue_pudiendo_todo(): void
    {
        $this->actingAs($this->admin)->post(route('users.store'), $this->datosUsuario('Administrador'))
            ->assertRedirect(route('users.index'));
        $this->assertTrue(User::where('email', 'nuevo@example.test')->sole()->hasRole('Administrador'));

        $this->actingAs($this->admin)->get(route('roles.edit', Role::findByName('Administrador')))->assertOk();
        $this->assertTrue(Hash::check('Clave-segura-1', User::where('email', 'nuevo@example.test')->sole()->password));
    }
}
