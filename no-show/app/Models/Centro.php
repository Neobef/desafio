<?php

namespace App\Models;

use App\Support\NormaN231;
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

    /** Comuna y región con sus nombres oficiales (Norma N°231). */
    public function ubicacion(): string
    {
        return NormaN231::nombre(NormaN231::comunas(), $this->comuna_codigo).', Región '.NormaN231::nombre(NormaN231::regiones(), $this->region_codigo);
    }
}
