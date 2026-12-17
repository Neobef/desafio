<?php

namespace App\Http\Controllers;

use App\Enums\EstadoCita;
use App\Models\Centro;
use App\Models\Cita;
use App\Models\Cupo;
use App\Models\Especialidad;
use App\Models\HistorialAsistencia;
use App\Models\ListaEspera;
use App\Models\Oferta;
use App\Services\CitaService;
use App\Services\ListaEsperaService;
use App\Services\PanelService;
use App\Services\RiesgoService;
use App\Support\Reloj;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pantallas HTML (Blade) para la secretaria y la jefa. Usan los mismos servicios que la API. */
class WebController extends Controller
{
    /**
     * Agenda del día elegido (por defecto, hoy). Si el día no tiene citas pero sí historial
     * (hasta 6 meses atrás), muestra el historial de asistencia en solo lectura.
     */
    public function agenda(Request $request, RiesgoService $riesgo): View
    {
        $request->validate(['fecha' => 'nullable|date']);
        $hoy = Reloj::ahora()->startOfDay();
        $fecha = Carbon::parse($request->query('fecha', $hoy->toDateString()))->startOfDay();

        $citas = Cita::with('especialidad')->whereDate('inicio', $fecha)->orderBy('inicio')->get()->groupBy('profesional_id')->sortKeys();
        $hist = $citas->isEmpty()
            ? HistorialAsistencia::where('fecha', $fecha->toDateString())->orderBy('estado_final')->orderBy('paciente_id')->get()
            : collect();

        // Si no hay nada, sugerir el día más cercano con datos.
        $cercano = null;
        $min = HistorialAsistencia::min('fecha');
        $max = Cita::max('inicio');
        if ($citas->isEmpty() && $hist->isEmpty() && $min && $max) {
            $cercano = $fecha->lt(Carbon::parse($min)) ? Carbon::parse($min) : Carbon::parse($max)->startOfDay();
        }

        return view('agenda', ['citas' => $citas, 'fecha' => $fecha, 'hoy' => $hoy, 'hist' => $hist, 'cercano' => $cercano,
            'conteos' => $riesgo->conteos($fecha), 'calendario' => $this->calendario($fecha),
            'centro' => Centro::find(config('noshow.centro_id')), 'enEspera' => ListaEspera::where('activa', true)->count()]);
    }

    /** Arma la grilla del mes de $fecha con los no-shows de cada día (historial + agenda). */
    private function calendario(Carbon $fecha): array
    {
        $desde = $fecha->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY);
        $hasta = $fecha->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        $hist = HistorialAsistencia::where('estado_final', 'no_asistio')
            ->whereBetween('fecha', [$desde->toDateString(), $hasta->toDateString()])
            ->selectRaw('fecha, count(*) as n')->groupBy('fecha')->pluck('n', 'fecha');
        $agenda = Cita::where('estado', 'no_asistio')->whereBetween('inicio', [$desde, $hasta->copy()->endOfDay()])
            ->selectRaw('date(inicio) as dia, count(*) as n')->groupBy('dia')->pluck('n', 'dia');
        $conCitas = Cita::whereBetween('inicio', [$desde, $hasta->copy()->endOfDay()])
            ->selectRaw('date(inicio) as dia, count(*) as n')->groupBy('dia')->pluck('n', 'dia');

        $semanas = [];
        for ($d = $desde->copy(); $d->lte($hasta); $d->addDay()) {
            $k = $d->toDateString();
            $semanas[(int) floor($d->diffInDays($desde) / 7)][] = ['fecha' => $d->copy(), 'delMes' => $d->month === $fecha->month,
                'noshow' => $hist->get($k, 0) + $agenda->get($k, 0), 'citas' => $conCitas->get($k, 0)];
        }
        $meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

        return ['titulo' => $meses[$fecha->month - 1].' '.$fecha->year, 'semanas' => $semanas,
            'anterior' => $fecha->copy()->subMonthNoOverflow()->startOfMonth(), 'siguiente' => $fecha->copy()->addMonthNoOverflow()->startOfMonth()];
    }

    /** Ficha de asistencia de una persona: sus últimos 6 meses, citas y lista de espera. */
    public function paciente(string $paciente, RiesgoService $riesgo): View
    {
        return view('paciente', ['id' => $paciente,
            'historial' => HistorialAsistencia::where('paciente_id', $paciente)->orderByDesc('fecha')->get(),
            'citas' => Cita::with('especialidad')->where('paciente_id', $paciente)->orderBy('inicio')->get(),
            'espera' => ListaEspera::with('especialidad')->where('paciente_id', $paciente)->get(),
            'inasistencias' => $riesgo->conteos(Reloj::ahora())->get($paciente, 0)]);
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
            'esp' => $request->query('esp'), 'conteos' => $riesgo->conteos(Reloj::ahora())]);
    }

    /** Cupos liberados con la oferta pendiente, quiénes siguen en la fila y quiénes se descartaron (y por qué). */
    public function cupos(ListaEsperaService $lista): View
    {
        $cupos = Cupo::with(['ofertas', 'especialidad'])->orderByDesc('id')->get();
        $abiertos = $cupos->where('estado', 'abierto');

        return view('cupos', ['cupos' => $cupos,
            'fila' => $abiertos->mapWithKeys(fn ($q) => [$q->id => $lista->candidatos($q)]),
            'descartados' => $cupos->mapWithKeys(fn ($q) => [$q->id => $lista->descartados($q)])]);
    }

    /** Panel de la jefa y recordatorios priorizados. */
    public function panel(PanelService $panel, RiesgoService $riesgo): View
    {
        return view('panel', ['r' => $panel->resumen(), 'recordatorios' => $riesgo->recordatorios(Reloj::ahora())->take(30),
            'ofertas' => Oferta::orderByDesc('id')->get()]);
    }

    /** Guarda en la sesión la secretaria elegida (no hay login real). */
    public function reloj(Request $request): RedirectResponse
    {
        session(['secretaria' => $request->input('secretaria', 'Secretaria 1')]);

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
