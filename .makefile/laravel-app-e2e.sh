#!/usr/bin/env bash
#
# Runs the Laravel application of a fixture set (e2e_027 and e2e_046) through
# the console and the queue worker, and prints each command with its output and
# exit status.
#
# When the prefix is given, it is removed from the output, so that the output
# of the scoped application can be compared with the one of the original
# application.
#
# Usage: laravel-app-e2e.sh <application-directory> [<prefix>]

set -Euo pipefail

APP_DIR=$1
PREFIX=${2:-}

export APP_ENV=local
export APP_DEBUG=false
export CACHE_STORE=file
export DB_CONNECTION=sqlite
export LOG_CHANNEL=single
export QUEUE_CONNECTION=sync
export COLUMNS=120
export NO_COLOR=1

php() {
    command php -d disable_functions= "$@"
}

normalise() {
    php -r '
        $prefix = $argv[1];
        $output = stream_get_contents(STDIN);

        if ("" !== $prefix) {
            $output = str_replace(
                [
                    str_replace("\\", "\\\\", $prefix)."\\\\",
                    $prefix."\\",
                ],
                "",
                $output,
            );
        }

        echo preg_replace(
            [
                "/\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}/",
                "/\d[\d.,]* ?(ms|s) (DONE|FAIL)/",
                "/\.{3,}/",
            ],
            [
                "<date>",
                "<duration> $2",
                "...",
            ],
            $output,
        );
    ' "$PREFIX"
}

run() {
    echo "> $*"
    "$@" 2>&1 | grep -v '^\s*$' | normalise
    echo "[exit ${PIPESTATUS[0]}]"
}

cd "$APP_DIR"

rm -rf bootstrap/cache storage database/database.sqlite
mkdir -p \
    bootstrap/cache \
    storage/app \
    storage/framework/cache/data \
    storage/logs
touch database/database.sqlite

echo '### Console components'

run php artisan app:components World

echo '### Package discovery'

run php artisan package:discover
run php probe.php packages

echo '### Database'

run php artisan migrate:fresh
run php artisan db:seed
run php artisan db:seed --class=PostSeeder
run php probe.php factories

echo '### Queue'

run php probe.php sync-queue
run env QUEUE_CONNECTION=database php probe.php database-queue-push
run php artisan queue:work database --stop-when-empty --tries=1
run php probe.php database-queue-result

echo '### once()'

run php probe.php once
