<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoCita;
use App\Http\Controllers\Controller;
use App\Models\Cita;
use App\Models\Cupo;
use App\Models\Oferta;
use App\Services\CitaService;
use App\Services\ListaEsperaService;
use App\Services\PanelService;
use App\Services\RiesgoService;
use App\Support\Reloj;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** API JSON. Los controladores solo reciben la petición y delegan en los servicios. */
class NoShowController extends Controller
{
    /** GET /api/agenda?fecha=2026-12-17 — citas del día con marca de riesgo. */
    public function agenda(Request $request, RiesgoService $riesgo): JsonResponse
    {
        $fecha = $request->query('fecha', config('noshow.fecha_referencia'));
        $conteos = $riesgo->conteos();

        $citas = Cita::with('especialidad')->whereDate('inicio', $fecha)->orderBy('profesional_id')->orderBy('inicio')->get()
            ->map(fn ($c) => $c->toArray() + ['riesgo_inasistencia' => $conteos->get($c->paciente_id, 0) >= 2]);

        return response()->json($citas);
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

    /** GET /api/cupos/{cupo}/candidatos — lista ordenada de a quién ofrecer. */
    public function candidatos(Cupo $cupo, ListaEsperaService $lista): JsonResponse
    {
        return response()->json($lista->candidatos($cupo));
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
