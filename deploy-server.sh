#!/usr/bin/env bash
set -Eeuo pipefail
cd "$(dirname "$0")"
if [[ ! -f .env ]]; then echo "Fehlt: .env aus .env.server.example" >&2; exit 1; fi
docker compose --env-file .env -f docker-compose.server.yml config >/dev/null
docker compose --env-file .env -f docker-compose.server.yml build --pull
docker compose --env-file .env -f docker-compose.server.yml up -d --remove-orphans
docker compose --env-file .env -f docker-compose.server.yml exec -T api php bin/console doctrine:migrations:migrate --no-interaction
docker compose --env-file .env -f docker-compose.server.yml ps
