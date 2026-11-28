<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaDatosBase;
use Tests\TestCase;

/**
 * Las páginas de error se ven en español y las de la plantilla ya no existen.
 */
class PaginasDeErrorTest extends TestCase
{
    use CreaDatosBase;
    use RefreshDatabase;

    public function test_pagina_que_no_existe_muestra_404_en_espanol(): void
    {
        $this->get('/no-existe-esta-pagina')
            ->assertNotFound()
            ->assertSee('La página que buscas no existe.')
            ->assertSee('Iniciar sesión');

        $this->crearDatosBase();
        $this->actingAs($this->usuario)->get('/no-existe-esta-pagina')
            ->assertNotFound()
            ->assertSee('Volver al inicio');
    }

    public function test_paginas_de_la_plantilla_ya_no_responden(): void
    {
        foreach (['/401', '/404', '/500'] as $url) {
            $this->get($url)->assertNotFound()->assertDontSee('Return to Dashboard');
        }
    }

    public function test_pdf_con_id_alterado_da_404(): void
    {
        $this->crearDatosBase();

        $this->actingAs($this->usuario)
            ->get(route('export.pdf-comprobante-venta', ['id' => 'no-es-un-id-cifrado']))
            ->assertNotFound();
    }

    public function test_demasiados_intentos_de_login_se_avisan_en_espanol(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'nadie@example.test', 'password' => 'x']);
        }

        $this->post('/login', ['email' => 'nadie@example.test', 'password' => 'x'])
            ->assertStatus(429)
            ->assertSee('Hiciste demasiados intentos seguidos.');
    }
}
