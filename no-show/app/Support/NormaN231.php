<?php

namespace App\Support;

/**
 * Listas oficiales de la Norma Técnica N°231 (Ministerio de Salud / DEIS).
 * Se leen de los CSV originales en database/data/codigos_n231/ (UTF-8 con BOM, separador ";", columnas Código;Valor).
 * Cada lista se devuelve como arreglo [código => nombre].
 */
class NormaN231
{
    /** Listas ya leídas, para no abrir el mismo archivo muchas veces en una petición. */
    private static array $cache = [];

    /** Lee una lista oficial por nombre de archivo (con memoria). */
    public static function lista(string $archivo): array
    {
        return self::$cache[$archivo] ??= self::leer($archivo);
    }

    /** Abre el CSV, salta la cabecera y arma [código => valor]. */
    private static function leer(string $archivo): array
    {
        $f = fopen(database_path("data/codigos_n231/$archivo"), 'r');
        fgetcsv($f, 0, ';', '"', ''); // cabecera "Código;Valor"
        $lista = [];
        while (($fila = fgetcsv($f, 0, ';', '"', '')) !== false) {
            if (count($fila) >= 2 && trim($fila[0]) !== '') {
                $lista[(int) trim($fila[0])] = trim($fila[1]);
            }
        }
        fclose($f);

        return $lista;
    }

    /** Especialidades y subespecialidades médicas. */
    public static function especialidades(): array
    {
        return self::lista('especialidad-subespecialidad_medica_v1_0_0.csv');
    }

    /** Consulta clínica (1 primera consulta, 2 seguimiento). */
    public static function consultas(): array
    {
        return self::lista('consulta_clinica_v1_0_0.csv');
    }

    /** Tipo de identificador (7 = Número de Historia Clínica). */
    public static function identificadores(): array
    {
        return self::lista('tipo_identificador_v1_0_0.csv');
    }

    /** Regiones de Chile. */
    public static function regiones(): array
    {
        return self::lista('region_v1_0_0.csv');
    }

    /** Comunas de Chile. */
    public static function comunas(): array
    {
        return self::lista('comuna_v1_0_0.csv');
    }

    /** Devuelve el nombre oficial de un código, o el código mismo si no está en la lista. */
    public static function nombre(array $catalogo, mixed $codigo): string
    {
        return $catalogo[(int) $codigo] ?? (string) $codigo;
    }

    /** Todas las listas juntas (para la API /api/catalogos). */
    public static function todos(): array
    {
        return ['especialidades' => self::especialidades(), 'consultas' => self::consultas(),
            'identificadores' => self::identificadores(), 'regiones' => self::regiones(), 'comunas' => self::comunas()];
    }
}
