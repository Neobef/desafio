<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoCita;
use App\Http\Controllers\Controller;
use App\Models\Cita;
use App\Models\Cupo;
use App\Models\HistorialAsistencia;
use App\Models\ListaEspera;
use App\Models\Oferta;
use App\Services\CitaService;
use App\Services\ListaEsperaService;
use App\Services\PanelService;
use App\Services\RiesgoService;
use App\Support\NormaN231;
use App\Support\Reloj;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** API JSON. Los controladores solo reciben la petición y delegan en los servicios. */
class NoShowController extends Controller
{
    /** GET /api/agenda?fecha=2026-12-17 (por defecto hoy) — citas del día con marca de riesgo; si no hay citas, el historial. */
    public function agenda(Request $request, RiesgoService $riesgo): JsonResponse
    {
        $fecha = Carbon::parse($request->query('fecha', Reloj::ahora()->toDateString()))->startOfDay();
        $conteos = $riesgo->conteos($fecha);

        $citas = Cita::with('especialidad')->whereDate('inicio', $fecha)->orderBy('profesional_id')->orderBy('inicio')->get()
            ->map(fn ($c) => $c->toArray() + ['riesgo_inasistencia' => $conteos->get($c->paciente_id, 0) >= 2]);
        $historial = $citas->isEmpty() ? HistorialAsistencia::where('fecha', $fecha->toDateString())->get() : [];

        return response()->json(['fecha' => $fecha->toDateString(), 'citas' => $citas, 'historial' => $historial]);
    }

    /** GET /api/pacientes/{id} — asistencia de los últimos 6 meses, citas y lista de espera de una persona. */
    public function paciente(string $paciente, RiesgoService $riesgo): JsonResponse
    {
        return response()->json(['paciente_id' => $paciente,
            'inasistencias_90d' => $riesgo->conteos(Reloj::ahora())->get($paciente, 0),
            'historial' => HistorialAsistencia::where('paciente_id', $paciente)->orderByDesc('fecha')->get(),
            'citas' => Cita::where('paciente_id', $paciente)->orderBy('inicio')->get(),
            'lista_espera' => ListaEspera::where('paciente_id', $paciente)->get()]);
    }

    /** GET /api/catalogos — códigos oficiales de la Norma N°231 que usa el sistema. */
    public function catalogos(): JsonResponse
    {
        return response()->json(NormaN231::todos());
    }

    /** POST /api/citas/{cita}/estado  {estado: "cancelada"} — cambia el estado (R1, R2). */
    public function cambiarEstado(Request $request, Cita $cita, CitaService $citas): JsonResponse
    {
        $datos = $request->validate(['estado' => ['required', 'in:'.implode(',', array_column(EstadoCita::cases(), 'value'))]]);

        return $this->intentar(function () use ($citas, $cita, $datos) {
            $cupo = $citas->cambiarEstado($cita, EstadoCita::from($datos['estado']), Reloj::ahora());

            return ['cita' => $cita->fresh(), 'cupo_liberado' => $cupo?->load('ofertas')];
        });
    }

    /** GET /api/cupos — cupos liberados con todas sus ofertas. */
    public function cupos(): JsonResponse
    {
        return response()->json(Cupo::with('ofertas')->orderByDesc('id')->get());
    }

    /** GET /api/cupos/{cupo}/candidatos — a quién ofrecer (en orden) y a quiénes se descartó, con motivo. */
    public function candidatos(Cupo $cupo, ListaEsperaService $lista): JsonResponse
    {
        return response()->json(['candidatos' => $lista->candidatos($cupo), 'descartados' => $lista->descartados($cupo)]);
    }

    /** POST /api/ofertas/{oferta}/responder  {respuesta: "rechaza", por: "Secretaria 1"} (R5). */
    public function responder(Request $request, Oferta $oferta, ListaEsperaService $lista): JsonResponse
    {
        $datos = $request->validate(['respuesta' => 'required|string', 'por' => 'nullable|string']);

        return $this->intentar(fn () => $lista->responder($oferta, $datos['respuesta'], $datos['por'] ?? 'Secretaria 1', Reloj::ahora()));
    }

    /** GET /api/panel — cifras para la jefa del centro. */
    public function panel(PanelService $panel): JsonResponse
    {
        return response()->json($panel->resumen());
    }

    /** GET /api/recordatorios — a quién recordar primero según su riesgo. */
    public function recordatorios(RiesgoService $riesgo): JsonResponse
    {
        return response()->json($riesgo->recordatorios(Reloj::ahora())->take(50));
    }

    /** Ejecuta $accion; si una regla de negocio falla (DomainException) responde 422 con el motivo. */
    private function intentar(callable $accion): JsonResponse
    {
        try {
            return response()->json($accion());
        } catch (DomainException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }
}
