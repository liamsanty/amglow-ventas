<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaDatosBase;
use Tests\TestCase;

/**
 * Con sesión iniciada, las pantallas principales cargan sin error.
 */
class PantallasTest extends TestCase
{
    use CreaDatosBase;
    use RefreshDatabase;

    public function test_pantallas_principales_cargan(): void
    {
        $this->crearDatosBase();
        $this->crearProducto();
        $this->actingAs($this->usuario);

        $pantallas = [
            'panel', 'ventas.index', 'ventas.create', 'compras.index', 'compras.create',
            'productos.index', 'productos.create', 'clientes.index', 'clientes.create',
            'proveedores.index', 'proveedores.create', 'categorias.index', 'categorias.create',
            'marcas.index', 'marcas.create', 'inventario.index', 'users.index', 'roles.index',
            'roles.create', 'showForgotPassword',
        ];

        foreach ($pantallas as $ruta) {
            $respuesta = $this->get(route($ruta));
            $this->assertSame(200, $respuesta->status(), "La pantalla {$ruta} respondió {$respuesta->status()}");
        }
    }
}
