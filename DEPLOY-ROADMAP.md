# Roadmap de despliegue NutriSave

Documento de entrega del hosting. **No es una guía de implementación en curso:** el código de cada fase se hace después, en una rama y un PR según el desglose de abajo.

Complementa [`ROADMAP.md`](ROADMAP.md) (producto). Este archivo no sustituye esas fases ni mezcla dominio, Livewire o agentes Neuron.

Objetivo: publicar la app en un Droplet de DigitalOcean con el mismo patrón que Mailbox, para portfolio y uso en casa.

```text
Navegador → https://nutrisave.danidm2.dev
         → Cloudflare (TLS)
         → cloudflared en el Droplet
         → http://127.0.0.1:8080  (nginx del compose)
```

## Fuera de alcance (v1 de despliegue)

- Cloudflare Access (se podrá añadir después; de momento la puerta es el login de la app)
- SMTP propio (Postfix u otro en el Droplet)
- Meter NutriSave en el Droplet de 1 GB de Mailbox
- VPC nueva (se reutiliza `default-ams3`)
- Llamadas reales a Gemini o Resend en CI
- Cerrar `/register` (queda público mientras no haya Access)
- Seed de usuarios de prueba en producción

## Decisiones de hosting

- **URL:** `https://nutrisave.danidm2.dev`. Subdominio en Cloudflare; la IP del Droplet no sirve la app.
- **Droplet:** uno nuevo, **2 GB RAM**, Ubuntu 24.04, región AMS3, project `portfolio`. Swap 2 GB. NutriSave no cabe de forma holgada en el Droplet de Mailbox (PHP-FPM + Horizon + Postgres + Redis + DOMPDF).
- **VPC:** la misma `default-ams3`. No hace falta otra VPC ni “actualizarla” para dos apps.
- **Exposición:** `cloudflared` + UFW solo OpenSSH (22). Compose de producción publica nginx en `127.0.0.1:8080`. Postgres y Redis no se publican al host.
- **Compose:** [`docker-compose.yml`](docker-compose.yml) sigue siendo el de desarrollo (Vite, puertos locales). Producción usa overlay (`docker-compose.prod.yml`): sin Vite, `npm run build`, restart, volúmenes persistentes.
- **Secretos:** `.env` solo en el servidor (`/opt/nutrisave/.env`). `GEMINI_KEY` en el VPS es la misma clave gratuita que en local. GitHub Actions secrets: solo `DROPLET_HOST`, `DROPLET_USER`, `DROPLET_SSH_KEY`. Ni Gemini ni Resend ni `APP_KEY` van a GitHub.
- **HTTPS detrás del Tunnel:** Laravel debe confiar en el proxy (`X-Forwarded-Proto`) para generar enlaces `https://…` en invitaciones y reset. En el VPS: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://nutrisave.danidm2.dev`, `SESSION_SECURE_COOKIE=true`.
- **Horizon en production:** `maxProcesses` = 1 (un Droplet pequeño; no 10 workers).
- **Persistencia:** volúmenes `pgsql_data` / `redis_data` y `storage/` (PDFs, fotos de báscula). El deploy **nunca** hace `db:seed` ni `docker compose down -v`. Backup: `pg_dump`, copia de `storage/app/private`, snapshot del Droplet. Aquí hay datos de casa; no hay reseed diario.
- **Correo:** proveedor **Resend** (plan gratuito). Local por defecto sigue en `MAIL_MAILER=log`. Se activa con `MAIL_MAILER=resend` + `RESEND_KEY`. Tests y CI: `MAIL_MAILER=array`. Sin dominio verificado en Resend, el plan gratuito solo entrega al email de la cuenta. `MAIL_FROM_ADDRESS` de un dominio verificado (p. ej. `noreply@danidm2.dev`).
- **Deploy automático:** push o merge a `main` → GitHub Actions entra por SSH y reconstruye el stack (mismo esquema que Mailbox). CI habitual no llama a Gemini.
- **Guía operativa:** `docs/digitalocean-portfolio.md` (estilo Mailbox: IPs, SSH, Tunnel, comandos). **No se versiona:** va al `.gitignore`. Este roadmap sí se versiona: lista de PRs y criterio de hecho, sin secretos.

```mermaid
flowchart LR
  Browser[Navegador]
  CF[Cloudflare TLS]
  Tunnel[cloudflared]
  Nginx[nginx 127.0.0.1:8080]
  App[PHP-FPM y Horizon]
  Data[Postgres Redis storage]
  Browser --> CF --> Tunnel --> Nginx --> App --> Data
```

