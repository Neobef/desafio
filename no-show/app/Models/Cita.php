<?php

namespace App\Models;

use App\Enums\EstadoCita;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Una cita de la agenda. */
class Cita extends Model
{
    protected $table = 'citas';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    protected $guarded = [];

    /** Convierte columnas: 'inicio' a Carbon y 'estado' al enum EstadoCita. */
    protected function casts(): array
    {
        return ['inicio' => 'datetime', 'estado' => EstadoCita::class];
    }

    /** Hora de término de la cita (inicio + duración). */
    public function fin(): Carbon
    {
        return $this->inicio->copy()->addMinutes($this->duracion_min);
    }

    /** Relación: la especialidad de la cita (se une por el código N°231). */
    public function especialidad(): BelongsTo
    {
        return $this->belongsTo(Especialidad::class, 'especialidad_codigo', 'codigo');
    }
}
