<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Una persona esperando una especialidad en un centro. */
class ListaEspera extends Model
{
    protected $table = 'lista_espera';
    public $timestamps = false;
    protected $guarded = [];

    /** Relación: la especialidad que espera la persona. */
    public function especialidad(): BelongsTo
    {
        return $this->belongsTo(Especialidad::class, 'especialidad_codigo', 'codigo');
    }

    /** 'fecha_ingreso' se trata como fecha y 'activa' como booleano. */
    protected function casts(): array
    {
        return ['fecha_ingreso' => 'date', 'activa' => 'boolean'];
    }
}
