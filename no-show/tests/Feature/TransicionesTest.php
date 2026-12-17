<?php

namespace Tests\Feature;

use App\Enums\EstadoCita;
use App\Models\Cita;
use App\Models\Cupo;
use App\Services\CitaService;
use Carbon\Carbon;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Pruebas de R1 (estados), R2 (liberar cupo) y R6 (box). */
class TransicionesTest extends TestCase
{
    use RefreshDatabase; // deja la BD limpia antes de cada prueba

    /** Crea una cita de prueba de Cardiología en el box B1. */
    private function cita(string $inicio, string $estado = 'agendada', string $id = 'CIT-1', string $box = 'B1'): Cita
    {
        return Cita::create(['id' => $id, 'centro_id' => 'CEN-01', 'inicio' => $inicio, 'duracion_min' => 30,
            'profesional_id' => 'PROF-01', 'box' => $box, 'especialidad_codigo' => 3, 'paciente_id' => 'PAC-100', 'estado' => $estado]);
    }

    /** Atajo para llamar al servicio. */
    private function cambiar(Cita $c, EstadoCita $e, string $ahora): ?Cupo
    {
        return app(CitaService::class)->cambiarEstado($c, $e, Carbon::parse($ahora));
    }

    /** CA4: una cita atendida no puede pasar a no_asistio. */
    public function test_ca4_atendida_no_pasa_a_no_asistio(): void
    {
        $this->expectException(DomainException::class);
        $this->cambiar($this->cita('2026-12-17 10:00', 'atendida'), EstadoCita::NoAsistio, '2026-12-17 11:00');
    }

    /** R1: agendada no puede saltar directo a llego. */
    public function test_r1_agendada_no_pasa_a_llego(): void
    {
        $this->expectException(DomainException::class);
        $this->cambiar($this->cita('2026-12-17 10:00'), EstadoCita::Llego, '2026-12-17 08:00');
    }

    /** R1: el camino feliz agendada → confirmada → llego → atendida. */
    public function test_r1_camino_valido(): void
    {
        $c = $this->cita('2026-12-17 10:00');
        foreach ([EstadoCita::Confirmada, EstadoCita::Llego, EstadoCita::Atendida] as $e) {
            $this->cambiar($c, $e, '2026-12-17 08:00');
        }
        $this->assertSame(EstadoCita::Atendida, $c->fresh()->estado);
    }

    /** CA3: cancelar 30 minutos antes no libera cupo. */
    public function test_ca3_cancelar_30_minutos_antes_no_libera_cupo(): void
    {
        $this->assertNull($this->cambiar($this->cita('2026-12-17 10:00'), EstadoCita::Cancelada, '2026-12-17 09:30'));
        $this->assertSame(0, Cupo::count());
    }

    /** R2: con exactamente 60 minutos sí se libera. */
    public function test_r2_cancelar_con_60_minutos_libera_cupo(): void
    {
        $this->assertNotNull($this->cambiar($this->cita('2026-12-17 10:00'), EstadoCita::Cancelada, '2026-12-17 09:00'));
        $this->assertSame(1, Cupo::count());
    }

    /** R2: un no_asistio nunca libera cupo. */
    public function test_r2_no_asistio_no_libera_cupo(): void
    {
        $this->cambiar($this->cita('2026-12-17 10:00'), EstadoCita::NoAsistio, '2026-12-17 10:30');
        $this->assertSame(0, Cupo::count());
    }

    /** R6: no se crean dos citas en el mismo box a la misma hora. */
    public function test_r6_box_ocupado_se_rechaza(): void
    {
        $this->cita('2026-12-17 10:00');
        $this->expectException(DomainException::class);
        app(CitaService::class)->crearCita(['centro_id' => 'CEN-01', 'inicio' => '2026-12-17 10:15', 'duracion_min' => 30,
            'profesional_id' => 'PROF-02', 'box' => 'B1', 'especialidad_codigo' => 3, 'paciente_id' => 'PAC-200']);
    }
}
