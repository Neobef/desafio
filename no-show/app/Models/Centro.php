<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Un centro médico (CEN-01, CEN-02). */
class Centro extends Model
{
    // Laravel adivina el nombre de la tabla en inglés (plural con "s"); en español hay que indicarlo.
    protected $table = 'centros';
    public $incrementing = false;   // la clave es texto, no autoincremental
    protected $keyType = 'string';
    public $timestamps = false;
    protected $guarded = [];
}
