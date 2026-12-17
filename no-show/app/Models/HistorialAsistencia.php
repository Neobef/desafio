<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Resultado de una cita pasada (últimos 6 meses). Alimenta la regla R7. */
class HistorialAsistencia extends Model
{
    protected $table = 'historial_asistencia';
    public $timestamps = false;
    protected $guarded = [];
}
