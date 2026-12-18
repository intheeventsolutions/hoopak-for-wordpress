#!/bin/sh
# Runs a PHP file with the local PHP, or in Docker when there is none.
if command -v php >/dev/null; then exec php "$@"; fi
exec docker run --rm -v "$PWD":/p:ro -w /p "php:${PHP_VERSION:-8.3}-cli" php "$@"
