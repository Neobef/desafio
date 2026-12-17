# No-show: cupos que no se pierden

Herramienta para la secretaria de admisión de un centro médico ambulatorio ficticio: ver la agenda del día, registrar quién llegó, no asistió o canceló, y ofrecer cada cupo liberado a la persona correcta de la lista de espera. Incluye panel para la jefa del centro, API JSON y pruebas.
Todos los datos del paquete son ficticios.

## Cómo ejecutar
git clone <url-del-repo> && cd <carpeta>
composer install
copy .env.example .env      (en Linux/Mac: cp .env.example .env)
php artisan key:generate
php artisan migrate --seed --seeder=DatosCsvSeeder
php artisan serve
php artisan test

## Qué hace (historias de usuario)
- **Agenda por día** (calendario, flechas, «Hoy»): citas por profesional y box con su estado y los cambios permitidos. Días anteriores sin agenda detallada muestran el historial de asistencia (hasta 6 meses) en solo lectura.
- **Registrar llegó / no asistió / canceló** (R1) con los botones de cada cita.
- **Cupos y ofertas**: al cancelar con 60 min o más (R2) se ofrece a la primera persona, con el motivo, quiénes siguen en la fila y a quiénes se descartó y por qué (R4).
- **Aceptó / rechazó / no contestó**: pasa a la siguiente; cada oferta queda registrada y no se puede borrar (R5).
- **Panel de la jefa**: cupos liberados y recuperados, tasa, motivos de pérdida, historial de ofertas y cifras de los últimos 6 meses.
- **Recordatorios priorizados**: más inasistencias en 90 días, luego sin confirmar, luego la hora más próxima.
- **Ficha de paciente**: asistencia de 6 meses, citas y lista de espera.

## Cómo se usan los archivos del paquete
| Archivo | Uso |
|---|---|
| `agenda.csv` | Se carga en `citas` (incluye consulta clínica e identificador) |
| `lista_espera.csv` | Se carga en `lista_espera`; base de R3 y R4 |
| `centros.csv` | Se carga en `centros`; se muestra con comuna y región oficiales |
| `historial_asistencia.csv` | Base de R7, de los días pasados del calendario y del panel |
| `ejemplos_aceptacion.json` | Leído directamente por `EjemplosAceptacionTest` (CA1-CA5 y los dos ejemplos con los archivos) |
| `codigos_n231/*.csv` | Listas oficiales (especialidad, consulta clínica, identificador, región, comuna) leídas por `app/Support/NormaN231.php`; el seeder rechaza códigos que no estén y se muestran los nombres oficiales |
| `CODIGOS_N231.md` | Referencia de qué códigos usa el paquete |
| `LEEME.txt` | Fecha de referencia, estados y diccionario de columnas |
Las listas originales de la Norma N°231 están copiadas sin cambios en `database/data/codigos_n231/`.

## Reglas de negocio
R1 `EstadoCita` · R2 y R6 `CitaService` · R3, R4 y R5 `ListaEsperaService` · R7 `RiesgoService`. El riesgo se calcula con los 90 días hasta el día que se está mirando.

## API (JSON)
`GET /api/agenda?fecha=` · `POST /api/citas/{id}/estado` · `GET /api/cupos` · `GET /api/cupos/{id}/candidatos` · `POST /api/ofertas/{id}/responder` · `GET /api/panel` · `GET /api/recordatorios` · `GET /api/pacientes/{id}` · `GET /api/catalogos`. Parámetro opcional `ahora=` para simular la hora.

## Decisiones
- R1 al pie de la letra: agendada no pasa directo a `llego`; primero se confirma.
- R4 considera cualquier solapamiento de horario, no solo igual hora de inicio.
- Quien acepta recibe una cita nueva en el mismo box y hora, y sale de la lista de espera.
- Una oferta a la vez por cupo; la oferta nace `pendiente` y se completa con la respuesta.
- Los días pasados con solo historial son de solo lectura, porque el historial no trae hora, profesional ni box.
- Nombres de especialidad: se muestran los oficiales de la N°231, que difieren de los del CSV (p. ej. «Salud mental» → «Psiquiatría Adulto»).
- no desplegado; se ejecuta localmente

## Qué dejé fuera
- Login real (se elige la secretaria en una lista), envío real de llamadas o mensajes, integración con la ficha clínica.
- Motivo de cancelación, edición de estados de días pasados, carga de CSV desde la pantalla.
- Zona horaria: se usa la del servidor.

## Cómo usé y validé la IA
- Claude (Anthropic) generó el código a partir del enunciado, iterando con los CSV entregados. La primera versión fue un prototipo web de una página con las mismas reglas.
- Validación: pruebas automáticas basadas en `ejemplos_aceptacion.json`, más pruebas de transiciones, lista de espera, consistencia de los CSV y pantallas. Claude no pudo ejecutar PHP en su entorno, por lo que las pruebas de Laravel las corre quien lo instala: **resultado de `php artisan test`: 33 pruebas, 33 pasan
