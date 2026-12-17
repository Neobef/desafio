<?php

use App\Http\Controllers\Api\NoShowController;
use Illuminate\Support\Facades\Route;

// API JSON. Laravel agrega el prefijo /api automáticamente a este archivo.
Route::get('/agenda', [NoShowController::class, 'agenda']);
Route::post('/citas/{cita}/estado', [NoShowController::class, 'cambiarEstado']);
Route::get('/cupos', [NoShowController::class, 'cupos']);
Route::get('/cupos/{cupo}/candidatos', [NoShowController::class, 'candidatos']);
Route::post('/ofertas/{oferta}/responder', [NoShowController::class, 'responder']);
Route::get('/pacientes/{paciente}', [NoShowController::class, 'paciente']);
Route::get('/catalogos', [NoShowController::class, 'catalogos']);
Route::get('/panel', [NoShowController::class, 'panel']);
Route::get('/recordatorios', [NoShowController::class, 'recordatorios']);
