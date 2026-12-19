## English summary

**Real-time auction platform** (technical challenge for Adrián Mercado Subastas). Each lot opens and closes at a fixed date and time and accepts bids that beat the current price by at least the minimum increment; when a lot closes, the highest bidder wins. Price, leading bidder and countdown update live for everyone over WebSockets.

- **Backend:** Laravel 13 (PHP 8.4) modular monolith with `Auction`, `IAM` and `Translation` modules, built with Laravel Actions and repository contracts; token authentication with Laravel Sanctum.
- **Real time:** Laravel Reverb (WebSockets) and Redis queues.
- **Data:** MySQL 8.4; Redis 7 for cache and queues.
- **Concurrency:** bids run in a transaction with `SELECT … FOR UPDATE`, backed by a `UNIQUE(auction_id, amount)` constraint; money is stored as `DECIMAL(12,2)` and handled with bcmath (no floats).
- **Frontend:** Vue 3 + Vite + Pinia + Vue Router, with Laravel Echo for live updates.
- **Tests:** Pest on the backend, 41 tests run against MySQL (one per Action plus an end-to-end auction flow).
- **Run locally:** `docker compose up -d --build` (requires Docker).

*The full technical documentation below is in Spanish.*

---

# Subastas en tiempo real — Challenge Adrián Mercado Subastas

Aplicación de subastas por tiempo: cada lote abre y cierra en una fecha fija, acepta ofertas que superen la actual
por el incremento mínimo y, al cerrar, queda un ganador. Precio, líder y cuenta regresiva se actualizan en vivo
para todos por WebSockets.

- **Backend:** Laravel 13 (PHP 8.4) como monolito modular: módulos `Auction`, `IAM` y `Translation`.
- **Tiempo real:** Laravel Reverb (WebSockets) + colas en Redis.
- **Base de datos:** MySQL 8.4. **Caché, colas:** Redis 7.
- **Frontend:** Vue 3 + Vite + Pinia + Vue Router.
- **Tests:** Pest en el backend: un test unitario por Action y un test end-to-end de una subasta completa.
  El frontend no tiene tests (no llegué; ver "Pendiente").

## Levantar todo (un solo comando)

Requisito: Docker Desktop.

```bash
docker compose up -d --build
```

La primera vez tarda unos minutos (instala dependencias, crea la base, corre migraciones y seeders).
El servicio `app` queda `healthy` cuando terminó de prepararse; el resto arranca después.

| Qué | URL / puerto |
|---|---|
| Frontend (Vue) | http://localhost:5173 |
| API REST | http://localhost:8000/api |
| WebSockets (Reverb) | ws://localhost:8080 |
| MySQL (cliente externo) | `localhost:3307` — usuario `auctions`, contraseña `secret` |

### Usuarios de prueba

`ana@demo.test`, `bruno@demo.test`, `carla@demo.test` — contraseña `password`.
El seeder crea además cinco lotes de ejemplo: en curso, por empezar y finalizados.

Para ver el tiempo real, abrí el mismo lote en dos navegadores (o una ventana normal y una de incógnito) con
usuarios distintos: lo que oferta uno le aparece al otro sin recargar.

Los lotes de demo se crean con horarios relativos al momento en que se levanta el proyecto. Si quedó levantado
mucho tiempo y ya no hay lotes en curso, se regeneran con:

```bash
docker compose exec app php artisan migrate:fresh --seed
```

## Tests

```bash
docker compose exec app vendor/bin/pest          # backend: 41 tests
```

Los tests del backend corren contra una base MySQL propia (`auctions_testing`, creada por
`docker/mysql/init/`), no contra SQLite: el bloqueo de filas (`SELECT … FOR UPDATE`) se prueba con el motor real.

## API

Todas las respuestas son JSON. Los errores tienen la forma `{ message, code?, context?, errors? }`;
`message` ya viene en español y `code` es estable para que el frontend decida qué hacer.

| Método | Ruta | Auth | Respuestas |
|---|---|---|---|
| GET | `/api/translations/{locale}` | — | 200 (con ETag) · 304 · 404 |
| POST | `/api/auth/register` | — | 201 · 422 |
| POST | `/api/auth/login` | — | 200 · 401 · 422 · 429 |
| POST | `/api/auth/logout` | token | 204 · 401 |
| GET | `/api/auth/me` | token | 200 · 401 |
| GET | `/api/auctions?status=active\|scheduled\|finished&page=` | — | 200 · 422 |
| GET | `/api/auctions/{id}` | — | 200 · 404 |
| GET | `/api/auctions/{id}/bids?page=` | — | 200 · 404 |
| POST | `/api/auctions` | token | 201 · 401 · 422 |
| POST | `/api/auctions/{id}/bids` | token | 201 · 401 · 403 · 404 · 409 · 422 · 429 |

Códigos de error de las ofertas: `auction.not_active` (409), `auction.already_highest_bidder` (409),
`auction.owner_cannot_bid` (403), `auction.bid_too_low` (422, con `context.minimum_amount`), `auction.not_found` (404).

### Eventos en vivo (canales públicos)

| Canal | Evento | Payload |
|---|---|---|
| `auctions.{id}` y `auctions` | `bid.placed` | `{ bid, auction }` |
| `auctions.{id}` y `auctions` | `auction.closed` | `{ auction }` con `winner` |

