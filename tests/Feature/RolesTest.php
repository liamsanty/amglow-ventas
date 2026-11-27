<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Puntos 17 y 18 de la revisión.
 */
class RolesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['estado' => 1]);
        $this->admin->assignRole('Administrador');
    }

    /** @return array<int, int> */
    private function ids(string ...$nombres): array
    {
        return Permission::whereIn('name', $nombres)->pluck('id')->all();
    }

    public function test_crear_rol_guarda_sus_permisos(): void
    {
        // Los ids llegan como texto desde el formulario
        $ids = array_map('strval', $this->ids('ver-venta', 'crear-venta'));

        $this->actingAs($this->admin)->post(route('roles.store'), [
            'name' => 'Cajero',
            'permission' => $ids,
        ])->assertRedirect(route('roles.index'));

        $rol = Role::findByName('Cajero');
        $this->assertEqualsCanonicalizing(['ver-venta', 'crear-venta'], $rol->permissions->pluck('name')->all());
    }

    public function test_crear_rol_valida_permisos(): void
    {
        $this->actingAs($this->admin)->post(route('roles.store'), [
            'name' => 'Cajero',
            'permission' => ['99999'],
        ])->assertSessionHasErrors('permission.0');

        $this->assertNull(Role::where('name', 'Cajero')->first());
    }

    public function test_editar_rol_muestra_todos_los_permisos_y_marca_los_suyos(): void
    {
        $rol = Role::findByName('Vendedor');

        $html = $this->actingAs($this->admin)->get(route('roles.edit', $rol))->assertOk()->getContent();

        // Se ven también los permisos que el vendedor no tiene, para poder agregarlos
        $this->assertStringContainsString('eliminar-compra', $html);
        $idVerVenta = $this->ids('ver-venta')[0];
        $idEliminarCompra = $this->ids('eliminar-compra')[0];
        $this->assertMatchesRegularExpression('/value="'.$idVerVenta.'"\s+checked/', $html);
        $this->assertDoesNotMatchRegularExpression('/value="'.$idEliminarCompra.'"\s+checked/', $html);
    }

    public function test_editar_rol_agrega_y_quita_permisos(): void
    {
        $rol = Role::findByName('Vendedor');

        $this->actingAs($this->admin)->patch(route('roles.update', $rol), [
            'name' => 'Vendedor',
            'permission' => array_map('strval', $this->ids('ver-venta', 'ver-compra')),
        ])->assertRedirect(route('roles.index'));

        $this->assertEqualsCanonicalizing(['ver-venta', 'ver-compra'], $rol->fresh()->permissions->pluck('name')->all());
    }

    public function test_administrador_no_se_borra_ni_se_renombra(): void
    {
        $admin = Role::findByName('Administrador');

        $this->actingAs($this->admin)->delete(route('roles.destroy', $admin))->assertSessionHas('error');
        $this->patch(route('roles.update', $admin), [
            'name' => 'Jefe',
            'permission' => $this->ids('ver-venta'),
        ])->assertSessionHas('error');

        $this->assertSame('Administrador', $admin->fresh()->name);
    }

    /** Punto 40: los permisos de Presentaciones (módulo borrado) ya no existen. */
    public function test_no_quedan_permisos_de_presentaciones(): void
    {
        $this->assertSame(0, Permission::where('name', 'like', '%presentacione%')->count());

        $this->actingAs($this->admin)
            ->get(route('roles.create'))
            ->assertOk()
            ->assertDontSee('presentacione');
    }

    public function test_rol_con_usuarios_no_se_borra(): void
    {
        $rol = Role::findByName('Vendedor');
        User::factory()->create()->assignRole($rol);

        $this->actingAs($this->admin)->delete(route('roles.destroy', $rol))->assertSessionHas('error');
        $this->assertNotNull(Role::where('name', 'Vendedor')->first());

        $libre = Role::create(['name' => 'Temporal']);
        $this->delete(route('roles.destroy', $libre))->assertSessionHas('success');
        $this->assertNull(Role::where('name', 'Temporal')->first());
    }
}
