<?php

namespace App\Services;

use App\Models\Cita;
use App\Models\Cupo;
use App\Models\HistorialAsistencia;
use App\Models\Oferta;

/** Cifras para el panel de la jefa del centro. */
class PanelService
{
    /** Cupos liberados/recuperados, tasa, respuestas a ofertas y motivos de pérdida. */
    public function resumen(): array
    {
        $liberados = Cupo::count();
        $recuperados = Cupo::where('estado', 'recuperado')->count();

        return [
            'cupos_liberados' => $liberados,
            'cupos_recuperados' => $recuperados,
            'cupos_sin_candidatos' => Cupo::where('estado', 'sin_candidatos')->count(),
            'tasa_recuperacion' => $liberados ? round($recuperados * 100 / $liberados) : null,
            'ofertas' => Oferta::selectRaw('respuesta, count(*) as n')->groupBy('respuesta')->pluck('n', 'respuesta'),
            'historial_6m' => HistorialAsistencia::selectRaw('estado_final, count(*) as n')->groupBy('estado_final')->pluck('n', 'estado_final'),
            'citas_canceladas' => Cita::where('estado', 'cancelada')->count(),
            'citas_no_asistio' => Cita::where('estado', 'no_asistio')->count(),
        ];
    }
}
