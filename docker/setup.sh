#!/bin/sh
set -eu

cd "$(dirname "$0")/.."

QUESTIONS_UID="${QUESTIONS_UID:-$(id -u)}"
QUESTIONS_GID="${QUESTIONS_GID:-$(id -g)}"
export QUESTIONS_UID QUESTIONS_GID

(
    umask 077
    [ -e .env ] || cp .env.example .env
    [ -e .env.testing ] || cp .env.testing.example .env.testing
)

docker compose build php
docker compose up -d --wait db
docker compose run --rm --no-deps php composer install --no-interaction --prefer-dist --no-progress

if grep -Eq "^APP_KEY=([[:space:]]*|\"\"|'')[[:space:]]*$" .env; then
    docker compose run --rm --no-deps php php artisan key:generate
fi
if grep -Eq "^APP_KEY=([[:space:]]*|\"\"|'')[[:space:]]*$" .env.testing; then
    docker compose run --rm --no-deps php-test php artisan key:generate --env=testing
fi

docker compose run --rm --no-deps php php artisan migrate
docker compose run --rm --no-deps node npm ci
docker compose run --rm --no-deps node npm run build
docker compose up -d --wait php
