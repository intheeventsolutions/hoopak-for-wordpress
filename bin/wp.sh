#!/bin/sh
# Runs WP-CLI in the local test WordPress (npm run wp start), by its container,
# because "wp-env run" asks the internet for the latest version every time.
set -e
web=$(docker ps -q --filter publish=8899 | head -1)
[ -n "$web" ] || { echo "Start the test WordPress first: npm run wp start" >&2; exit 1; }
project=$(docker inspect -f '{{index .Config.Labels "com.docker.compose.project"}}' "$web")
cli=$(docker ps -q --filter "label=com.docker.compose.project=$project" --filter label=com.docker.compose.service=cli)
exec docker exec -u "$(id -u)" "$cli" wp "$@"
