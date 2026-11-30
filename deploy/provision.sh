#!/usr/bin/env bash
set -euo pipefail

readonly APP_ROOT=/var/www/ghosty
readonly APP_USER=ghosty
readonly TEMPLATES="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/templates"

usage() {
    echo "Usage: sudo bash provision.sh <app-domain> <api-domain> <cookie-domain> <git-ssh-url> [staging|production]" >&2
    echo "Exemple: sudo bash provision.sh dev.ghosty.fr api.dev.ghosty.fr dev.ghosty.fr git@github.com:methos02/ghosty.git" >&2
    exit 1
}

render() {
    local template="$1"
    local destination="$2"
    local content
    content="$(<"$TEMPLATES/$template")"
    content="${content//__APP_DOMAIN__/$APP_DOMAIN}"
    content="${content//__API_DOMAIN__/$API_DOMAIN}"
    content="${content//__COOKIE_DOMAIN__/$COOKIE_DOMAIN}"
    content="${content//__APP_ENV__/$APP_ENV}"
    printf '%s\n' "$content" > "$destination"
}

as_app_user() {
    sudo -u "$APP_USER" -H "$@"
}

install_packages() {
    apt-get update
    apt-get -y upgrade
    apt-get -y install \
        nginx mysql-server git unzip curl ufw unattended-upgrades \
        certbot python3-certbot-nginx \
        php8.3-fpm php8.3-cli php8.3-mysql php8.3-sqlite3 php8.3-mbstring php8.3-xml \
        php8.3-curl php8.3-zip php8.3-intl php8.3-bcmath php8.3-gd composer

    if ! command -v node > /dev/null || [[ "$(node -v)" != v24.* ]]; then
        curl -fsSL https://deb.nodesource.com/setup_24.x | bash -
        apt-get -y install nodejs
    fi
}

configure_firewall() {
    ufw allow OpenSSH
    ufw allow 'Nginx Full'
    ufw --force enable
}

create_app_user() {
    if ! id "$APP_USER" > /dev/null 2>&1; then
        useradd --create-home --shell /bin/bash "$APP_USER"
    fi

    local key="/home/$APP_USER/.ssh/id_ed25519"

    if [[ ! -f "$key" ]]; then
        as_app_user mkdir -p "/home/$APP_USER/.ssh"
        as_app_user ssh-keygen -t ed25519 -N '' -C "ghosty-deploy@$(hostname)" -f "$key"
        as_app_user sh -c "ssh-keyscan github.com >> /home/$APP_USER/.ssh/known_hosts"
    fi

    visudo -cf "$TEMPLATES/sudoers-ghosty"
    install -m 0440 "$TEMPLATES/sudoers-ghosty" /etc/sudoers.d/ghosty
}

authorize_deployer() {
    local admin_keys="/home/${SUDO_USER:-ubuntu}/.ssh/authorized_keys"
    local deployer_keys="/home/$APP_USER/.ssh/authorized_keys"

    if [[ ! -f "$admin_keys" ]]; then
        echo "Aucune clé SSH trouvée dans $admin_keys : make deploy_dev ne pourra pas se connecter en ghosty." >&2
        return
    fi

    install -m 0600 -o "$APP_USER" -g "$APP_USER" "$admin_keys" "$deployer_keys"
}

clone_repository() {
    if [[ -d "$APP_ROOT/.git" ]]; then
        return
    fi

    echo
    echo "Ajoute cette clé en « Deploy key » (lecture seule) sur le dépôt GitHub :"
    echo
    cat "/home/$APP_USER/.ssh/id_ed25519.pub"
    echo
    read -rp "Appuie sur Entrée une fois la clé ajoutée… "

    install -d -o "$APP_USER" -g "$APP_USER" "$APP_ROOT"
    as_app_user git clone "$GIT_URL" "$APP_ROOT"
}

