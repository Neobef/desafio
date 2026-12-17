<?php

namespace Tests\Feature;

use App\Enums\EstadoCita;
use App\Models\Cita;
use App\Models\Cupo;
use App\Models\HistorialAsistencia;
use App\Models\ListaEspera;
use App\Models\Oferta;
use App\Services\CitaService;
use App\Services\ListaEsperaService;
use App\Services\RiesgoService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Pruebas de R3, R4, R5 y R7 con los casos CA1, CA2 y CA5. */
class ListaEsperaTest extends TestCase
{
    use RefreshDatabase;

    /** Prepara una cita de Cardiología y la lista de espera del caso CA1 (más PAC-070 de otro centro). */
    protected function setUp(): void
    {
        parent::setUp();
        config(['noshow.fecha_referencia' => '2026-12-16']);
        Cita::create(['id' => 'CIT-1', 'centro_id' => 'CEN-01', 'inicio' => '2026-12-17 10:00', 'duracion_min' => 30,
            'profesional_id' => 'PROF-01', 'box' => 'B1', 'especialidad_codigo' => 3, 'paciente_id' => 'PAC-100', 'estado' => 'agendada']);
        foreach ([['PAC-014', 'Alta', '2026-12-01', 'CEN-01'], ['PAC-022', 'Alta', '2026-11-28', 'CEN-01'],
            ['PAC-031', 'Media', '2026-11-20', 'CEN-01'], ['PAC-070', 'Alta', '2026-11-01', 'CEN-02']] as [$p, $prio, $f, $c]) {
            ListaEspera::create(['paciente_id' => $p, 'especialidad_codigo' => 3, 'prioridad' => $prio, 'fecha_ingreso' => $f, 'centro_id' => $c]);
        }
    }

    /** Cancela la cita CIT-1 con 2 horas de anticipación y devuelve el cupo liberado. */
    private function liberar(): Cupo
    {
        return app(CitaService::class)->cambiarEstado(Cita::find('CIT-1'), EstadoCita::Cancelada, Carbon::parse('2026-12-17 08:00'));
    }

    /**
     * CA1 + R3 + R4: la primera oferta va a PAC-022; quienes siguen en la fila son 014 y 031;
     * PAC-070 (otro centro) queda fuera. (candidatos() no incluye a quien ya tiene oferta.)
     */
    public function test_ca1_orden_de_la_lista_de_espera(): void
    {
        $cupo = $this->liberar();
        $this->assertSame('PAC-022', $cupo->ofertaPendiente()->paciente_id);
        $this->assertSame(['PAC-014', 'PAC-031'], app(ListaEsperaService::class)->candidatos($cupo)->pluck('paciente_id')->all());
    }

    /** CA2: si PAC-022 rechaza, pasa a PAC-014 y quedan 2 ofertas registradas. */
    public function test_ca2_rechazo_pasa_a_la_siguiente(): void
    {
        $cupo = $this->liberar();
        app(ListaEsperaService::class)->responder($cupo->ofertaPendiente(), 'rechaza', 'Secretaria 1', Carbon::parse('2026-12-17 08:05'));
        $this->assertSame(2, Oferta::count());
        $this->assertSame('PAC-014', $cupo->ofertaPendiente()->paciente_id);
    }

    /** R4: quien ya tiene otra cita a esa hora se salta. */
    public function test_r4_se_salta_a_quien_tiene_otra_cita_a_esa_hora(): void
    {
        Cita::create(['id' => 'CIT-2', 'centro_id' => 'CEN-01', 'inicio' => '2026-12-17 10:00', 'duracion_min' => 30,
            'profesional_id' => 'PROF-02', 'box' => 'B2', 'especialidad_codigo' => 12, 'paciente_id' => 'PAC-022', 'estado' => 'agendada']);
        $this->assertSame('PAC-014', $this->liberar()->ofertaPendiente()->paciente_id);
    }

    /** Si acepta: se crea su cita, el cupo queda recuperado y sale de la lista de espera. */
    public function test_aceptar_recupera_el_cupo(): void
    {
        $cupo = $this->liberar();
        app(ListaEsperaService::class)->responder($cupo->ofertaPendiente(), 'acepta', 'Secretaria 1', Carbon::parse('2026-12-17 08:05'));
        $this->assertSame('recuperado', $cupo->fresh()->estado);
        $this->assertTrue(Cita::where('paciente_id', 'PAC-022')->where('inicio', '2026-12-17 10:00:00')->exists());
        $this->assertFalse(ListaEspera::where('paciente_id', 'PAC-022')->first()->activa);
    }

    /** R5: las ofertas no se pueden borrar. */
    public function test_r5_las_ofertas_no_se_borran(): void
    {
        $this->liberar();
        $this->assertFalse(Oferta::first()->delete());
        $this->assertSame(1, Oferta::count());
    }

    /** CA5: PAC-052 con inasistencias el 05-10 y el 20-11 aparece con riesgo. */
    public function test_ca5_riesgo_de_inasistencia(): void
    {
        foreach (['2026-10-05', '2026-11-20'] as $f) {
            HistorialAsistencia::create(['paciente_id' => 'PAC-052', 'fecha' => $f, 'estado_final' => 'no_asistio']);
        }
        $this->assertTrue(app(RiesgoService::class)->esRiesgo('PAC-052'));
        $this->assertFalse(app(RiesgoService::class)->esRiesgo('PAC-999'));
    }
}
