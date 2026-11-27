<?php

namespace Tests\Feature;

use App\Models\Persona;
use App\Models\Producto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\Concerns\CreaDatosBase;
use Tests\TestCase;

/**
 * Proveedores, clientes, productos, categorías y marcas: validaciones y mensajes.
 */
class CatalogosTest extends TestCase
{
    use CreaDatosBase;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearDatosBase();
        $this->actingAs($this->usuario);
    }

    /** Punto 21: el formulario con errores se volvía a mostrar con un 500. */
    public function test_proveedor_con_errores_vuelve_al_formulario_con_los_mensajes(): void
    {
        foreach (['create' => route('proveedores.create'), 'edit' => route('proveedores.edit', $this->proveedorId)] as $accion => $url) {
            $peticion = $this->from($url);
            $respuesta = $accion === 'create'
                ? $peticion->post(route('proveedores.store'), [])
                : $peticion->put(route('proveedores.update', $this->proveedorId), []);

            $respuesta->assertRedirect($url)->assertSessionHasErrors(['razon_social', 'numero_documento']);
            $this->get($url)->assertOk()->assertSee('*', false);
        }
    }

    /** Punto 22: un nombre de producto más largo que la columna (50) debe rechazarse. */
    public function test_producto_con_nombre_demasiado_largo_no_se_guarda(): void
    {
        $marcaId = $this->crearProducto()->marca_id;
        $categoriaId = $this->crearCategoria('Cuidado');

        $this->from(route('productos.create'))
            ->post(route('productos.store'), [
                'codigo' => 'LARGO-1',
                'nombre' => str_repeat('a', 60),
                'marca_id' => $marcaId,
                'categorias' => [$categoriaId],
            ])
            ->assertRedirect(route('productos.create'))
            ->assertSessionHasErrors('nombre');

        $this->assertDatabaseMissing('productos', ['codigo' => 'LARGO-1']);
    }

    /** Punto 22: si falla el guardado no se puede decir "registrado". */
    public function test_si_falla_el_guardado_se_avisa_el_error_y_se_conservan_los_datos(): void
    {
        Persona::creating(fn () => throw new RuntimeException('falla simulada'));

        $this->from(route('clientes.create'))
            ->post(route('clientes.store'), [
                'razon_social' => 'Cliente nuevo',
                'direccion' => 'Calle 1',
                'tipo_persona' => 'natural',
                'documento_id' => DB::table('documentos')->value('id'),
                'numero_documento' => '999',
            ])
            ->assertRedirect(route('clientes.create'))
            ->assertSessionHas('error')
            ->assertSessionMissing('success')
            ->assertSessionHasInput('razon_social', 'Cliente nuevo');

        $this->assertDatabaseMissing('personas', ['numero_documento' => '999']);
    }

    public function test_producto_que_falla_al_guardar_avisa_el_error(): void
    {
        $marcaId = $this->crearProducto()->marca_id;
        $categoriaId = $this->crearCategoria('Otra');
        Producto::creating(fn () => throw new RuntimeException('falla simulada'));

        $this->from(route('productos.create'))
            ->post(route('productos.store'), [
                'codigo' => 'FALLA-1',
                'nombre' => 'Producto que falla',
                'marca_id' => $marcaId,
                'categorias' => [$categoriaId],
            ])
            ->assertRedirect(route('productos.create'))
            ->assertSessionHas('error')
            ->assertSessionMissing('success');
    }

    /** Punto 32: desactivar un proveedor decía "Producto eliminado". */
    public function test_desactivar_proveedor_dice_proveedor(): void
    {
        $personaId = DB::table('proveedores')->where('id', $this->proveedorId)->value('persona_id');

        $this->delete(route('proveedores.destroy', $personaId))
            ->assertSessionHas('success', 'Proveedor eliminado');

        $this->delete(route('proveedores.destroy', $personaId))
            ->assertSessionHas('success', 'Proveedor restaurado');
    }

    private function crearCategoria(string $nombre): int
    {
        $caracteristicaId = DB::table('caracteristicas')->insertGetId(['nombre' => $nombre, 'created_at' => now()]);

        return DB::table('categorias')->insertGetId(['caracteristica_id' => $caracteristicaId, 'created_at' => now()]);
    }
}
