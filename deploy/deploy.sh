#!/usr/bin/env bash
set -euo pipefail

readonly STACK_DIR="$(cd "$(dirname "$(readlink -f "${BASH_SOURCE[0]}")")" && pwd)"
readonly STACK="$STACK_DIR/stack.sh"
readonly HEALTH_ATTEMPTS=15

usage() {
    echo "Usage: deploy.sh <version> [--reset]" >&2
    exit 1
}

environment_value() {
    grep -E "^$1=" "$STACK_DIR/environment.env" | tail -n1 | cut -d= -f2-
}

wait_for() {
    local domain="$1"
    local path="$2"

    for _ in $(seq "$HEALTH_ATTEMPTS"); do
        if curl -fsS -o /dev/null --max-time 10 --resolve "$domain:443:127.0.0.1" "https://$domain$path"; then
            return 0
        fi
        sleep 2
    done

    echo "Échec de la vérification : https://$domain$path" >&2
    return 1
}

api_is_running() {
    [[ -n "$("$STACK" ps --status running --quiet api 2> /dev/null)" ]]
}

enter_maintenance() {
    if api_is_running; then
        "$STACK" exec -T api php artisan down --retry=15 || true
    fi
}

update_database() {
    "$STACK" up --detach --wait mysql
    "$STACK" run --rm --no-deps api php artisan ghosty:update-database $RESET_OPTION
}

start_release() {
    "$STACK" up --detach --wait --remove-orphans
    "$STACK" exec -T api php artisan up
    printf '%s\n' "$GHOSTY_VERSION" > "$STACK_DIR/deployed-version"
}

check_health() {
    wait_for "$(environment_value API_DOMAIN)" /up
    wait_for "$(environment_value APP_DOMAIN)" /
}

[[ $# -eq 1 || ( $# -eq 2 && "$2" == --reset ) ]] || usage

export GHOSTY_VERSION="$1"
readonly RESET_OPTION="${2:-}"

"$STACK" pull --quiet api ssr
enter_maintenance
trap "echo \"Déploiement interrompu : l'API reste en maintenance ($STACK exec api php artisan up pour la rouvrir).\" >&2" ERR
update_database
start_release
trap - ERR
check_health
docker image prune --all --force --filter "until=168h" > /dev/null

echo "Déployé : $GHOSTY_VERSION sur $(basename "$STACK_DIR")"
