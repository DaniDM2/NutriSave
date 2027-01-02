#!/usr/bin/env bash
set -euo pipefail

APP_DIR="${APP_DIR:-/opt/nutrisave}"
COMPOSE=(docker compose -f docker-compose.yml -f docker-compose.prod.yml)

cd "$APP_DIR"

if [ ! -d .git ]; then
  echo "ERROR: $APP_DIR is not a git checkout. Finish deploy-key setup first."
  exit 1
fi

if [ ! -f .env ]; then
  echo "ERROR: missing $APP_DIR/.env"
  exit 1
fi

if [ "${DEPLOY_SKIP_GIT:-}" != "1" ]; then
  echo "Fetching main..."
  git fetch origin main
  git checkout main
  git reset --hard origin/main
else
  echo "Skipping git fetch (already updated by caller)"
fi

echo "Rebuilding production stack..."
"${COMPOSE[@]}" up -d --build

echo "Installing PHP dependencies..."
"${COMPOSE[@]}" exec -T app composer install --no-dev --optimize-autoloader --no-interaction

echo "Building frontend assets..."
docker run --rm -v "$PWD":/app -w /app node:22-alpine sh -c "npm ci && npm run build"

echo "Migrating and caching..."
"${COMPOSE[@]}" exec -T app php artisan migrate --force
"${COMPOSE[@]}" exec -T app php artisan config:cache
"${COMPOSE[@]}" exec -T app php artisan route:cache
"${COMPOSE[@]}" exec -T app php artisan view:cache

echo "Restarting Horizon..."
"${COMPOSE[@]}" exec -T app php artisan horizon:terminate
"${COMPOSE[@]}" restart horizon

echo "Reloading nginx..."
"${COMPOSE[@]}" exec -T web nginx -s reload

echo "Health check..."
ok=0
for i in $(seq 1 45); do
  if curl -fsS http://127.0.0.1:8080/up; then
    echo
    ok=1
    break
  fi
  echo "  attempt $i/45 — app not ready yet"
  sleep 2
done

if [ "$ok" -ne 1 ]; then
  echo "Health check timed out after ~90s"
  "${COMPOSE[@]}" ps
  "${COMPOSE[@]}" logs app --tail 40 || true
  "${COMPOSE[@]}" logs web --tail 40 || true
  exit 1
fi

echo "Deploy OK."
