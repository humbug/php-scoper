#!/usr/bin/env bash
#
# Runs the Symfony application of a fixture set (e2e_041 to e2e_043) through
# the console and an HTTP request, in the dev and prod environments, and prints
# each command with its output and exit status.
#
# Usage: symfony-app-e2e.sh <application-directory>

set -Euo pipefail

run() {
    echo "> $*"
    "$@" 2>&1 | grep -v '^\s*$'
    echo "[exit ${PIPESTATUS[0]}]"
}

run_app() {
    export APP_ENV=$1

    echo "### APP_ENV=$1, $2 cache"

    run php bin/console app:greet
    run php bin/console lint:container
    run env REQUEST_METHOD=GET REQUEST_URI=/hello/World php public/index.php
}

cd "$1"
rm -rf var

run_app dev cold
run_app prod cold
run_app prod warm
