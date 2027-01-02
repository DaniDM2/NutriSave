# NutriSave

Aplicación Laravel 12 con arquitectura onion, Livewire 4, Neuron AI, DOMPDF, Redis, Horizon, PostgreSQL y Docker Compose.

## Stack

| Capa | Tecnología |
| --- | --- |
| Framework | Laravel 12 |
| Arquitectura | Onion (Domain → Application → Infrastructure → Presentation) |
| IA | Neuron AI (`neuron-core/neuron-laravel`) |
| PDF | DOMPDF (`barryvdh/laravel-dompdf`) |
| Colas | Redis + Laravel Horizon |
| Persistencia | PostgreSQL 16 |
| Frontend | Livewire v4 y Alpine.js (incluido en Livewire) |
| Runtime | Docker Compose (PHP-FPM, Nginx, Postgres, Redis, Horizon, Vite) |

## Arquitectura onion

Las dependencias apuntan hacia adentro. El dominio no conoce Laravel, Neuron ni DOMPDF.

```
app/
  Domain/            Contratos, value objects y excepciones de negocio
  Application/       Casos de uso (orquestación)
  Infrastructure/    Adaptadores: Neuron, DOMPDF, Eloquent, jobs de cola
  Http/ y Livewire/  Presentación
```

Los puertos se enlazan en `app/Providers/DomainServiceProvider.php`:

- `AiAgent` → `NeuronAiAgent`
- `PdfGenerator` → `DomPdfGenerator`

Los modelos Eloquent siguen en `app/Models` (infraestructura de persistencia de Laravel). Los repositorios de dominio se añaden en `app/Infrastructure/Persistence/Eloquent` a medida que crezcan los bounded contexts.

## Arranque con Docker

Requisitos: Docker Desktop y Compose.

```bash
cp .env.example .env
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate
```

Si ya existe un `.env` con `APP_KEY`, no hace falta regenerarla.

Servicios:

- App: http://localhost:8080
- Horizon: http://localhost:8080/horizon
- Vite (HMR): http://localhost:5173
- PostgreSQL: `localhost:5432` (usuario/clave `nutrisave` / `secret`)
- Redis: `localhost:6379`

Comandos útiles:

```bash
docker compose exec app php artisan migrate
docker compose exec app php artisan db:seed
docker compose exec app php artisan test
docker compose exec app php artisan horizon:status
docker compose logs -f horizon
```

Usuarios de prueba (idempotente): ver `docs/usuarios-de-prueba.md`.

## Neuron AI

El default de desarrollo es Gemini (tier gratuito de [AI Studio](https://aistudio.google.com/apikey)):

```dotenv
NEURON_AI_PROVIDER=gemini
GEMINI_KEY=
GEMINI_MODEL=gemini-3.5-flash-lite
```

Fallback local: `NEURON_AI_PROVIDER=ollama`. Los tests usan fakes; CI no llama a Gemini.

Proveedores soportados: `anthropic`, `gemini`, `openai`, `openai-responses`, `mistral`, `ollama`, `huggingface`, `deepseek`.

Nuevos agentes: `php artisan neuron:agent NombreDelAgente`. En este proyecto los agentes viven en `app/Infrastructure/Ai/Neuron` para no filtrar el SDK hacia el dominio.

## Correo (Resend)

Por defecto el correo local va al log (`MAIL_MAILER=log`): invitaciones, reset y el aviso de cupo (`MAX_USERS_NOTIFY_EMAIL`) se escriben en `storage/logs`. Tests y CI usan `MAIL_MAILER=array` y no llaman a Resend.

Para probar invitaciones o reset con envío real:

```dotenv
MAIL_MAILER=resend
MAIL_FROM_ADDRESS=onboarding@resend.dev
MAIL_FROM_NAME="${APP_NAME}"
RESEND_API_KEY=
```

Pon en `RESEND_API_KEY` una key de solo envío. Sin dominio verificado en Resend, el plan gratuito solo entrega al email de la cuenta; el remitente de prueba es `onboarding@resend.dev`. Con dominio verificado, usa un `MAIL_FROM_ADDRESS` de ese dominio (p. ej. `noreply@danidm2.dev`). Después, pide un reset o invita a un miembro del hogar y comprueba que el correo llega.

## Calidad y CI

Las ramas de trabajo abren PR a `develop`. A `main` solo se fusiona `develop`. Los PRs a `develop` y `main` corren GitHub Actions: tests, Pint, Larastan, Deptrac y audit. Un PR a `main` que no venga de `develop` falla el check `from-develop`. CI no llama a Gemini.

En local (o en Docker con `docker compose exec app`):

```bash
php artisan test
./vendor/bin/pint --test
./vendor/bin/phpstan analyse
./vendor/bin/deptrac analyse --fail-on-uncovered
composer audit --locked
```

## Tests

Los tests de PHPUnit usan SQLite en memoria. No requieren Docker:

```bash
php artisan test
```

El suite habitual no llama a Gemini. Hay un smoke opt-in contra la API real (dieta y análisis; aserciones de forma, no texto fijo). No entra en el verde de cada PR:

```bash
GEMINI_SMOKE=1 php vendor/bin/phpunit --configuration=phpunit.gemini.xml --group gemini
```

En Docker:

```bash
docker compose exec -e GEMINI_SMOKE=1 app vendor/bin/phpunit --configuration=phpunit.gemini.xml --group gemini
```

Hace falta `GEMINI_KEY` en `.env` y el flag `GEMINI_SMOKE=1`. Sin key o sin flag, el test se omite.

Horizon necesita las extensiones `pcntl` y `posix`, disponibles en el contenedor `app`, no en PHP de Windows.

## Carga (k6)

Los scripts de [`scripts/k6/`](scripts/k6/) miden sesiones concurrentes. No entran en CI. Usan correos `k6-loadtest-*@example.invalid` y no llaman a Gemini. Cómo instalar k6, lanzar las etapas y limpiar: [`scripts/k6/README.md`](scripts/k6/README.md).
