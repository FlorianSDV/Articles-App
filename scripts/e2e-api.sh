#!/usr/bin/env bash
set -euo pipefail

root="$(cd "$(dirname "$0")/.." && pwd)"
api="$root/api"
api_port="${API_PORT:-8000}"
web_port="${WEB_PORT:-5173}"
database="$api/database/e2e.sqlite"

export DB_CONNECTION=sqlite
export DB_DATABASE="$database"
# Laravel treats the string "null" as an empty value, so a DB_URL in .env cannot point this process at another database.
export DB_URL=null
export APP_URL="http://127.0.0.1:${api_port}"
export SANCTUM_STATEFUL_DOMAINS="127.0.0.1:${web_port},127.0.0.1,127.0.0.1:${api_port},localhost:${web_port}"

cd "$api"
php artisan config:clear --ansi >/dev/null

php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$database = (string) config("database.connections.sqlite.database");
if (!str_ends_with($database, DIRECTORY_SEPARATOR."e2e.sqlite")) {
    fwrite(STDERR, "Refusing to refresh {$database}".PHP_EOL);
    exit(1);
}
'

touch "$database"
php artisan migrate:fresh --seed --force --no-interaction --ansi

# artisan serve drops environment variables when .env exists, unless --no-reload is set.
# The server has to keep DB_DATABASE, or it writes to the dev database.
exec php artisan serve --host=127.0.0.1 --port="$api_port" --no-reload