create_database() {
    local backend_env="$APP_ROOT/backend/.env"

    if [[ -f "$backend_env" ]]; then
        return
    fi

    local password
    password="$(openssl rand -hex 24)"

    mysql <<SQL
CREATE DATABASE IF NOT EXISTS ghosty CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'ghosty'@'localhost' IDENTIFIED BY '${password}';
ALTER USER 'ghosty'@'localhost' IDENTIFIED BY '${password}';
GRANT ALL PRIVILEGES ON ghosty.* TO 'ghosty'@'localhost';
FLUSH PRIVILEGES;
SQL

    render backend.env "$backend_env"
    local content
    content="$(<"$backend_env")"
    printf '%s\n' "${content/DB_PASSWORD=/DB_PASSWORD=$password}" > "$backend_env"
    chown "$APP_USER:$APP_USER" "$backend_env"
    chmod 0600 "$backend_env"
}

create_frontend_env() {
    local frontend_env="$APP_ROOT/frontend/.env"

    if [[ -f "$frontend_env" ]]; then
        return
    fi

    render frontend.env "$frontend_env"
    chown "$APP_USER:$APP_USER" "$frontend_env"
}

route_api_locally() {
    if ! grep -qE "^127\.0\.0\.1[[:space:]]+$API_DOMAIN\$" /etc/hosts; then
        printf '127.0.0.1 %s\n' "$API_DOMAIN" >> /etc/hosts
    fi
}

install_services() {
    install -m 0644 "$TEMPLATES/php-fpm-pool.conf" /etc/php/8.3/fpm/pool.d/ghosty.conf
    systemctl restart php8.3-fpm

    install -m 0644 "$TEMPLATES/ghosty-ssr.service" /etc/systemd/system/ghosty-ssr.service
    systemctl daemon-reload
    systemctl enable ghosty-ssr

    install -m 0644 "$TEMPLATES/ghosty-scheduler.cron" /etc/cron.d/ghosty
}

first_deploy() {
    if [[ -f "$APP_ROOT/.deployed-version" ]]; then
        return
    fi

    local base_version
    base_version="$(as_app_user node -p "require('$APP_ROOT/frontend/package.json').version")"
    local version="$base_version-main.$(as_app_user git -C "$APP_ROOT" rev-parse --short HEAD)"

    as_app_user env SKIP_HEALTH_CHECK=1 bash "$APP_ROOT/deploy/deploy.sh" main "$version"
}

configure_nginx() {
    render nginx-api.conf /etc/nginx/sites-available/ghosty-api
    render nginx-app.conf /etc/nginx/sites-available/ghosty-app
    ln -sf /etc/nginx/sites-available/ghosty-api /etc/nginx/sites-enabled/ghosty-api
    ln -sf /etc/nginx/sites-available/ghosty-app /etc/nginx/sites-enabled/ghosty-app
    rm -f /etc/nginx/sites-enabled/default
    nginx -t
    systemctl reload nginx
}

enable_https() {
    echo
    echo "Les enregistrements DNS de $APP_DOMAIN et $API_DOMAIN doivent pointer vers ce serveur."
    read -rp "Activer HTTPS maintenant ? [o/N] " answer

    if [[ "$answer" != [oO] ]]; then
        echo "HTTPS plus tard : sudo certbot --nginx -d $APP_DOMAIN -d $API_DOMAIN --redirect"
        return
    fi

    certbot --nginx -d "$APP_DOMAIN" -d "$API_DOMAIN" --redirect
}

[[ $# -eq 4 || $# -eq 5 ]] || usage
[[ $EUID -eq 0 ]] || usage

readonly APP_DOMAIN="$1"
readonly API_DOMAIN="$2"
readonly COOKIE_DOMAIN="$3"
readonly GIT_URL="$4"
readonly APP_ENV="${5:-staging}"

install_packages
configure_firewall
create_app_user
authorize_deployer
clone_repository
create_database
create_frontend_env
route_api_locally
install_services
first_deploy
configure_nginx
enable_https

echo
echo "Installation terminée : https://$APP_DOMAIN"
