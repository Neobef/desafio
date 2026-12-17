<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Una oferta de cupo a una persona. Queda registrada para siempre (R5). */
class Oferta extends Model
{
    protected $table = 'ofertas';
    protected $guarded = [];

    /** Fechas como Carbon. */
    protected function casts(): array
    {
        return ['ofrecida_en' => 'datetime', 'respondida_en' => 'datetime', 'fecha_ingreso' => 'date'];
    }

    /**
     * Se ejecuta al iniciar el modelo. Aquí bloqueamos el borrado (R5):
     * devolver false desde el evento "deleting" cancela el delete().
     * Ojo: un borrado masivo (Oferta::query()->delete()) no dispara eventos.
     */
    protected static function booted(): void
    {
        static::deleting(fn () => false);
    }

    /** El cupo al que pertenece la oferta. */
    public function cupo(): BelongsTo
    {
        return $this->belongsTo(Cupo::class);
    }
}
