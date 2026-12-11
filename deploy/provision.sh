#!/usr/bin/env bash
set -euo pipefail

readonly SOURCE_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
readonly ROOT_DIR=/opt/ghosty
readonly APP_USER=ghosty
readonly EDGE_DIR="$ROOT_DIR/edge"

usage() {
    echo "Usage: sudo bash provision.sh <dev|prod> <email-letsencrypt>" >&2
    echo "Exemple: sudo bash provision.sh dev moi@exemple.fr" >&2
    exit 1
}

as_app_user() {
    sudo -u "$APP_USER" -H "$@"
}

install_owned() {
    local mode="$1"
    local source="$2"
    local destination="$3"

    install -m "$mode" -o "$APP_USER" -g "$APP_USER" "$source" "$destination"
}

install_packages() {
    apt-get update
    apt-get -y upgrade
    apt-get -y install ca-certificates curl openssl ufw unattended-upgrades

    if command -v docker > /dev/null; then
        return
    fi

    install -m 0755 -d /etc/apt/keyrings
    curl -fsSL https://download.docker.com/linux/ubuntu/gpg -o /etc/apt/keyrings/docker.asc
    chmod a+r /etc/apt/keyrings/docker.asc
    printf 'deb [arch=%s signed-by=/etc/apt/keyrings/docker.asc] https://download.docker.com/linux/ubuntu %s stable\n' \
        "$(dpkg --print-architecture)" "$(. /etc/os-release && echo "$VERSION_CODENAME")" \
        > /etc/apt/sources.list.d/docker.list
    apt-get update
    apt-get -y install docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
}

configure_docker() {
    local daemon_config=/etc/docker/daemon.json

    if [[ ! -f "$daemon_config" ]]; then
        printf '%s\n' '{"log-driver": "json-file", "log-opts": {"max-size": "10m", "max-file": "3"}}' > "$daemon_config"
        systemctl restart docker
    fi

    systemctl enable --now docker
}

configure_swap() {
    if [[ -n "$(swapon --show=NAME --noheadings)" ]]; then
        return
    fi

    fallocate -l 2G /swapfile
    chmod 0600 /swapfile
    mkswap /swapfile
    swapon /swapfile
    printf '/swapfile none swap sw 0 0\n' >> /etc/fstab
}

configure_firewall() {
    ufw allow OpenSSH
    ufw allow 80/tcp
    ufw allow 443/tcp
    ufw allow 443/udp
    ufw --force enable
}

create_app_user() {
    if ! id "$APP_USER" > /dev/null 2>&1; then
        useradd --create-home --shell /bin/bash "$APP_USER"
    fi

    usermod -aG docker "$APP_USER"
    install -d -o "$APP_USER" -g "$APP_USER" "$ROOT_DIR"
}

authorize_deployer() {
    local admin_home
    admin_home="$(getent passwd "${SUDO_USER:-root}" | cut -d: -f6)"
    local admin_keys="$admin_home/.ssh/authorized_keys"

    if [[ ! -f "$admin_keys" ]]; then
        echo "Aucune clé SSH trouvée dans $admin_keys : make deploy_dev ne pourra pas se connecter en $APP_USER." >&2
        return
    fi

    install -d -m 0700 -o "$APP_USER" -g "$APP_USER" "/home/$APP_USER/.ssh"
    install_owned 0600 "$admin_keys" "/home/$APP_USER/.ssh/authorized_keys"
}

login_registry() {
    local docker_config="/home/$APP_USER/.docker/config.json"

    if [[ -f "$docker_config" ]] && grep -q '"ghcr.io"' "$docker_config"; then
        return
    fi

    local registry_owner
    registry_owner="$(cut -d/ -f2 <<< "$IMAGE_REPOSITORY")"

    echo
    echo "Jeton GitHub « classic » avec le seul droit read:packages, pour télécharger les images :"
    local token
    read -rsp "Jeton : " token
    echo
    printf '%s' "$token" | as_app_user docker login ghcr.io --username "$registry_owner" --password-stdin
}

render_site() {
    local content
    content="$(<"$SOURCE_DIR/edge/site.caddy")"
    content="${content//__ENVIRONMENT__/$ENVIRONMENT}"
    content="${content//__APP_DOMAIN__/$APP_DOMAIN}"
    content="${content//__API_DOMAIN__/$API_DOMAIN}"
    printf '%s\n' "$content" > "$EDGE_DIR/config/sites/$ENVIRONMENT.caddy"
    chown "$APP_USER:$APP_USER" "$EDGE_DIR/config/sites/$ENVIRONMENT.caddy"
}

