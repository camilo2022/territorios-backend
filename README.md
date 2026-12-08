# Territorios · Backend (Laravel 12)

API para organizar la predicación por territorios: usuarios, roles y permisos, catálogo País → Departamento → Ciudad → Barrio (con sus manzanas reales de OpenStreetMap), congregaciones con barrios asignados (todo el barrio o por manzanas), territorios de manzanas contiguas (sin límite), salidas semanales con capitán, registro de lo trabajado (completo o parcial por manzana), ciclos de avance, notificaciones ("Eventos"), reportes dinámicos y auditoría por registro.
Sigue la forma de trabajar de `kanri-backend`: Sanctum + spatie/laravel-permission + owen-it/laravel-auditing, rutas `/{recurso}/all|find|store|update|delete|restore|audit`, respuestas `{data, message, error}`, validación en FormRequests (`app/Http/Requests`) y menú dinámico (módulos/submódulos atados a un permiso).

## Puesta en marcha
```bash
composer install
cp .env.example .env && php artisan key:generate   # MySQL: DB_DATABASE=territorios
php artisan migrate:fresh --seed                    # catálogo geográfico, permisos, roles, menú, reportes, admin y datos de ejemplo (solo en local)
php artisan serve --port=8000                       # API en http://127.0.0.1:8000/api  (emulador Android: http://10.0.2.2:8000/api)
php artisan test                                    # usa la BD territorios_test (23 pruebas)
```
Usuarios: `admin` / `Admin2026*` (administración global: sin congregaciones, ve todo) · `prueba` / `Prueba2026*` (rol admin, congregación Metrópolis) · de ejemplo `encargado`, `coordinador`, `capitan` (Juan Pérez), `capitan2` (Ana Pérez), `publicador` (Metrópolis) y `norte`, `capitan_norte` (congregación Aeropuerto Norte), todos con `Demo2026*`.

## Modelo de datos
```
País → Departamento → Ciudad → Barrio (neighborhoods) → Manzanas (blocks)
                         └→ Congregación ⇄ Usuarios        (model_has_congregations, model_type 'user')
                            Congregación ⇄ Barrios         (model_has_congregations, model_type 'neighborhood', partial = todo o parte)
                            Congregación → Territorio (manzanas contiguas suyas) → Salida semanal → Registro de predicación
```
- **Catálogo geográfico** (`countries`, `departments`, `cities`): el mismo de kanri (250 países, 5140 departamentos y las 1122 ciudades de Colombia del dataset abierto *countries-states-cities*, ODbL). En `kanri-backend/public` no hay JSON de ubicaciones; se exportó de la base de kanri (`kanri_etl`) a `database/seeders/data/locations.json` y `LocationsSeeder` lo inserta por lotes (no necesita internet ni la base de kanri).
- **Barrio** (`neighborhoods`): nombre, ciudad, contorno opcional (GeoJSON) y su catálogo de **manzanas**.
- **Congregación**: nombre y ciudad (el departamento y el país salen de la ciudad). Se le asignan barrios: **todo el barrio** o **parte del barrio** (se escogen manzanas). La asignación efectiva es **por manzana**: `blocks.congregation_id` es la congregación dueña (null = libre) y cada manzana es de una sola congregación a la vez; un barrio puede repartirse entre varias congregaciones (pivote polimórfico de muchos a muchos `model_has_congregations`, con `partial`).
- **Usuarios ↔ congregaciones**: muchos a muchos por el mismo pivote. Un usuario **sin congregaciones es administración global**. Con varias, la app escoge la congregación activa y la manda como `congregation_id` (se valida que sea suya: `App\Support\Congregations::resolve`).
- **Territorio** (`territories`, la tarjeta de predicación): de **manzanas contiguas, sin límite** de su congregación (`AppRulesAssignableBlocks`: al menos una, que existan, que sean de la congregación, que no estén en otro territorio y que sean vecinas: algún vértice a menos de 60 m). Su contorno es la unión de sus manzanas y su barrio principal el de la mayoría.
- **Salida semanal** (`outings`): día y hora, capitán (y auxiliar) de la congregación del territorio, y el territorio que se va a predicar.
- **Aislamiento**: filtros globales (`BelongsToCongregation`, `AssignedToCongregation`, `ScopedThroughTerritory`) con `whereIn(congregation_id, congregaciones del usuario)`; las reglas `exists` usan `App\Support\Scope::exists`. Cada congregación solo ve sus manzanas, territorios, salidas, registros, usuarios y notificaciones.
- **Ciclos** (`TerritoryService`): un ciclo empieza con el primer registro y se cierra cuando todas las manzanas quedan completas; el avance cuenta una manzana parcial como `partial_block_weight` (0,5). Colores del mapa: verde (trabajada hace menos de `stale_days`), amarillo (hace más, o a medias), rojo (nunca/pendiente).
- **Sin conexión**: `POST /records/store` y `POST /outings/record/{id}` aceptan `client_uuid` (reenviar no duplica).

