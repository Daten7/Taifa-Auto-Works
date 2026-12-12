#!/usr/bin/env bash
# One command to set up and run Taifa Auto Works locally (macOS / Linux).
#   ./start.sh          → http://127.0.0.1:8000
#   ./start.sh --lan    → also reachable from phones on your Wi-Fi (http://<your-ip>:8000)
set -euo pipefail
cd "$(dirname "$0")"

command -v php >/dev/null || { echo "PHP 8.4+ is required. macOS: brew install php · Ubuntu: see README"; exit 1; }
command -v composer >/dev/null || { echo "Composer is required. macOS: brew install composer · others: https://getcomposer.org"; exit 1; }
php -r 'exit(version_compare(PHP_VERSION, "8.4.0", ">=") ? 0 : 1);' || { echo "PHP 8.4+ required, found $(php -r 'echo PHP_VERSION;')"; exit 1; }

[ -f .env ] || { cp .env.example .env; echo "Created .env from .env.example"; }
[ -d vendor ] || composer install --no-interaction
php bin/migrate.php
php bin/seed.php

HOST=127.0.0.1
if [ "${1:-}" = "--lan" ]; then
    HOST=0.0.0.0
    IP=$( (ipconfig getifaddr en0 || hostname -I | awk '{print $1}') 2>/dev/null || true)
    echo "On your phone (same Wi-Fi): http://${IP:-<this-computer-ip>}:8000"
fi
echo "Taifa Auto Works running at http://127.0.0.1:8000  (Ctrl+C to stop)"
exec php -S "$HOST:8000" -t public public/index.php
