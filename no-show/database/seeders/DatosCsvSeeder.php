<?php

namespace Database\Seeders;

use App\Models\Centro;
use App\Models\Cita;
use App\Models\Especialidad;
use App\Models\HistorialAsistencia;
use App\Models\ListaEspera;
use App\Support\NormaN231;
use Illuminate\Database\Seeder;

/** Carga los CSV de database/data en la base de datos: `php artisan db:seed --class=DatosCsvSeeder`. */
class DatosCsvSeeder extends Seeder
{
    /** Orquesta la carga de todas las tablas. */
    public function run(): void
    {
        // Códigos oficiales de especialidad (Norma Técnica N°231, ver CODIGOS_N231.md).
        foreach (NormaN231::especialidades() as $codigo => $nombre) {
            Especialidad::updateOrCreate(['codigo' => $codigo], ['nombre' => $nombre]);
        }

        foreach ($this->leer('centros.csv') as $r) {
            Centro::updateOrCreate(['id' => $r['centro_id']], [
                'nombre' => $r['nombre'], 'codigo_deis' => $r['codigo_deis'],
                'region_codigo' => $this->codigo(NormaN231::regiones(), $r['region_codigo'], 'región'),
                'comuna_codigo' => $this->codigo(NormaN231::comunas(), $r['comuna_codigo'], 'comuna')]);
        }

        foreach ($this->leer('agenda.csv') as $r) {
            Cita::updateOrCreate(['id' => $r['cita_id']], [
                'centro_id' => config('noshow.centro_id'), 'inicio' => $r['fecha_hora'],
                'duracion_min' => $r['duracion_min'], 'profesional_id' => $r['profesional_id'], 'box' => $r['box'],
                'especialidad_codigo' => $this->codigo(NormaN231::especialidades(), $r['especialidad_codigo'], 'especialidad'),
                'tipo_consulta_codigo' => $this->codigo(NormaN231::consultas(), $r['tipo_consulta_codigo'], 'consulta clínica'),
                'tipo_identificador' => $this->codigo(NormaN231::identificadores(), $r['tipo_identificador'], 'identificador'),
                'paciente_id' => $r['paciente_id'], 'estado' => $r['estado']]);
        }

        ListaEspera::query()->delete();
        foreach ($this->leer('lista_espera.csv') as $r) {
            ListaEspera::create(['paciente_id' => $r['paciente_id'], 'especialidad_codigo' => $this->codigo(NormaN231::especialidades(), $r['especialidad_codigo'], 'especialidad'),
                'tipo_identificador' => $this->codigo(NormaN231::identificadores(), $r['tipo_identificador'], 'identificador'),
                'prioridad' => $r['prioridad'], 'fecha_ingreso' => $r['fecha_ingreso'], 'centro_id' => $r['centro_id']]);
        }

        HistorialAsistencia::query()->delete();
        foreach ($this->leer('historial_asistencia.csv') as $r) {
            HistorialAsistencia::create(['paciente_id' => $r['paciente_id'], 'fecha' => $r['fecha'], 'estado_final' => $r['estado_final']]);
        }
    }

    /** Comprueba que el código exista en la Norma N°231; si no, detiene la carga con un mensaje claro. */
    private function codigo(array $catalogo, string $valor, string $campo): int
    {
        if (! isset($catalogo[(int) $valor])) {
            throw new \RuntimeException("El código de $campo '$valor' no está en la Norma N°231");
        }

        return (int) $valor;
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