## Menú (seeder `ModulesAndSubmodulesSeeder`)
- **Configuración**: Módulos, Usuarios, Roles, Permisos, Eventos (`/notifications`), Importar territorios (GeoJSON), Parámetros.
- **Administración**: Mapa general (selector de congregación), Congregaciones (dentro: barrios asignados, territorios asignados, usuarios, mapa de la congregación), País → Departamentos → Ciudades → Barrios → Manzanas (cada nivel abre el siguiente filtrado por su padre).
- **Programación**: Salidas semanales y Mis salidas (el lugar de la salida es la dirección del hermano anfitrión).
- **Reportes**: reportes dinámicos.
Territorios, barrios y manzanas ya no son menús sueltos (viven dentro de la congregación y del barrio). "No visitar" no se usa en la app (la tabla y la ruta `/do_not_visit` siguen).

## Endpoints principales
| | |
|---|---|
| `POST /auth/login` · `GET /auth/user` | sesión: usuario, permisos, menú, `congregations`, `is_global`, `unread_notifications` |
| `/countries` `/departments?country_id=` `/cities?department_id=` `/neighborhoods?city_id=` `/blocks?neighborhood_id=` | catálogo (CRUD + audit) |
| `GET /neighborhoods/map/{id}` · `POST /neighborhoods/osm_blocks/{id}` | manzanas del barrio en GeoJSON · traer manzanas de OSM |
| `/congregations` · `GET /congregations/find/{id}` · `POST /congregations/assign_neighborhood/{id}` `{neighborhood_id, mode: all|partial, block_ids}` · `DELETE /congregations/unassign_neighborhood/{id}` · `GET /congregations/neighborhood_options/{id}` · `PUT /congregations/users/{id}` | congregaciones, barrios (todo o parte) y usuarios |
| `/territories` `{congregation_id?, number, name, block_ids[]}` · `PUT /territories/blocks/{id}` · `/territories/map/{id}` · `/territories/history/{id}` · `POST /territories/import {neighborhood_id, geojson}` | territorios |
| `GET /blocks/map?congregation_id=&neighborhood_id=&territory_id=&bbox=` | mapa general por manzanas con `map_status` |
| `/outings` (`congregation_id`, `week`, `mine`, `upcoming`) · `POST /outings/record/{id}` · `/records` | programación y registro |
| `GET /notifications/all` · `PATCH /notifications/read/{id}` · `POST /notifications/read_all` · `/notification_types` | Eventos (notificaciones) |
| `GET /reports/all` · `GET /reports/find/{id}` · `POST /reports/{id}/generate` · `GET /reports/territory/{id}/pdf` | reportes dinámicos y tarjeta PDF |
| `GET /{recurso}/audit/{id}` · `/settings/all` · `/audits/all` | historial por registro, parámetros, auditoría general |

