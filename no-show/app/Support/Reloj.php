<?php

namespace App\Support;

use Carbon\Carbon;

/** Entrega la "hora actual" del sistema. Es simulada para poder probar con la fecha 16-12-2026. */
class Reloj
{
    /** Orden de prioridad: parámetro ?ahora=, luego la sesión (pantalla), luego config('noshow.ahora'). */
    public static function ahora(): Carbon
    {
        return Carbon::parse(request()->input('ahora', session('ahora', config('noshow.ahora'))));
    }
}
