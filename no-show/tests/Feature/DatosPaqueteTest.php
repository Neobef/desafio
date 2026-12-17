<?php

namespace Tests\Feature;

use App\Models\Centro;
use App\Models\Cita;
use App\Models\HistorialAsistencia;
use App\Models\ListaEspera;
use App\Services\RiesgoService;
use App\Support\NormaN231;
use Carbon\Carbon;
use Database\Seeders\DatosCsvSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Comprueba que los CSV del paquete se cargaron completos y son consistentes con las reglas. */
class DatosPaqueteTest extends TestCase
{
    use RefreshDatabase;

    /** Cuenta las filas de datos de un CSV (sin la cabecera ni líneas vacías). */
    private function filas(string $archivo): int
    {
        return count(array_filter(file(database_path("data/$archivo"), FILE_IGNORE_NEW_LINES), fn ($l) => trim($l) !== '')) - 1;
    }

    /** Se cargan todas las filas de los cuatro CSV. */
    public function test_se_cargan_todas_las_filas(): void
    {
        $this->seed(DatosCsvSeeder::class);
        $this->assertSame($this->filas('agenda.csv'), Cita::count());
        $this->assertSame($this->filas('lista_espera.csv'), ListaEspera::count());
        $this->assertSame($this->filas('historial_asistencia.csv'), HistorialAsistencia::count());
        $this->assertSame($this->filas('centros.csv'), Centro::count());
    }

    /** Las listas oficiales se leen de los CSV originales de la Norma N°231. */
    public function test_listas_oficiales_se_leen_de_los_csv(): void
    {
        $this->assertSame('Cardiología', NormaN231::especialidades()[3]);
        $this->assertSame('Traumatología y Ortopedia', NormaN231::especialidades()[53]);
        $this->assertSame('Número de Historia Clínica', NormaN231::identificadores()[7]);
        $this->assertSame('Ñuñoa', NormaN231::comunas()[13120]);
        $this->assertSame('Metropolitana de Santiago', NormaN231::regiones()[13]);
    }

    /** Los códigos de especialidad, consulta e identificador son los oficiales de la Norma N°231. */
    public function test_codigos_son_de_la_norma_n231(): void
    {
        $this->seed(DatosCsvSeeder::class);
        foreach (Cita::pluck('especialidad_codigo')->unique() as $c) {
            $this->assertArrayHasKey($c, NormaN231::especialidades());
        }
        foreach (Cita::pluck('tipo_consulta_codigo')->unique() as $c) {
            $this->assertArrayHasKey($c, NormaN231::consultas());
        }
        $this->assertSame('Providencia, Región Metropolitana de Santiago', Centro::find('CEN-01')->ubicacion());
    }

    /** R6 sobre los datos reales: ninguna cita activa se solapa con otra en el mismo box. */
    public function test_no_hay_choques_de_box_en_la_agenda(): void
    {
        $this->seed(DatosCsvSeeder::class);
        $citas = Cita::where('estado', '!=', 'cancelada')->get();
        foreach ($citas->groupBy('box') as $delBox) {
            foreach ($delBox as $a) {
                foreach ($delBox as $b) {
                    $this->assertTrue($a->id === $b->id || ! ($a->inicio->lt($b->fin()) && $b->inicio->lt($a->fin())), "Choque {$a->id}/{$b->id}");
                }
            }
        }
    }

    /** CA5 con los datos reales: PAC-052 aparece con riesgo al abrir la agenda del 16-12. */
    public function test_pac_052_riesgo_el_16_de_diciembre(): void
    {
        $this->seed(DatosCsvSeeder::class);
        $this->assertTrue(app(RiesgoService::class)->esRiesgo('PAC-052', Carbon::parse('2026-12-16')));
    }

    /** Toda persona en lista de espera pertenece a un centro que existe. */
    public function test_lista_de_espera_apunta_a_centros_existentes(): void
    {
        $this->seed(DatosCsvSeeder::class);
        $this->assertSame([], ListaEspera::pluck('centro_id')->unique()->diff(Centro::pluck('id'))->values()->all());
    }
}
