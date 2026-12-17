<?php

namespace App\Services;

use App\Enums\EstadoCita;
use App\Models\Cita;
use App\Models\HistorialAsistencia;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/** Riesgo de inasistencia (R7) y recordatorios priorizados. */
class RiesgoService
{
    /**
     * Inasistencias por paciente en los 90 días hasta la fecha de referencia.
     * Suma el historial y las citas de la agenda marcadas no_asistio.
     * Devuelve [paciente_id => cantidad].
     */
    public function conteos(): Collection
    {
        $hasta = Carbon::parse(config('noshow.fecha_referencia'))->endOfDay();
        $desde = $hasta->copy()->subDays(config('noshow.ventana_riesgo_dias'))->startOfDay();

        $historial = HistorialAsistencia::where('estado_final', 'no_asistio')
            ->whereBetween('fecha', [$desde->toDateString(), $hasta->toDateString()])
            ->selectRaw('paciente_id, count(*) as n')->groupBy('paciente_id')->pluck('n', 'paciente_id');

        $agenda = Cita::where('estado', EstadoCita::NoAsistio->value)
            ->whereBetween('inicio', [$desde, $hasta])
            ->selectRaw('paciente_id, count(*) as n')->groupBy('paciente_id')->pluck('n', 'paciente_id');

        return $historial->keys()->merge($agenda->keys())->unique()
            ->mapWithKeys(fn ($p) => [$p => ($historial[$p] ?? 0) + ($agenda[$p] ?? 0)]);
    }

    /** R7: true si la persona tiene 2 o más inasistencias en la ventana. */
    public function esRiesgo(string $pacienteId): bool
    {
        return $this->conteos()->get($pacienteId, 0) >= 2;
    }

    /**
     * Citas futuras por recordar, en orden: más inasistencias primero,
     * luego las sin confirmar, luego la hora más próxima.
     */
    public function recordatorios(Carbon $ahora): Collection
    {
        $conteos = $this->conteos();

        return Cita::whereIn('estado', ['agendada', 'confirmada'])->where('inicio', '>', $ahora)->get()
            ->map(fn (Cita $c) => ['cita' => $c, 'inasistencias' => $conteos->get($c->paciente_id, 0)])
            ->sort(fn ($a, $b) => [$b['inasistencias'], $a['cita']->estado === EstadoCita::Agendada ? 0 : 1, $a['cita']->inicio]
                <=> [$a['inasistencias'], $b['cita']->estado === EstadoCita::Agendada ? 0 : 1, $b['cita']->inicio])
            ->values();
    }
}
