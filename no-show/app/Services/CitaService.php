<?php

namespace App\Services;

use App\Enums\EstadoCita;
use App\Models\Cita;
use App\Models\Cupo;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Lógica de citas: cambios de estado (R1), liberación de cupos (R2) y box libre (R6). */
class CitaService
{
    public function __construct(private ListaEsperaService $listaEspera)
    {
    }

    /**
     * Cambia el estado de una cita. Rechaza transiciones inválidas (R1).
     * Si se cancela con 60 min o más de anticipación, libera un cupo y lo ofrece (R2).
     * Devuelve el Cupo creado, o null si no se liberó ninguno.
     */
    public function cambiarEstado(Cita $cita, EstadoCita $nuevo, Carbon $ahora): ?Cupo
    {
        if (! $cita->estado->puedePasarA($nuevo)) {
            throw new DomainException("Cambio no permitido: {$cita->estado->value} → {$nuevo->value}");
        }

        // La transacción hace que todo se guarde junto o nada se guarde.
        return DB::transaction(function () use ($cita, $nuevo, $ahora) {
            $cita->update(['estado' => $nuevo]);

            if ($nuevo !== EstadoCita::Cancelada || ! $this->liberaCupo($cita, $ahora)) {
                return null;
            }

            $cupo = Cupo::create([
                'cita_id' => $cita->id, 'centro_id' => $cita->centro_id,
                'especialidad_codigo' => $cita->especialidad_codigo, 'inicio' => $cita->inicio,
                'duracion_min' => $cita->duracion_min, 'profesional_id' => $cita->profesional_id,
                'box' => $cita->box, 'estado' => 'abierto',
            ]);
            $this->listaEspera->ofrecerSiguiente($cupo, $ahora);

            return $cupo;
        });
    }

    /** R2: ¿faltan 60 minutos o más para el inicio? (diffInMinutes con signo: positivo = futuro). */
    public function liberaCupo(Cita $cita, Carbon $ahora): bool
    {
        return $ahora->diffInMinutes($cita->inicio, false) >= config('noshow.minutos_para_liberar');
    }

    /** R6: ¿el box está libre en ese tramo? Ignora las citas canceladas. */
    public function boxLibre(string $box, Carbon $inicio, int $duracionMin): bool
    {
        $fin = $inicio->copy()->addMinutes($duracionMin);

        return ! Cita::where('box', $box)
            ->where('estado', '!=', EstadoCita::Cancelada->value)
            ->whereDate('inicio', $inicio->toDateString())
            ->get()
            ->contains(fn (Cita $c) => $c->inicio->lt($fin) && $inicio->lt($c->fin()));
    }

    /** Crea una cita nueva validando que el box esté libre (R6). */
    public function crearCita(array $datos): Cita
    {
        $inicio = Carbon::parse($datos['inicio']);
        if (! $this->boxLibre($datos['box'], $inicio, $datos['duracion_min'])) {
            throw new DomainException("El {$datos['box']} ya está ocupado a esa hora");
        }

        return Cita::create($datos + ['id' => 'CIT-'.Str::upper(Str::random(8)), 'estado' => EstadoCita::Agendada->value]);
    }
}
