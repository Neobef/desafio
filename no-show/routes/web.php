<?php

use App\Http\Controllers\WebController;
use Illuminate\Support\Facades\Route;

// Pantallas para la secretaria y la jefa.
Route::redirect('/', '/agenda');
Route::get('/agenda', [WebController::class, 'agenda'])->name('agenda');
Route::get('/espera', [WebController::class, 'espera'])->name('espera');
Route::get('/pacientes/{paciente}', [WebController::class, 'paciente'])->name('paciente');
Route::get('/cupos', [WebController::class, 'cupos'])->name('cupos');
Route::get('/panel', [WebController::class, 'panel'])->name('panel');
Route::post('/reloj', [WebController::class, 'reloj'])->name('reloj');
Route::post('/citas/{cita}/estado', [WebController::class, 'cambiarEstado'])->name('citas.estado');
Route::post('/ofertas/{oferta}/responder', [WebController::class, 'responder'])->name('ofertas.responder');
