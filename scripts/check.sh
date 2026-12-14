#!/usr/bin/env bash
# Managed by Foundation (kit/checked) — do not edit in the project.
# Every check, in one place. Runs inside docker/check.yml, locally and on GitHub.
# A failed ✋ step stops the push / deploy. A ⚠ step only warns.
set -euo pipefail
export COMPOSER_ALLOW_SUPERUSER=1
step() { printf '\n=== %s ===\n' "$*"; }
warn() { local name="$1"; shift; "$@" || echo "::warning::$name: see the log above"; }

step "✋ lock files and dependencies"
composer validate --no-check-publish
composer install --no-interaction --prefer-dist --no-progress
npm ci --no-audit --no-fund

step "✋ high and critical vulnerabilities"
composer audit --locked --abandoned=report --ignore-severity=low --ignore-severity=medium
npm audit --audit-level=high

step "✋ PHP syntax"
find app public database tests bin -type f \( -name '*.php' -o -name console \) -print0 | xargs -0 -n1 php -l > /dev/null

step "✋ standard, lint and tests"
npm run check
npm test
composer test

step "✋ front-end build and release package"
npm run package

# The whole site on an empty, throwaway MySQL. Only inside docker/check.yml: it drops every table.
if [ -f tests/e2e.sh ]; then
    step "✋ end-to-end (throwaway database)"
    [ -n "${CHECK_DB_HOST:-}" ] || { echo "::error::run this through docker/check.yml"; exit 1; }
    [ ! -e .env ] || { echo "::error::.env found: the end-to-end test only runs on a clean copy"; exit 1; }
    export APP_ENV=testing APP_DEBUG=false APP_KEY=check-only-not-a-secret-0123456789abcdef APP_URL=http://127.0.0.1:8099 \
        DB_DRIVER=mysql DB_HOST="$CHECK_DB_HOST" DB_PORT=3306 DB_NAME=app DB_USER=app DB_PASSWORD=app REDIS_HOST=
    php bin/console db:install --fresh
    php -S 127.0.0.1:8099 -t public public/index.php > /tmp/php-server.log 2>&1 &
    server=$!
    trap 'kill "$server" 2>/dev/null || true' EXIT
    curl -fsS --retry 10 --retry-connrefused --retry-delay 1 http://127.0.0.1:8099/api/health > /dev/null
    bash tests/e2e.sh http://127.0.0.1:8099 || { tail -40 /tmp/php-server.log; exit 1; }
fi

step "⚠ warnings only"
warn "composer audit" composer audit --locked --abandoned=report
warn "npm audit" npm audit

printf '\n✓ all checks passed\n'
