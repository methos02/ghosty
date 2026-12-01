#!/usr/bin/env bash
set -euo pipefail

readonly STACK_DIR="$(cd "$(dirname "$(readlink -f "${BASH_SOURCE[0]}")")" && pwd)"
readonly ENVIRONMENT="$(basename "$STACK_DIR")"

if [[ ! -f "$STACK_DIR/stack.env" ]]; then
    echo "Environnement $ENVIRONMENT non installé : lancer provision.sh $ENVIRONMENT." >&2
    exit 1
fi

if [[ -z "${GHOSTY_VERSION:-}" && -f "$STACK_DIR/deployed-version" ]]; then
    GHOSTY_VERSION="$(<"$STACK_DIR/deployed-version")"
fi

export GHOSTY_VERSION="${GHOSTY_VERSION:-none}"

exec docker compose \
    --project-name "ghosty-$ENVIRONMENT" \
    --project-directory "$STACK_DIR" \
    --env-file "$STACK_DIR/environment.env" \
    --env-file "$STACK_DIR/stack.env" \
    --file "$STACK_DIR/compose.yml" \
    "$@"