render_redirects() {
    local target="$EDGE_DIR/config/sites/$ENVIRONMENT-redirects.caddy"

    if [[ -z "${REDIRECT_DOMAINS:-}" ]]; then
        rm -f "$target"
        return
    fi

    local content
    content="$(<"$SOURCE_DIR/edge/redirect.caddy")"
    content="${content//__REDIRECT_DOMAINS__/$REDIRECT_DOMAINS}"
    content="${content//__APP_DOMAIN__/$APP_DOMAIN}"
    printf '%s\n' "$content" > "$target"
    chown "$APP_USER:$APP_USER" "$target"
}

install_edge() {
    install -d -o "$APP_USER" -g "$APP_USER" "$EDGE_DIR" "$EDGE_DIR/config" "$EDGE_DIR/config/sites"
    install_owned 0644 "$SOURCE_DIR/edge/compose.yml" "$EDGE_DIR/compose.yml"
    install_owned 0644 "$SOURCE_DIR/edge/Caddyfile" "$EDGE_DIR/config/Caddyfile"
    printf 'ACME_EMAIL=%s\n' "$ACME_EMAIL" > "$EDGE_DIR/.env"
    chown "$APP_USER:$APP_USER" "$EDGE_DIR/.env"
    render_site
    render_redirects

    as_app_user docker compose --project-directory "$EDGE_DIR" up --detach
    as_app_user docker compose --project-directory "$EDGE_DIR" exec -T caddy \
        caddy reload --config /etc/caddy/Caddyfile --adapter caddyfile
}

write_secrets() {
    local secrets="$STACK_DIR/stack.env"

    if [[ -f "$secrets" ]]; then
        return
    fi

    local app_key database_password root_password
    app_key="$(openssl rand -base64 32)"
    database_password="$(openssl rand -hex 24)"
    root_password="$(openssl rand -hex 24)"

    (
        umask 077
        printf 'APP_KEY=base64:%s\nDB_PASSWORD=%s\nMYSQL_ROOT_PASSWORD=%s\n' \
            "$app_key" "$database_password" "$root_password" > "$secrets"
    )
    chown "$APP_USER:$APP_USER" "$secrets"
}

write_seed_password() {
    local secrets="$STACK_DIR/stack.env"

    if [[ "$ENVIRONMENT" == prod ]] || grep -q '^SEED_PASSWORD=' "$secrets"; then
        return
    fi

    printf 'SEED_PASSWORD=%s\n' "$(openssl rand -hex 12)" >> "$secrets"
}

write_backend_settings() {
    local settings="$STACK_DIR/backend.env"

    if [[ -f "$settings" ]]; then
        return
    fi

    (
        umask 077
        printf 'MAIL_MAILER=log\nMAIL_FROM_ADDRESS=no-reply@%s\nMAIL_FROM_NAME=Ghosty\n' "$COOKIE_DOMAIN" > "$settings"
    )
    chown "$APP_USER:$APP_USER" "$settings"
}

install_stack() {
    install -d -o "$APP_USER" -g "$APP_USER" "$STACK_DIR"
    install_owned 0644 "$SOURCE_DIR/compose.yml" "$STACK_DIR/compose.yml"
    install_owned 0644 "$ENVIRONMENT_FILE" "$STACK_DIR/environment.env"
    install_owned 0755 "$SOURCE_DIR/deploy.sh" "$STACK_DIR/deploy.sh"
    install_owned 0755 "$SOURCE_DIR/stack.sh" "$STACK_DIR/stack.sh"
    write_secrets
    write_seed_password
    write_backend_settings
}

[[ $# -eq 2 ]] || usage
[[ $EUID -eq 0 ]] || usage

[[ "$1" =~ ^(dev|prod)$ ]] || usage

readonly ACME_EMAIL="$2"
readonly ENVIRONMENT_FILE="$SOURCE_DIR/environments/$1.env"

set -a
source "$ENVIRONMENT_FILE"
set +a

readonly STACK_DIR="$ROOT_DIR/$ENVIRONMENT"

install_packages
configure_docker
configure_swap
configure_firewall
create_app_user
authorize_deployer
login_registry
install_edge
install_stack

echo
echo "Serveur prêt pour $ENVIRONMENT. Les DNS de $APP_DOMAIN et $API_DOMAIN doivent pointer ici."
echo "Premier déploiement depuis ton PC : make deploy_$ENVIRONMENT"
