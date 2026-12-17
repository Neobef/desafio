<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Prueba de humo: la portada redirige a la agenda. */
class ExampleTest extends TestCase
{
    /** "/" redirige a /agenda (en vez de mostrar la página de bienvenida de Laravel). */
    public function test_la_portada_redirige_a_la_agenda(): void
    {
        $this->get('/')->assertRedirect('/agenda');
    }
}