## Notificaciones ("Eventos")
Tabla `notifications` (`App\Services\NotificationService`): una fila por usuario destinatario, con `notification_type_id` (catálogo `notification_types`), título, mensaje, congregación, entidad a abrir (`model_type`/`model_id`) y `read_at` (sin leer = nulo). Los destinatarios de cada tipo salen de `notification_type_recipients` (usuario, permiso, rol, rango o asignación). Tipos: `congregation_created`, `congregation_updated`, `neighborhood_assigned`, `territory_created`, `outing_created`, `outing_territory`, `territory_worked` (p. ej. «Ana Pérez registró T-01 · completo · 2 manzanas»). Cada usuario ve las suyas; el contador de la campana son las de `read_at` nulo. Push con FCM queda pendiente.

## Reportes dinámicos
Como los de kanri: cada reporte es una fila de `reports` con `settings` (modelo base, grupos de columnas con `data_key` por relaciones, tipos `date|ago|boolean|status|count|stat|week`, y filtros `select|date_range|boolean|number|months_without`) y un permiso `reports.view.<slug>` (`App\Services\ReportEngine`). Para agregar un reporte basta agregarlo en `ReportsSeeder` (o insertar la fila) y dar el permiso: aparece solo en la app. Iniciales: Historial de un territorio, Avance por territorio, Territorios sin trabajar, Salidas por congregación y semana. Sin exportación a Excel (kanri usa Maatwebsite; aquí no está instalado).

## Manzanas reales desde OpenStreetMap
Las manzanas se generan con las **calles** de OSM (API Overpass): las calles forman un grafo plano y cada cara cerrada es una manzana (`app/Services/Osm/BlockPolygonizer.php`). Se descartan isletas (< 400 m²), áreas sin calles (> 60 000 m²) y separadores (< 12 m); cada manzana se encoge 5 m.
- `POST /neighborhoods/osm_blocks/{id}` (permiso `blocks.store`, 6/min): `{bbox?: [S, W, N, E], preview?, refs?, inset?, include_service?, prefix?}`; sin `bbox` usa el contorno del barrio. Idempotente (no duplica por `source_ref` ni por geometría, en ningún barrio).
- Comando: `php artisan blocks:from-osm {barrio(id o nombre)} [--bbox=S,W,N,E] [--inset=5] [--service] [--prefix=MZ] [--dry-run] [--export=archivo.geojson]`.
- Overpass: `OVERPASS_ENDPOINTS`, `OVERPASS_USER_AGENT` (`territorios-app/1.0`), caché 7 días en `storage/app/osm`, una petición a la vez.
- **Atribución (ODbL)**: datos © OpenStreetMap contributors, licencia ODbL 1.0. Toda pantalla o archivo con estas manzanas debe decir «© OpenStreetMap contributors»; si se redistribuye la base de manzanas, con la misma licencia.

## Datos de ejemplo (`DemoSeeder`, reproducible sin internet)
`database/seeders/data/neighborhoods.json` + `<barrio>-blocks.geojson` (generados con el pipeline de OSM). Congregación **Metrópolis** (Cúcuta) con: Virgilio Barco, 6 de Reyes, El Cerrito, San Gerardo, El Tunal, Metrópolis, García Herreros, Aeropuerto (solo la franja de la Calle 15 con Avenida 2 hasta la Calle 24), Cenabastos y Puerto Santander (municipio). **Aeropuerto Norte** tiene otra parte de Aeropuerto y el resto del barrio queda libre (barrio repartido por manzanas). 35 territorios T-01… de Metrópolis y 3 N-01… de Aeropuerto Norte (1 a 5 manzanas según su tamaño), con registros completos y parciales en ciclos actuales y viejos (verde/amarillo/rojo), una salida pasada registrada, dos próximas y sus notificaciones.
Precisión de los barrios (OSM no tiene sus límites): con punto de OSM y cuadro de ~660 m: Virgilio Barco, El Cerrito, García Herreros, Cenabastos (polígono de la Central de Abastos). **Aproximados** (no están en OSM; ubicados con prensa e ICBF): San Gerardo, El Tunal, Metrópolis, el contorno de Aeropuerto y Puerto Santander. **«6 de Reyes»** no existe en OSM ni en los listados consultados: se dejó el nombre literal y se ubicó en el barrio «6 de Enero» (Día de Reyes), que queda lejos de los demás; hay que confirmarlo.
