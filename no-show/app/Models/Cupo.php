<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Un cupo liberado por una cancelación (R2). */
class Cupo extends Model
{
    protected $table = 'cupos';
    protected $guarded = [];

    /** 'inicio' como fecha-hora Carbon. */
    protected function casts(): array
    {
        return ['inicio' => 'datetime'];
    }

    /** Hora de término del cupo. */
    public function fin(): Carbon
    {
        return $this->inicio->copy()->addMinutes($this->duracion_min);
    }

    /** Relación: la especialidad del cupo (nombre oficial N°231). */
    public function especialidad(): BelongsTo
    {
        return $this->belongsTo(Especialidad::class, 'especialidad_codigo', 'codigo');
    }

    /** Todas las ofertas hechas para este cupo, de la más antigua a la más nueva. */
    public function ofertas(): HasMany
    {
        return $this->hasMany(Oferta::class)->orderBy('id');
    }

    /** La oferta que espera respuesta (como máximo una a la vez). */
    public function ofertaPendiente(): ?Oferta
    {
        return $this->ofertas()->where('respuesta', 'pendiente')->first();
    }
}
