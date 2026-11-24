#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
if [ -n "${PHP_BIN:-}" ]; then php_runtime="$PHP_BIN"; elif command -v php >/dev/null 2>&1; then php_runtime="$(command -v php)"; elif [ -x /Applications/XAMPP/xamppfiles/bin/php ]; then php_runtime=/Applications/XAMPP/xamppfiles/bin/php; else echo 'Install PHP 8.2+ with pdo_mysql, mbstring and sessions, or set PHP_BIN.'; exit 1; fi
mkdir -p app/storage/logs app/storage/sessions
exec "$php_runtime" -S "127.0.0.1:${PORT:-8000}" -t app/public
