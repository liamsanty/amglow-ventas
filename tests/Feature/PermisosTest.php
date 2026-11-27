<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Punto 19 de la revisión: cada rol entra solo a lo que tiene permitido.
 */
class PermisosTest extends TestCase
{
    use RefreshDatabase;

    private function vendedor(): User
    {
        $user = User::factory()->create(['estado' => 1]);
        $user->assignRole('Vendedor');

        return $user;
    }

    public function test_vendedor_entra_a_ventas_clientes_y_productos(): void
    {
        $this->actingAs($this->vendedor());

        foreach (['panel', 'ventas.index', 'ventas.create', 'clientes.index', 'clientes.create', 'productos.index'] as $ruta) {
            $respuesta = $this->get(route($ruta));
            $this->assertSame(200, $respuesta->status(), "{$ruta} respondió {$respuesta->status()}");
        }
    }

    public function test_vendedor_no_entra_a_lo_demas(): void
    {
        $this->actingAs($this->vendedor());

        $prohibidas = [
            'compras.index', 'compras.create', 'productos.create', 'categorias.index', 'marcas.index',
            'proveedores.index', 'users.index', 'users.create', 'roles.index', 'roles.create', 'inventario.index',
        ];
        foreach ($prohibidas as $ruta) {
            $respuesta = $this->get(route($ruta));
            $this->assertSame(403, $respuesta->status(), "{$ruta} respondió {$respuesta->status()}");
        }
    }

    public function test_vendedor_no_puede_crear_usuarios_ni_roles_por_post(): void
    {
        $this->actingAs($this->vendedor());

        $this->post(route('users.store'), [])->assertForbidden();
        $this->post(route('roles.store'), [])->assertForbidden();
    }

    public function test_menu_del_vendedor_solo_muestra_lo_suyo(): void
    {
        $this->actingAs($this->vendedor());

        $this->get(route('panel'))
            ->assertSee(route('ventas.index'))
            ->assertSee(route('clientes.index'))
            ->assertDontSee(route('compras.index'))
            ->assertDontSee(route('users.index'))
            ->assertDontSee(route('roles.index'))
            ->assertDontSee(route('categorias.index'));
    }

    public function test_vendedor_puede_cambiar_su_contrasena(): void
    {
        $this->actingAs($this->vendedor());

        $this->get(route('showForgotPassword'))->assertOk();
    }

    public function test_administrador_ve_todo_aunque_le_falte_un_permiso(): void
    {
        $admin = User::factory()->create(['estado' => 1]);
        $admin->assignRole('Administrador');
        $admin->roles->first()->revokePermissionTo('ver-rol');

        $this->actingAs($admin)->get(route('roles.index'))->assertOk();
    }

    public function test_usuario_sin_rol_no_entra_a_nada(): void
    {
        $this->actingAs(User::factory()->create(['estado' => 1]));

        $this->get(route('panel'))->assertOk();
        $this->get(route('ventas.index'))->assertForbidden();
    }
}
