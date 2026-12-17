<?php

namespace Database\Seeders;

use App\Models\Centro;
use App\Models\Cita;
use App\Models\Especialidad;
use App\Models\HistorialAsistencia;
use App\Models\ListaEspera;
use Illuminate\Database\Seeder;

/** Carga los CSV de database/data en la base de datos: `php artisan db:seed --class=DatosCsvSeeder`. */
class DatosCsvSeeder extends Seeder
{
    /** Orquesta la carga de todas las tablas. */
    public function run(): void
    {
        // Códigos oficiales de especialidad (Norma Técnica N°231, ver CODIGOS_N231.md).
        foreach ([3 => 'Cardiología', 12 => 'Dermatología', 18 => 'Gastroenterología Adulto', 30 => 'Medicina Interna',
            48 => 'Psiquiatría Adulto', 53 => 'Traumatología y Ortopedia'] as $codigo => $nombre) {
            Especialidad::updateOrCreate(['codigo' => $codigo], ['nombre' => $nombre]);
        }

        foreach ($this->leer('centros.csv') as $r) {
            Centro::updateOrCreate(['id' => $r['centro_id']], [
                'nombre' => $r['nombre'], 'codigo_deis' => $r['codigo_deis'],
                'region_codigo' => $r['region_codigo'] ?? null, 'comuna_codigo' => $r['comuna_codigo'] ?? null]);
        }

        foreach ($this->leer('agenda.csv') as $r) {
            Cita::updateOrCreate(['id' => $r['cita_id']], [
                'centro_id' => config('noshow.centro_id'), 'inicio' => $r['fecha_hora'],
                'duracion_min' => $r['duracion_min'], 'profesional_id' => $r['profesional_id'], 'box' => $r['box'],
                'especialidad_codigo' => $r['especialidad_codigo'], 'tipo_consulta_codigo' => $r['tipo_consulta_codigo'] ?? null,
                'paciente_id' => $r['paciente_id'], 'estado' => $r['estado']]);
        }

        ListaEspera::query()->delete();
        foreach ($this->leer('lista_espera.csv') as $r) {
            ListaEspera::create(['paciente_id' => $r['paciente_id'], 'especialidad_codigo' => $r['especialidad_codigo'],
                'prioridad' => $r['prioridad'], 'fecha_ingreso' => $r['fecha_ingreso'], 'centro_id' => $r['centro_id']]);
        }

        HistorialAsistencia::query()->delete();
        foreach ($this->leer('historial_asistencia.csv') as $r) {
            HistorialAsistencia::create(['paciente_id' => $r['paciente_id'], 'fecha' => $r['fecha'], 'estado_final' => $r['estado_final']]);
        }
    }

    /** Lee un CSV de database/data y entrega cada fila como arreglo [columna => valor]. */
    private function leer(string $archivo): \Generator
    {
        $f = fopen(database_path("data/$archivo"), 'r');
        $cabecera = array_map(fn ($c) => trim($c, "\xEF\xBB\xBF \t\r\n"), fgetcsv($f)); // quita BOM y espacios
        while (($fila = fgetcsv($f)) !== false) {
            if ($fila === [null]) {
                continue; // línea vacía
            }
            yield array_combine($cabecera, array_map('trim', $fila));
        }
        fclose($f);
    }
}
