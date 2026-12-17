<?php

namespace Tests\Feature;

use Database\Seeders\DatosCsvSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Pruebas de las pantallas: agenda por día, historial de días pasados y ficha de paciente. */
class CalendarioTest extends TestCase
{
    use RefreshDatabase;

    /** Carga los CSV antes de cada prueba. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatosCsvSeeder::class);
    }

    /** CA5: al abrir la agenda del 16-12 aparece PAC-052 con la marca de riesgo. */
    public function test_agenda_del_16_muestra_marca_de_riesgo(): void
    {
        $this->get('/agenda?fecha=2026-12-16')->assertOk()->assertSee('PAC-052')->assertSee('riesgo de inasistencia');
    }

    /** Un día anterior a la agenda muestra el historial en solo lectura. */
    public function test_dia_pasado_muestra_historial_en_solo_lectura(): void
    {
        $this->get('/agenda?fecha=2026-12-15')->assertOk()->assertSee('solo lectura');
    }

    /** Un día sin datos ofrece ir al día más cercano que sí tiene. */
    public function test_dia_sin_datos_sugiere_otro_dia(): void
    {
        $this->get('/agenda?fecha=2027-03-01')->assertOk()->assertSee('No hay datos para este día')->assertSee('18-12-2026');
    }

    /** La ficha de PAC-052 muestra sus inasistencias del historial. */
    public function test_ficha_de_paciente(): void
    {
        $this->get('/pacientes/PAC-052')->assertOk()->assertSee('05-10-2026')->assertSee('20-11-2026');
    }

    /** Las demás pantallas responden bien. */
    public function test_pantallas_principales(): void
    {
        foreach (['/espera', '/cupos', '/panel'] as $ruta) {
            $this->get($ruta)->assertOk();
        }
    }
}
