# Pruebas de carga k6

Scripts para medir **sesiones concurrentes** (VUs) contra NutriSave. No miden cuántas filas caben en `users`. No entran en CI.

Destino por defecto: `https://nutrisave.danidm2.dev`. En producción hay datos de casa: la prueba tiene que ser reversible y abortable.

## Qué hacen

| Script | Tráfico |
| --- | --- |
| [`guest.js`](guest.js) | `GET /up`, `GET /login`, `GET /register` |
| [`session.js`](session.js) | Cada VU usa `k6-loadtest-<n>@example.invalid`. Login Fortify (`POST /login` con CSRF de `GET /login`). Si el usuario no existe, `POST /register`. Luego `GET /`, `/profile`, `/household`. Pausas de 1–3 s. La sesión se mantiene entre iteraciones. |

La UI de login/registro es Livewire. El backend Fortify (`POST /login`, `POST /register`) sigue activo; k6 lo usa porque no ejecuta JavaScript.

Estos scripts **no** generan dietas, **no** suben fotos de báscula y **no** lanzan análisis de progreso. No llames a Gemini durante la prueba.

Cada VU usa un email distinto para no chocar con el límite de login (5/min por email+IP).

## Salvaguardas (producción)

1. Dump manual de Postgres **antes** de empezar. El cron de las 03:00 UTC no basta.
2. Solo correos `k6-loadtest-*@example.invalid`. No uses cuentas reales.
3. No `db:seed`. No `docker compose down -v`.
4. Aborta si `GET /up` deja de devolver 200, si el error rate supera ~1 %, o si el Droplet entra en swap sostenido / OOM.
5. Tras la prueba, borra solo las filas `k6-loadtest-*`.

Dump en el VPS:

```bash
/usr/local/sbin/nutrisave-pg-dump.sh
ls -l /var/backups/nutrisave
```

Mientras corre k6, por SSH:

```bash
cd /opt/nutrisave
COMPOSE="docker compose -f docker-compose.yml -f docker-compose.prod.yml"
watch -n 2 "$COMPOSE stats --no-stream; echo; free -h; curl -sS -o /dev/null -w '%{http_code}\n' http://127.0.0.1:8080/up"
```

## Instalar k6

k6 no forma parte de Composer ni de npm del proyecto. Instálalo en la máquina desde la que lances la prueba.

Linux / WSL (binario oficial):

```bash
K6_VERSION=v2.4.0
curl -sL "https://github.com/grafana/k6/releases/download/${K6_VERSION}/k6-${K6_VERSION}-linux-amd64.tar.gz" \
  | tar -xz -C /tmp
sudo mv "/tmp/k6-${K6_VERSION}-linux-amd64/k6" /usr/local/bin/k6
k6 version
```

macOS: `brew install k6`. Windows: `winget install k6 --source winget` o el instalador de Grafana.

## Lanzar

Desde la raíz del repo. Una etapa = un número fijo de VUs (`LOAD_VUS`). Así, si una etapa rompe el umbral, esa etapa es el techo. `session.js` conserva la cookie entre iteraciones: el login ocurre una vez por VU.

```bash
# Humo local (Docker Compose en :8080)
BASE_URL=http://127.0.0.1:8080 LOAD_VUS=1 LOAD_DURATION=20s k6 run scripts/k6/guest.js
BASE_URL=http://127.0.0.1:8080 LOAD_VUS=1 LOAD_DURATION=20s k6 run scripts/k6/session.js

# Producción: primero invitados, luego sesión. Etapas 1 → 2 → 5 → 8 → 10 → 15 → 20.
for vus in 1 2 5 8 10 15 20; do
  echo "=== guest ${vus} VUs ==="
  LOAD_VUS=$vus LOAD_DURATION=2m k6 run scripts/k6/guest.js || break
done

for vus in 1 2 5 8 10 15 20; do
  echo "=== session ${vus} VUs ==="
  LOAD_VUS=$vus LOAD_DURATION=2m k6 run scripts/k6/session.js || break
done
```

No uses `K6_VUS` ni `K6_DURATION`: k6 las interpreta como `--vus` / `--duration` y pisa el escenario del script.

Variables:

| Variable | Default | Uso |
| --- | --- | --- |
| `BASE_URL` | `https://nutrisave.danidm2.dev` | Origen de la app |
| `LOAD_VUS` | `1` | Usuarios virtuales de esa etapa |
| `LOAD_DURATION` | `2m` | Duración de la etapa |
| `LOAD_PASSWORD` | `k6-loadtest-password` | Contraseña de las cuentas de prueba |

Umbrales: `http_req_failed < 1%` (aborta) y p95 &lt; 2 s en las páginas de cada script.

`C` es el máximo de VUs que pasa umbrales **y** deja margen de RAM (sin swap agresivo). El tope de altas se decide después, con ese número.

## Limpieza

Los scripts solo crean usuarios. No crean hogares. Borra únicamente el prefijo de prueba:

```sql
DELETE FROM users WHERE email LIKE 'k6-loadtest-%@example.invalid';
```

En el VPS:

```bash
cd /opt/nutrisave
docker compose -f docker-compose.yml -f docker-compose.prod.yml exec -T pgsql \
  psql -U nutrisave -d nutrisave \
  -c "DELETE FROM users WHERE email LIKE 'k6-loadtest-%@example.invalid';"
```

`household_members.user_id` no hace cascade. Si alguna cuenta de prueba llegó a un hogar, sácala antes de borrar el usuario.

En local (Compose de desarrollo, Postgres publicado en 5432):

```bash
docker compose exec -T pgsql \
  psql -U nutrisave -d nutrisave \
  -c "DELETE FROM users WHERE email LIKE 'k6-loadtest-%@example.invalid';"
```
