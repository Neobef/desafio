# No-show en Laravel — cómo montarlo

Requisitos: PHP 8.2+, Composer, SQLite (viene con PHP).

1. Crear un proyecto Laravel limpio y entrar:
   `composer create-project laravel/laravel no-show && cd no-show`
2. Activar el archivo de rutas de la API: `php artisan install:api`
3. Copiar el contenido de esta carpeta encima del proyecto (acepta sobrescribir `routes/web.php` y `routes/api.php`):
   `app/`, `config/noshow.php`, `database/`, `resources/views/`, `routes/`, `tests/`
4. Crear tablas y cargar los CSV (ya están en `database/data/`):
   `php artisan migrate && php artisan db:seed --class=DatosCsvSeeder`
5. Levantar: `php artisan serve` → http://localhost:8000 (pantallas) y http://localhost:8000/api/agenda (API)
6. Pruebas: `php artisan test`

## API
| Método | Ruta | Qué hace |
|---|---|---|
| GET | /api/agenda?fecha=2026-12-17 | Citas del día con `riesgo_inasistencia` |
| POST | /api/citas/{id}/estado `{estado}` | Cambia estado; si libera cupo lo devuelve |
| GET | /api/cupos | Cupos con sus ofertas |
| GET | /api/cupos/{id}/candidatos | Orden de a quién ofrecer |
| POST | /api/ofertas/{id}/responder `{respuesta: acepta\|rechaza\|no_contesta, por}` | Registra respuesta |
| GET | /api/panel · /api/recordatorios | Panel de la jefa · recordatorios priorizados |

