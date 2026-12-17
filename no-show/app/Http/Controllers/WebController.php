<?php

namespace App\Http\Controllers;

use App\Enums\EstadoCita;
use App\Models\Centro;
use App\Models\Cita;
use App\Models\Cupo;
use App\Models\Especialidad;
use App\Models\ListaEspera;
use App\Models\Oferta;
use App\Services\CitaService;
use App\Services\ListaEsperaService;
use App\Services\PanelService;
use App\Services\RiesgoService;
use App\Support\Reloj;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pantallas HTML (Blade) para la secretaria y la jefa. Usan los mismos servicios que la API. */
class WebController extends Controller
{
    /** Agenda del día agrupada por profesional. */
    public function agenda(Request $request, RiesgoService $riesgo): View
    {
        $fecha = $request->query('fecha', config('noshow.fecha_referencia'));
        $citas = Cita::with('especialidad')->whereDate('inicio', $fecha)->orderBy('inicio')->get()->groupBy('profesional_id')->sortKeys();

        return view('agenda', ['citas' => $citas, 'fecha' => $fecha, 'conteos' => $riesgo->conteos(), 'centro' => Centro::find(config('noshow.centro_id')),
            'enEspera' => ListaEspera::where('activa', true)->count(),
            'dias' => ['2026-12-16', '2026-12-17', '2026-12-18']]);
    }

    /** Lista de espera en el orden en que se ofrecen los cupos (R3), con filtro por especialidad. */
    public function espera(Request $request, RiesgoService $riesgo): View
    {
        $q = ListaEspera::with('especialidad')->where('activa', true)->orderBy('especialidad_codigo')
            ->orderByRaw("CASE prioridad WHEN 'Alta' THEN 0 WHEN 'Media' THEN 1 ELSE 2 END")->orderBy('fecha_ingreso');
        if ($request->filled('esp')) {
            $q->where('especialidad_codigo', $request->query('esp'));
        }

        return view('espera', ['lista' => $q->get(), 'especialidades' => Especialidad::orderBy('nombre')->get(),
            'esp' => $request->query('esp'), 'conteos' => $riesgo->conteos()]);
    }

    /** Cupos liberados con su oferta pendiente y el historial de ofertas. */
    public function cupos(): View
    {
        return view('cupos', ['cupos' => Cupo::with(['ofertas', 'especialidad'])->orderByDesc('id')->get()]);
    }

    /** Panel de la jefa y recordatorios priorizados. */
    public function panel(PanelService $panel, RiesgoService $riesgo): View
    {
        return view('panel', ['r' => $panel->resumen(), 'recordatorios' => $riesgo->recordatorios(Reloj::ahora())->take(30),
            'ofertas' => Oferta::orderByDesc('id')->get()]);
    }

    /** Guarda en la sesión la hora simulada y la secretaria elegida (no hay login real). */
    public function reloj(Request $request): RedirectResponse
    {
        session(['ahora' => $request->input('ahora', config('noshow.ahora')), 'secretaria' => $request->input('secretaria', 'Secretaria 1')]);

        return back();
    }

    /** Cambia el estado de una cita desde un botón de la agenda. */
    public function cambiarEstado(Request $request, Cita $cita, CitaService $citas): RedirectResponse
    {
        try {
            $cupo = $citas->cambiarEstado($cita, EstadoCita::from($request->input('estado')), Reloj::ahora());
            if ($cupo) {
                return redirect()->route('cupos')->with('ok', 'Cupo liberado: ofrécelo a la primera persona de la lista.');
            }

            return back()->with('ok', 'Estado actualizado');
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /** Registra la respuesta de una oferta (acepta / rechaza / no contesta). */
    public function responder(Request $request, Oferta $oferta, ListaEsperaService $lista): RedirectResponse
    {
        try {
            $lista->responder($oferta, $request->input('respuesta'), session('secretaria', 'Secretaria 1'), Reloj::ahora());

            return back()->with('ok', 'Respuesta registrada');
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
