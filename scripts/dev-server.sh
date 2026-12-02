#!/usr/bin/env sh
set -eu

project_root=$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)
export PHP_INI_SCAN_DIR="${PHP_INI_SCAN_DIR:-}:$project_root/docs/php-cli"

exec php artisan serve --host="${APP_HOST:-127.0.0.1}" --port="${APP_PORT:-8000}" "$@"
