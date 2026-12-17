<?php

namespace App\Support;

use Carbon\Carbon;

/** Entrega la "hora actual" del sistema: el reloj real, salvo que se fije NOSHOW_AHORA o ?ahora=. */
class Reloj
{
    /** Orden de prioridad: parámetro ?ahora=, luego config('noshow.ahora'), luego la hora real. */
    public static function ahora(): Carbon
    {
        return Carbon::parse(request()->input('ahora', config('noshow.ahora') ?? 'now'));
    }
}
