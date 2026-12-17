<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Especialidad con su código oficial de la Norma Técnica N°231. */
class Especialidad extends Model
{
    protected $table = 'especialidades';
    protected $primaryKey = 'codigo';
    public $incrementing = false;
    public $timestamps = false;
    protected $guarded = [];
}
