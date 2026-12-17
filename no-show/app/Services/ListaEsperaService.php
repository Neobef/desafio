<?php

namespace App\Services;

use App\Models\Cita;
use App\Models\Cupo;
use App\Models\ListaEspera;
use App\Models\Oferta;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Lista de espera: a quién ofrecer un cupo (R3, R4) y registro de respuestas (R5). */
class ListaEsperaService
{
    /**
     * Personas que pueden recibir el cupo, en orden de oferta.
     * R4: misma especialidad y centro, y sin otra cita a esa hora.
     * R3: prioridad Alta > Media > Baja y, a igual prioridad, ingreso más antiguo.
     * No repite a quien ya recibió oferta de este mismo cupo.
     */
    public function candidatos(Cupo $cupo): Collection
    {
        $yaOfrecidos = $cupo->ofertas()->pluck('paciente_id');
        $conCitaEnEsaHora = $this->conflictos($cupo)->keys();

        return ListaEspera::where('activa', true)
            ->where('especialidad_codigo', $cupo->especialidad_codigo)
            ->where('centro_id', $cupo->centro_id)
            ->whereNotIn('paciente_id', $yaOfrecidos)
            ->whereNotIn('paciente_id', $conCitaEnEsaHora)
            ->orderByRaw("CASE prioridad WHEN 'Alta' THEN 0 WHEN 'Media' THEN 1 ELSE 2 END")
            ->orderBy('fecha_ingreso')
            ->get();
    }

    /** R4: citas activas que se solapan con el cupo, indexadas por paciente_id. */
    public function conflictos(Cupo $cupo): Collection
    {
        return Cita::where('estado', '!=', 'cancelada')->whereDate('inicio', $cupo->inicio->toDateString())->get()
            ->filter(fn (Cita $c) => $c->inicio->lt($cupo->fin()) && $cupo->inicio->lt($c->fin()))
            ->keyBy('paciente_id');
    }

    /**
     * Personas que esperan esta especialidad pero no pueden recibir el cupo, con el motivo (R4).
     * Sirve para explicar en pantalla por qué alguien "se saltó".
     */
    public function descartados(Cupo $cupo): Collection
    {
        $conflictos = $this->conflictos($cupo);

        return ListaEspera::where('activa', true)->where('especialidad_codigo', $cupo->especialidad_codigo)
            ->orderByRaw("CASE prioridad WHEN 'Alta' THEN 0 WHEN 'Media' THEN 1 ELSE 2 END")->orderBy('fecha_ingreso')->get()
            ->map(function (ListaEspera $w) use ($cupo, $conflictos) {
                $motivo = match (true) {
                    $w->centro_id !== $cupo->centro_id => "espera en otro centro ({$w->centro_id})",
                    $conflictos->has($w->paciente_id) => 'ya tiene la cita '.$conflictos[$w->paciente_id]->id.' a esa hora',
                    default => null,
                };

                return $motivo ? ['paciente_id' => $w->paciente_id, 'prioridad' => $w->prioridad, 'motivo' => $motivo] : null;
            })->filter()->values();
    }

    /** Crea la oferta para la primera persona de la lista. Si no queda nadie, marca el cupo. */
    public function ofrecerSiguiente(Cupo $cupo, Carbon $ahora): ?Oferta
    {
        $candidatos = $this->candidatos($cupo);
        $primero = $candidatos->first();

        if (! $primero) {
            $cupo->update(['estado' => 'sin_candidatos']);
            return null;
        }

        return $cupo->ofertas()->create([
            'paciente_id' => $primero->paciente_id, 'prioridad' => $primero->prioridad,
            'fecha_ingreso' => $primero->fecha_ingreso, 'candidatos' => $candidatos->count(),
            'ofrecida_en' => $ahora,
        ]);
    }

    /**
     * Registra la respuesta de la persona: 'acepta', 'rechaza' o 'no_contesta' (R5).
     * Si acepta, se crea su cita y el cupo queda recuperado.
     * Si no, el cupo pasa automáticamente a la siguiente persona.
     */
    public function responder(Oferta $oferta, string $respuesta, string $por, Carbon $ahora): Oferta
    {
        if (! in_array($respuesta, ['acepta', 'rechaza', 'no_contesta'], true)) {
            throw new DomainException('Respuesta inválida');
        }
        if ($oferta->respuesta !== 'pendiente') {
            throw new DomainException('La oferta ya fue respondida');
        }

        return DB::transaction(function () use ($oferta, $respuesta, $por, $ahora) {
            $cupo = $oferta->cupo;

            if ($respuesta === 'acepta') {
                // app() pide el servicio al contenedor; así evitamos una dependencia circular.
                $cita = app(CitaService::class)->crearCita([
                    'centro_id' => $cupo->centro_id, 'inicio' => $cupo->inicio,
                    'duracion_min' => $cupo->duracion_min, 'profesional_id' => $cupo->profesional_id,
                    'box' => $cupo->box, 'especialidad_codigo' => $cupo->especialidad_codigo,
                    'paciente_id' => $oferta->paciente_id,
                ]);
                ListaEspera::where('paciente_id', $oferta->paciente_id)
                    ->where('especialidad_codigo', $cupo->especialidad_codigo)->update(['activa' => false]);
                $cupo->update(['estado' => 'recuperado', 'cita_nueva_id' => $cita->id]);
            }

            $oferta->update(['respuesta' => $respuesta, 'respondida_en' => $ahora, 'registrada_por' => $por]);

            if ($respuesta !== 'acepta') {
                $this->ofrecerSiguiente($cupo, $ahora);
            }

            return $oferta->fresh();
        });
    }
}
