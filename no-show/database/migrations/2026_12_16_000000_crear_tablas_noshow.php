<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Crea todas las tablas del sistema. Se ejecuta con `php artisan migrate`. */
    public function up(): void
    {
        Schema::create('centros', function (Blueprint $t) {
            $t->string('id')->primary();            // CEN-01
            $t->string('nombre');
            $t->string('codigo_deis');
            $t->string('region_codigo')->nullable();
            $t->string('comuna_codigo')->nullable();
        });

        Schema::create('especialidades', function (Blueprint $t) {
            $t->unsignedInteger('codigo')->primary(); // código oficial Norma N°231
            $t->string('nombre');
        });

        Schema::create('citas', function (Blueprint $t) {
            $t->string('id')->primary();              // CIT-0001
            $t->string('centro_id')->index();
            $t->dateTime('inicio')->index();
            $t->unsignedSmallInteger('duracion_min');
            $t->string('profesional_id');
            $t->string('box');
            $t->unsignedInteger('especialidad_codigo');
            $t->unsignedInteger('tipo_consulta_codigo')->nullable();      // N°231: 1 primera, 2 seguimiento
            $t->unsignedSmallInteger('tipo_identificador')->nullable();   // N°231: 7 = N° historia clínica
            $t->string('paciente_id')->index();
            $t->string('estado')->default('agendada');
        });

        Schema::create('lista_espera', function (Blueprint $t) {
            $t->id();
            $t->string('paciente_id')->index();
            $t->unsignedInteger('especialidad_codigo');
            $t->string('prioridad');                  // Alta | Media | Baja
            $t->date('fecha_ingreso');
            $t->string('centro_id');
            $t->unsignedSmallInteger('tipo_identificador')->nullable();
            $t->boolean('activa')->default(true);     // false cuando acepta un cupo
        });

        Schema::create('historial_asistencia', function (Blueprint $t) {
            $t->id();
            $t->string('paciente_id')->index();
            $t->date('fecha');
            $t->string('estado_final');               // asistio | no_asistio | cancelada
        });

        Schema::create('cupos', function (Blueprint $t) {
            $t->id();
            $t->string('cita_id');                    // la cita cancelada que lo liberó
            $t->string('centro_id');
            $t->unsignedInteger('especialidad_codigo');
            $t->dateTime('inicio');
            $t->unsignedSmallInteger('duracion_min');
            $t->string('profesional_id');
            $t->string('box');
            $t->string('estado')->default('abierto'); // abierto | recuperado | sin_candidatos
            $t->string('cita_nueva_id')->nullable();
            $t->timestamps();
        });

        Schema::create('ofertas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('cupo_id')->constrained('cupos');
            $t->string('paciente_id');
            $t->string('prioridad');
            $t->date('fecha_ingreso');
            $t->unsignedInteger('candidatos');        // cuántas personas competían
            $t->dateTime('ofrecida_en');
            $t->string('respuesta')->default('pendiente'); // pendiente|acepta|rechaza|no_contesta
            $t->dateTime('respondida_en')->nullable();
            $t->string('registrada_por')->nullable();
            $t->timestamps();
        });
    }

    /** Revierte la migración (`php artisan migrate:rollback`). */
    public function down(): void
    {
        foreach (['ofertas', 'cupos', 'historial_asistencia', 'lista_espera', 'citas', 'especialidades', 'centros'] as $tabla) {
            Schema::dropIfExists($tabla);
        }
    }
};
