<?php

// Parámetros del negocio en un solo lugar. Se leen con config('noshow.clave').
return [
    'centro_id'            => env('NOSHOW_CENTRO', 'CEN-01'),
    'ahora'                => env('NOSHOW_AHORA', '2026-12-16 12:00'), // "hora actual" simulada
    'fecha_referencia'     => env('NOSHOW_FECHA_REF', '2026-12-16'),   // base de R7
    'minutos_para_liberar' => 60,                                      // R2
    'ventana_riesgo_dias'  => 90,                                      // R7
];
