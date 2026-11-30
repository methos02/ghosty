#!/usr/bin/env bash
set -euo pipefail

readonly APP_ROOT=/var/www/ghosty
readonly STATE_DIR="$APP_ROOT/.deploy-state"
readonly VERSION_FILE="$APP_ROOT/.deployed-version"
readonly HEALTH_ATTEMPTS=10

usage() {
    echo "Usage: deploy.sh <branche> <version> [--reset]" >&2
    exit 1
}

lock_changed() {
    local lock_file="$1"
    local installed_dir="$2"
    local stamp="$STATE_DIR/$(basename "$(dirname "$lock_file")")-$(basename "$lock_file").sha"

    [[ ! -d "$installed_dir" ]] && return 0
    [[ ! -f "$stamp" ]] && return 0
    [[ "$(sha1sum "$lock_file" | cut -d' ' -f1)" != "$(<"$stamp")" ]]
}

remember_lock() {
    local lock_file="$1"
    local stamp="$STATE_DIR/$(basename "$(dirname "$lock_file")")-$(basename "$lock_file").sha"

    sha1sum "$lock_file" | cut -d' ' -f1 > "$stamp"
}

env_value() {
    grep -E "^$2=" "$1" | tail -n1 | cut -d= -f2- | tr -d '"'
}

wait_for() {
    local url="$1"

    for _ in $(seq "$HEALTH_ATTEMPTS"); do
        if curl -fsS -o /dev/null --max-time 10 "$url"; then
            return 0
        fi
        sleep 2
    done

    echo "Échec de la vérification : $url" >&2
    return 1
}

fetch_code() {
    git -C "$APP_ROOT" fetch --prune origin
    git -C "$APP_ROOT" rev-parse --verify --quiet "origin/$BRANCH" > /dev/null
}

checkout_code() {
    git -C "$APP_ROOT" checkout --force -B "$BRANCH" "origin/$BRANCH"
}

install_backend() {
    cd "$APP_ROOT/backend"

    if lock_changed "$APP_ROOT/backend/composer.lock" "$APP_ROOT/backend/vendor"; then
        composer install --no-dev --optimize-autoloader --no-interaction --no-progress
        remember_lock "$APP_ROOT/backend/composer.lock"
    fi

    if grep -qE '^APP_KEY=$' .env; then
        php artisan key:generate --force
    fi
}

update_database() {
    cd "$APP_ROOT/backend"
    php artisan optimize:clear
    php artisan ghosty:update-database $RESET_OPTION

    if [[ ! -L public/storage ]]; then
        php artisan storage:link
    fi

    php artisan optimize
}

build_frontend() {
    cd "$APP_ROOT/frontend"

    if lock_changed "$APP_ROOT/frontend/package-lock.json" "$APP_ROOT/frontend/node_modules"; then
        npm ci --no-audit --no-fund
        remember_lock "$APP_ROOT/frontend/package-lock.json"
    fi

    GHOSTY_APP_VERSION="$VERSION" npm run build
}

publish_release() {
    printf '%s\n' "$VERSION" > "$VERSION_FILE"
    sudo /usr/bin/systemctl reload php8.3-fpm
    sudo /usr/bin/systemctl restart ghosty-ssr
    php "$APP_ROOT/backend/artisan" up
}

check_health() {
    if [[ "${SKIP_HEALTH_CHECK:-0}" == 1 ]]; then
        return
    fi

    wait_for "$(env_value "$APP_ROOT/backend/.env" APP_URL)/up"
    wait_for "$(env_value "$APP_ROOT/frontend/.env" VITE_GHOSTY_APP_URL)/"
}

[[ $# -ge 2 && $# -le 3 ]] || usage
[[ $# -eq 2 || "$3" == --reset ]] || usage

if [[ "$(id -un)" != ghosty ]]; then
    echo "À lancer en tant que ghosty." >&2
    exit 1
fi

readonly BRANCH="$1"
readonly VERSION="$2"
readonly RESET_OPTION="${3:-}"

mkdir -p "$STATE_DIR"

fetch_code
php "$APP_ROOT/backend/artisan" down --retry=15 || true
trap 'echo "Déploiement interrompu : le site reste en maintenance (php artisan up pour le rouvrir)." >&2' ERR
checkout_code
install_backend
update_database
build_frontend
publish_release
trap - ERR
check_health

echo "Déployé : $VERSION ($(git -C "$APP_ROOT" log -1 --format='%h %s'))"