## Cómo partir ramas y PRs

Convención: `chore/deploy-<nn>-<slug>` desde `develop`. Un PR, un tema. Merge a `develop` en orden (no stacked PRs). Objetivo de revisión: pocos archivos de un mismo tipo.

Reglas:

- Un PR de Compose no incluye Resend, Actions ni la guía del Droplet.
- Un PR de mail no incluye dominio, UI ni cambios de DietPlan.
- El workflow de deploy asume que el overlay de producción ya está en `main`.
- Si un PR se acerca a ~15 archivos o mezcla capas, partirlo.
- Cada PR de código incluye tests del trozo que toca y nada de scope extra.
- CI no envía correo ni llama a Gemini.
- Nada de paquetes, overlay, workflow ni cambios de runtime hasta que se abra la primera rama `chore/deploy-01-prod-compose`.

El primer despliegue en el Droplet (fase ops) **no es un PR de aplicación**. Se hace cuando `01` y `02` (y, si se quiere mail real, `03`) ya están en la rama que se vaya a publicar. `04` puede ir después del primer arranque manual: el primer `up` no depende de Actions.

## Desglose por fase (rama → PR)

### Fase deploy 1 — Compose de producción

- `chore/deploy-01-prod-compose` — overlay `docker-compose.prod.yml`: sin servicio `vite`; nginx solo en `127.0.0.1:8080`; sin publicar `5432`/`6379`; `restart: unless-stopped`; mismos volúmenes de Postgres/Redis y bind de `storage/`. Comentarios en `.env.example` de vars de producción (`APP_ENV`, `APP_DEBUG`, `APP_URL`, cookies, passwords). Sin trust proxies, sin Resend, sin workflow. El compose de desarrollo no cambia de comportamiento en local.

### Fase deploy 2 — Runtime HTTPS

- `chore/deploy-02-https-runtime` — `trustProxies` en `bootstrap/app.php`; nginx reenvía `X-Forwarded-*` a PHP-FPM si hace falta; Horizon `production.maxProcesses` = 1. Tests de que las URLs generadas respetan HTTPS cuando el proxy lo indica. Sin mail ni Actions.

### Fase deploy 3 — Resend

- `chore/deploy-03-resend` — paquete `resend/resend-php` (Laravel ya declara el transport `resend` y lee `RESEND_KEY`). `.env.example`: `MAIL_MAILER=log` por defecto, `RESEND_KEY=` y comentario para activar Resend. README: cómo probar invitaciones/reset en local con Resend. Actualizar el anexo de correo de [`ROADMAP.md`](ROADMAP.md): proveedor elegido = Resend; local por defecto sigue en `log`. Tests siguen en `array`. Sin SMTP propio, sin UI nueva.

### Fase deploy 4 — Deploy desde GitHub

- `chore/deploy-04-github-deploy` — `scripts/deploy-droplet.sh` y `scripts/bootstrap-droplet-git.sh`; workflow en push a `main` + `workflow_dispatch`. En el servidor: fetch de `main`, `composer install --no-dev`, `npm ci && npm run build`, compose prod, `migrate --force`, caches de config/rutas/vistas, reinicio de Horizon, health `GET /up`. Sin `db:seed`. Sin secretos de aplicación en GitHub.

### Fase ops — Droplet, Tunnel y guía (manual)

No es una rama de código. Checklist (detalle y valores reales en la guía gitignored):

1. Crear Droplet 2 GB, AMS3, VPC `default-ams3`, SSH key.
2. Swap, Docker, UFW solo 22.
3. Código en `/opt/nutrisave`, `.env` de producción (misma `GEMINI_KEY` que en local; `RESEND_KEY` cuando el dominio esté verificado).
4. `key:generate` una sola vez, `migrate --force`, **sin seed**.
5. Tunnel Cloudflare → `http://127.0.0.1:8080`, hostname `nutrisave.danidm2.dev`.
6. Deploy key de GitHub (solo lectura) + secrets de Actions.
7. Verificar login, una dieta (Horizon + Gemini) y, si Resend está activo, un mail de invitación o reset.
8. Cron de `pg_dump` + snapshot del Droplet.
9. Escribir `docs/digitalocean-portfolio.md` y añadirla a `.gitignore`.

Hasta que existan `01` y `02` en el código publicado, no se da por cerrado el hosting. Access, cierre de registro y backups automáticos de DigitalOcean quedan para después.
