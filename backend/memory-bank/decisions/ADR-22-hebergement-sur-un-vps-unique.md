# ADR-22: Hébergement du front et de l'API sur un VPS unique

**Date**: 2026-11-30
**Status**: Accepted, installation remplacée par [ADR-23](ADR-23-conteneurs-docker-sur-le-vps.md) : le choix d'un VPS unique et le processus de mise à jour restent valables, mais Nginx, PHP-FPM, Node et MySQL tournent désormais en conteneurs Docker, un projet par environnement.

## Context

Le projet a été conçu pour un hébergement mutualisé O2Switch ([ADR-10](ADR-10-notifications-in-app-agregees.md) en tire `QUEUE_CONNECTION=sync`). Deux contraintes rendent ce choix intenable :

- le front est rendu côté serveur par un process Node permanent (`frontend/server.js`, [ADR-06](ADR-06-rendu-ssr-authentifie.md)), qu'un mutualisé classique ne fait pas tourner ;
- le planificateur Laravel (`routes/console.php`) recalcule les compteurs de branche toutes les cinq minutes, alors qu'un cron mutualisé OVH descend au mieux à l'heure.

L'option « API sur le mutualisé OVH, front sur un VPS » a été étudiée : chaque rendu SSR d'un visiteur connecté appelle l'API (`/auth/me`, puis les `asyncData`), ce qui ajoute un aller-retour réseau entre deux hébergeurs à chaque page, sans lever la limite du cron.

## Decision

**Un seul VPS** (Ubuntu 24.04 LTS) héberge tout :

| Brique | Rôle |
|---|---|
| Nginx | TLS (Let's Encrypt), vhost API → PHP-FPM, vhost front → proxy vers Node, `/assets` servi en direct |
| PHP 8.3-FPM | pool dédié `ghosty`, socket `/run/php/ghosty.sock` |
| Node 24 + systemd | service `ghosty-ssr`, `server.js --prod` sur `127.0.0.1:3000` |
| MySQL 8 | base `ghosty`, accessible en local uniquement |
| cron | `schedule:run` chaque minute |

- Le découpage de domaines d'[ADR-04](ADR-04-token-en-cookie-httponly.md) est conservé : front et API sur deux sous-domaines du même site, cookie posé sur le domaine parent.
- **Environnement de dev** : `dev.ghosty.fr` / `api.dev.ghosty.fr`, cookie sur `.dev.ghosty.fr`. Le legacy reste servi sur `ghosty.fr` jusqu'à la bascule.
- Le nom de domaine de l'API est résolu en `127.0.0.1` dans `/etc/hosts` : les appels SSR → API ne sortent pas de la machine.
- Un utilisateur système `ghosty` possède le code et fait tourner PHP-FPM, Node et le cron ; Nginx (`www-data`) ne fait que lire `backend/public` et `frontend/dist/client`.
- Pare-feu : seuls 22, 80 et 443 sont ouverts. MySQL et Node n'écoutent que sur la boucle locale.
- File d'attente toujours `sync` : aucun job n'est mis en file aujourd'hui. Un worker systemd devient possible le jour où un envoi d'email l'exigera.

**Mises à jour**, sur le modèle de FindArt :

- lancées depuis le poste du développeur par le `makefile` racine (`make deploy_dev`, `make deploy_prod BUMP=…`), qui appelle `deploy/deploy.sh` en SSH ;
- n'importe quelle branche poussée peut aller sur le dev ; la prod part de `main` seulement, après `make check`, avec un tag `vX.Y.Z` ;
- chaque déploiement porte une version, écrite dans `.deployed-version` et annoncée par l'en-tête `X-App-Version` (API et SSR). Le front la compare à la sienne et propose de recharger ;
- `ghosty:update-database` aligne la base sur le code. Tant que rien n'est en prod, on modifie les migrations de création au lieu d'en empiler : `--reset` reconstruit alors la base du dev, ce qui est refusé quand `APP_ENV=production`.

Les fichiers d'installation et le mode opératoire sont dans `deploy/` à la racine du dépôt.

## Alternatives Considered

| Alternative | Pros | Cons |
|---|---|---|
| **VPS unique (retenu)** | Appels SSR → API locaux ; cron à la minute ; worker possible ; un seul coût (~5–7 €/mois) | Administration à notre charge (mises à jour, sauvegardes) |
| API sur mutualisé OVH + front sur VPS | Le mutualisé est maintenu par OVH | Latence réseau sur chaque rendu ; cron horaire incompatible avec le recalcul des branches ; deux hébergeurs à payer et à surveiller |
| Tout sur mutualisé | Rien à administrer | Pas de Node permanent, donc pas de SSR |
| PaaS (Forge, Render, Fly…) | Déploiement clé en main | Coût mensuel plusieurs fois supérieur pour un site sans trafic |

## Consequences

- **Positive**: une seule machine à comprendre ; le SSR ne paie pas de latence réseau ; le planificateur tourne comme prévu ; le dev et la prod partagent la même procédure.
- **Negative**: mises à jour système, certificats et sauvegardes sont à notre charge (`unattended-upgrades`, renouvellement certbot automatique, sauvegarde OVH du VPS).
- **Risks**: une panne du VPS coupe tout le site. Une sauvegarde quotidienne de la base hors du VPS est nécessaire avant d'y mettre des données réelles. Le cookie de prod sur `.ghosty.fr` sera aussi envoyé à `dev.ghosty.fr` : avant la mise en prod, le dev devra changer de noms de cookie (`SANCTUM_TOKEN_COOKIE`, `SANCTUM_SESSION_COOKIE`), ce qui impose de rendre configurable `AUTH_SESSION_COOKIE`, aujourd'hui figé dans `frontend/src/constants/auth-constants.js`.

## Références

- `deploy/README.md`, `deploy/provision.sh`, `deploy/deploy.sh`, `deploy/templates/`, `makefile`
- `app/Console/Commands/UpdateDatabaseCommand.php`, `app/Http/Middleware/AddReleaseVersionHeaderMiddleware.php`
- `frontend/src/core/helpers/release-helper.js`, `frontend/src/services/release/`
- `frontend/server.js`, `backend/routes/console.php`
