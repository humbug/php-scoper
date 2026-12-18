#!/usr/bin/env bash
#
# Runs the Symfony application of a fixture set (e2e_041 to e2e_043) through
# the console, the runtimes and HTTP requests, in the dev and prod environments,
# with a cold then a warm cache, and prints each command with its output and
# exit status.
#
# The output of the debug commands lists the class names of the application.
# When the prefix is given, it is removed from those outputs only, so that the
# output of the scoped application can be compared with the one of the
# original application.
#
# Usage: symfony-app-e2e.sh <application-directory> [<prefix>]

set -Euo pipefail

APP_DIR=$1
PREFIX=${2:-}

remove_prefix() {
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

        echo $output;
    ' "$PREFIX"
}

run() {
    echo "> $*"
    "$@" 2>&1 | grep -v '^\s*$'
    echo "[exit ${PIPESTATUS[0]}]"
}

run_without_prefix() {
    echo "> $*"
    "$@" 2>&1 | grep -v '^\s*$' | remove_prefix
    echo "[exit ${PIPESTATUS[0]}]"
}

cd "$APP_DIR"
rm -rf var

for env in dev prod; do
    for cache in cold warm; do
        echo "### APP_ENV=${env}, ${cache} cache"

        export APP_ENV=$env

        if [ "$cache" = cold ]; then
            rm -rf "var/cache/${env}"
        fi

        run php bin/console app:greet
        run php bin/console app:integrations
        run php bin/console lint:container
        run_without_prefix php bin/console debug:container --tag=app.greeter --format=json
        run_without_prefix php bin/console debug:config security firewalls.main.required_badges
        run_without_prefix php bin/console debug:router hello --format=json
        run_without_prefix php bin/console debug:router bye --format=json
        run php bin/console-runtime app:greet
        run php bin/generic-runtime World
        run env REQUEST_METHOD=GET REQUEST_URI=/hello/World php public/index.php
        run env REQUEST_METHOD=GET REQUEST_URI=/bye/World SCRIPT_FILENAME=public/index-runtime.php php public/index-runtime.php
    done
done

if compgen -G "var/cache/prod/*KernelProdContainer.preload.php" > /dev/null; then
    echo "Preload file of the prod container: yes"
else
    echo "Preload file of the prod container: no"
fi
