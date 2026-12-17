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
use Database\Seeders\DatosCsvSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Usa ejemplos_aceptacion.json del paquete como fuente de las pruebas (CA1-CA5 y ejemplos con los CSV). */
class EjemplosAceptacionTest extends TestCase
{
    use RefreshDatabase;

    private array $ej;

    /** Lee el JSON del paquete antes de cada prueba. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->ej = json_decode(file_get_contents(database_path('data/ejemplos_aceptacion.json')), true);
        config(['noshow.fecha_referencia' => $this->ej['fecha_referencia']]);
    }

    /** Crea el cupo y la lista de espera del caso CA1 tal como vienen en el JSON. */
    private function cupoCA1(): Cupo
    {
        $c = $this->ej['CA1']['cupo'];
        foreach ($this->ej['CA1']['lista_espera'] as $w) {
            ListaEspera::create(['paciente_id' => $w['paciente_id'], 'especialidad_codigo' => 3, 'prioridad' => $w['prioridad'],
                'fecha_ingreso' => $w['fecha_ingreso'], 'centro_id' => $c['centro_id']]);
        }

        return Cupo::create(['cita_id' => 'CIT-X', 'centro_id' => $c['centro_id'], 'especialidad_codigo' => 3, 'inicio' => $c['inicio'],
            'duracion_min' => 30, 'profesional_id' => 'PROF-01', 'box' => 'B1', 'estado' => 'abierto']);
    }

    /** Crea una cita de prueba con el estado indicado. */
    private function cita(string $inicio, string $estado): Cita
    {
        return Cita::create(['id' => 'CIT-T', 'centro_id' => 'CEN-01', 'inicio' => $inicio, 'duracion_min' => 30,
            'profesional_id' => 'PROF-01', 'box' => 'B1', 'especialidad_codigo' => 3, 'paciente_id' => 'PAC-100', 'estado' => $estado]);
    }

    /** CA1: el orden de oferta coincide con "esperado_orden". */
    public function test_ca1_orden(): void
    {
        $ids = app(ListaEsperaService::class)->candidatos($this->cupoCA1())->pluck('paciente_id')->all();
        $this->assertSame($this->ej['CA1']['esperado_orden'], $ids);
    }

    /** CA2: tras el rechazo, pasa a la siguiente y quedan registradas las ofertas esperadas. */
    public function test_ca2_rechazo(): void
    {
        $svc = app(ListaEsperaService::class);
        $cupo = $this->cupoCA1();
        $svc->ofrecerSiguiente($cupo, Carbon::parse('2026-12-17 08:00'));
        $svc->responder($cupo->ofertaPendiente(), 'rechaza', 'Secretaria 1', Carbon::parse('2026-12-17 08:05'));

        $this->assertSame($this->ej['CA2']['esperado_siguiente'], $cupo->ofertaPendiente()->paciente_id);
        $this->assertSame($this->ej['CA2']['esperado_ofertas_registradas'], Oferta::count());
    }

    /** CA3: cancelar 30 minutos antes no libera cupo. */
    public function test_ca3_cancelar_tarde(): void
    {
        $c = $this->ej['CA3'];
        app(CitaService::class)->cambiarEstado($this->cita($c['cita_inicio'], 'confirmada'), EstadoCita::Cancelada, Carbon::parse($c['cancelada_en']));
        $this->assertSame($c['esperado_cupo_liberado'], Cupo::count() > 0);
    }

    /** CA4: atendida → no_asistio se rechaza. */
    public function test_ca4_atendida_no_asistio(): void
    {
        $this->expectException(DomainException::class);
        app(CitaService::class)->cambiarEstado($this->cita('2026-12-17 10:00', $this->ej['CA4']['estado_actual']), EstadoCita::from($this->ej['CA4']['intento']), Carbon::parse('2026-12-17 11:00'));
    }

    /** CA5: PAC-052 con las inasistencias del JSON queda con riesgo a la fecha de referencia. */
    public function test_ca5_riesgo(): void
    {
        $c = $this->ej['CA5'];
        foreach ($c['inasistencias_en_historial'] as $f) {
            HistorialAsistencia::create(['paciente_id' => $c['paciente_id'], 'fecha' => $f, 'estado_final' => 'no_asistio']);
        }
        $this->assertSame($c['esperado_riesgo_inasistencia'], app(RiesgoService::class)->esRiesgo($c['paciente_id'], Carbon::parse($c['fecha_referencia'])));
    }

    /** Ejemplo adicional con los CSV: CIT-0068 ofrece a PAC-022 y luego a PAC-014; PAC-070 (otro centro) se descarta. */
    public function test_cupo_cardiologia_con_los_archivos(): void
    {
        $this->seed(DatosCsvSeeder::class);
        $e = $this->ej['ejemplos_adicionales_con_los_archivos']['cupo_cardiologia'];
        $cupo = app(CitaService::class)->cambiarEstado(Cita::find($e['cita_id']), EstadoCita::Cancelada, Carbon::parse($e['si_se_cancela_antes_de'])->subMinute());

        $this->assertSame($e['esperado_primero'], $cupo->ofertaPendiente()->paciente_id);
        app(ListaEsperaService::class)->responder($cupo->ofertaPendiente(), 'rechaza', 'Secretaria 1', Carbon::parse('2026-12-17 08:05'));
        $this->assertSame($e['esperado_segundo'], $cupo->ofertaPendiente()->paciente_id);
        $this->assertFalse(Oferta::where('paciente_id', 'PAC-070')->exists());
        $this->assertTrue(app(ListaEsperaService::class)->descartados($cupo)->contains('paciente_id', 'PAC-070'));
    }

    /** Ejemplo adicional con los CSV: en CIT-0088 se salta a PAC-060 (tiene CIT-0086 a la misma hora) y se ofrece a PAC-061. */
    public function test_cupo_dermatologia_con_los_archivos(): void
    {
        $this->seed(DatosCsvSeeder::class);
        $e = $this->ej['ejemplos_adicionales_con_los_archivos']['cupo_dermatologia'];
        $cupo = app(CitaService::class)->cambiarEstado(Cita::find($e['cita_id']), EstadoCita::Cancelada, Carbon::parse($e['si_se_cancela_antes_de'])->subMinute());

        $this->assertSame($e['esperado_primero'], $cupo->ofertaPendiente()->paciente_id);
        $motivo = app(ListaEsperaService::class)->descartados($cupo)->firstWhere('paciente_id', 'PAC-060')['motivo'];
        $this->assertStringContainsString('CIT-0086', $motivo);
    }
}