## Estructura

```
backend/app/Modules/
  Auction/      subastas y ofertas: Actions, Models, Repositories, Services, Events, Lang, Routes…
  IAM/          usuarios, registro, login, tokens (Sanctum)
  Translation/  sirve los textos de todos los módulos como JSON plano "modulo.clave"
frontend/src/
  api/          ÚNICO punto de contacto con el backend: http.js (fetch) y echo.js (WebSockets)
  components/   board/ (tablero), auction/, layout/, ui/
  composables/  useAuctionLive, useCountdown
  views/        Catálogo, Lote, Publicar, Ingresar/Crear cuenta
docker/         Dockerfile de PHP, nginx, init de MySQL
```

## Decisiones

**Monolito modular.** Tres módulos con sus propias rutas, migraciones, textos y provider: `Auction` (subastas y
ofertas juntas, porque la validez de una oferta depende del estado de la subasta y se decide en la misma
transacción), `IAM` (usuarios y tokens) y `Translation`. Auction no importa el modelo `User`: pide los nombres a
IAM a través de un contrato. Descarté microservicios porque para este alcance solo suman complejidad.

**Actions + repositorio.** Cada caso de uso es una Action (`lorisleiva/laravel-actions`) con su validación al lado.
Las Actions dependen de un contrato de repositorio, no de Eloquent, lo que permite agregar caché como decorador
sin tocarlas. Los errores de negocio son excepciones con nombre (`BidTooLowException`, etc.) y cada módulo las
traduce a un código HTTP en un solo lugar.

**Reglas de la oferta.** Se acepta si la subasta está en curso, quien oferta no es el vendedor ni el que ya va
ganando, y el monto es al menos el precio base (primera oferta) o el precio actual más el incremento mínimo.
El estado se calcula a partir de las fechas, así que nunca entra una oferta fuera de horario aunque el proceso
que cierra las subastas se atrase.

**Concurrencia.** La oferta corre en una transacción con `SELECT … FOR UPDATE` sobre la subasta, y la tabla de
ofertas tiene `UNIQUE(auction_id, amount)`. Si dos personas ofertan lo mismo a la vez, gana la primera y la
segunda recibe el nuevo mínimo. Los eventos se emiten después del commit.

**Cierre.** Un comando programado cada 5 segundos abre las subastas que empezaron y cierra las vencidas: estado
finalizado, ganador = mayor postor. Es idempotente.

**Dinero.** `DECIMAL(12,2)` en la base, strings en el JSON y `bcmath` en PHP. Nada de floats.

**Modelo de datos.** `users`, `auctions`, `bids`. En `auctions` guardo precio actual, cantidad de ofertas y líder
para no calcularlos por cada fila del catálogo; solo cambian dentro de la transacción de la oferta. Índices por
estado y fechas para los filtros y el cierre, y `CHECK` en MySQL para precios, incremento y fechas.

**Tiempo real.** PHP-FPM no mantiene conexiones abiertas, así que uso Laravel Reverb como servidor WebSocket en
su propio contenedor. La oferta dispara un evento que pasa por la cola de Redis y llega a todos los que miran
el lote. Canales públicos: precio y líder son información pública (solo viaja el nombre, nunca el email).

**Caché.** El detalle de una subasta se cachea en Redis y se invalida al ofertar o cerrar. Las traducciones se
cachean y se sirven con ETag.

**Textos.** Cada módulo tiene su archivo de idioma y el backend los expone en `GET /api/translations/es` como
`"modulo.clave": "texto"`. El frontend los usa con las mismas claves (`translate('auction.bid.minimum')`), así no
hay textos duplicados.

**Frontend.** Prioricé la experiencia del comprador: la oferta mínima siempre visible junto al botón, montos
rápidos, cuenta regresiva corregida con la hora del servidor, aviso cuando te superan y un mensaje claro cuando
no podés ofertar. Toda la comunicación con el backend pasa por `src/api/`: `fetch` para la API y Laravel Echo
para Reverb. Si se corta la conexión en vivo, al volver la pantalla se actualiza sola (los eventos emitidos
mientras tanto no se reenvían). Si el backend rechaza una oferta porque alguien ofertó antes, también.

**Tests.** Un test por cada Action, con el caso correcto y sus fallas esperadas, y un test end-to-end que recorre
una subasta completa por la API. Corren sobre MySQL porque lo que importa probar (bloqueos, restricciones,
decimales) depende del motor.

**Docker.** Un solo comando. El contenedor `app` prepara todo (dependencias, `.env`, migraciones, seeders,
permisos) y el resto de los servicios espera a que esté listo. `vendor/` vive en un volumen de Docker y no en la
carpeta compartida: en Windows y Mac leer miles de archivos a través de la carpeta compartida sumaba 1–3 segundos
a cada request.

## Pendiente

No llegué con el tiempo del challenge:

- Tests del frontend (Vitest) y E2E en el navegador (Playwright).

Lo que agregaría después: fotos de los lotes, precio de reserva, extender el cierre si entra una oferta en el
último minuto, oferta automática, aviso por email al ganador, CI y documentación de la API con OpenAPI.
