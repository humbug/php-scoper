#!/usr/bin/env bash
#
# Runs the Laravel application of a fixture set (e2e_027 and e2e_046) through
# the console, the queue worker and HTTP requests, with and without the caches
# of the framework, and prints each command with its output and exit status.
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
export APP_KEY=base64:2fl+Ktvkfl+Fuz4Qp/A75G2RTiWVA/ZoKZvp6fiiM10=
export CACHE_STORE=file
export DB_CONNECTION=sqlite
export LOG_CHANNEL=single
export MAIL_MAILER=array
export QUEUE_CONNECTION=sync
export SESSION_DRIVER=array
export COLUMNS=120
export NO_COLOR=1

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
                "/\.php:\d+/",
                "/© \d{4}/",
            ],
            [
                "<date>",
                "<duration> $2",
                "...",
                ".php:<line>",
                "© <year>",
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
    storage/framework/views \
    storage/logs
touch database/database.sqlite

echo '### Console'

run php artisan --version
run php artisan app:components World
run php artisan app:closure
run php artisan package:discover
run php probe.php packages
run php artisan hello:greet
run php probe.php aliases
run php probe.php realtime-facade
run php probe.php once

echo '### Database'

run php artisan migrate:fresh --seed
run php artisan db:seed
run php artisan db:seed --class=UserSeeder
run php probe.php factories

echo '### Queue'

run php probe.php sync-queue
run env QUEUE_CONNECTION=database php probe.php database-queue-push
run php artisan queue:work database --stop-when-empty --tries=1
run php probe.php database-queue-result

echo '### Mail'

run php probe.php mail
run php probe.php notification

for cache in none view route optimize; do
    echo "### HTTP, cache: ${cache}"

    case "$cache" in
        view) run php artisan view:cache ;;
        route) run php artisan route:cache ;;
        optimize) run php artisan optimize ;;
    esac

    run php request.php /
    run php request.php /posts/1
    run php request.php /alias

    for view in \
        layout \
        component-anonymous \
        component-class \
        component-dynamic \
        component-package \
        class \
        can \
        inject \
        use \
        fully-qualified \
        php \
        alias
    do
        run php request.php "/views/${view}"
    done

    run php request.php /error

    case "$cache" in
        view) run php artisan view:clear ;;
        route) run php artisan route:clear ;;
        optimize)
            run php probe.php sync-queue
            run php artisan optimize:clear
            ;;
    esac
done

echo '### HTTP, debug'

run env APP_DEBUG=true php request.php /error
