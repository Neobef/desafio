<?php

namespace App\Models;

use App\Enums\EstadoCita;
use App\Support\NormaN231;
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

    /** Nombre oficial del tipo de consulta (Norma N°231). */
    public function consultaNombre(): string
    {
        return NormaN231::nombre(NormaN231::consultas(), $this->tipo_consulta_codigo);
    }

    /** Nombre oficial del tipo de identificador del paciente (Norma N°231). */
    public function identificadorNombre(): string
    {
        return NormaN231::nombre(NormaN231::identificadores(), $this->tipo_identificador);
    }

    /** Relación: la especialidad de la cita (se une por el código N°231). */
    public function especialidad(): BelongsTo
    {
        return $this->belongsTo(Especialidad::class, 'especialidad_codigo', 'codigo');
    }
}
