# ADR-23: Dev et prod en conteneurs Docker sur le même VPS

**Date**: 2026-12-01
**Status**: Accepted

## Context

[ADR-22](ADR-22-hebergement-sur-un-vps-unique.md) installe Nginx, PHP-FPM, Node et MySQL directement sur le VPS, pour un seul environnement. Le VPS retenu (Infomaniak, 2 vCPU, 4 Go) doit héberger le dev maintenant et la prod plus tard.

Deux environnements installés côte à côte sur le système partageraient le serveur MySQL, la mémoire et les versions de PHP et de Node : un dev qui plante, sature la mémoire ou compile son front pourrait faire tomber la prod. Un second VPS isolerait tout, mais l'objectif est de rester sur une seule machine tant que le trafic le permet.

## Decision

Chaque environnement est un **projet Docker Compose** indépendant, derrière un **proxy d'entrée unique**.

| Brique | Rôle |
|---|---|
| `ghosty-edge` (Caddy) | Seul conteneur exposé (80, 443). HTTPS Let's Encrypt automatique, un fichier de site par environnement, IP fixe `172.30.0.2` sur le réseau `ghosty-edge` |
| `api` | Image FrankenPHP (PHP 8.3 + serveur web intégré), utilisateur non root, port 8080 |
| `scheduler` | Même image, `php artisan schedule:work` |
| `ssr` | Image Node 24, `server.js --prod`, port 3000 |
| `mysql` | MySQL 8.4 propre à l'environnement, volume dédié, jamais exposé |

- **Isolation** : base, volumes et réseau interne propres à chaque environnement ; limites mémoire par conteneur, fixées dans `deploy/environments/<env>.env`. Seuls l'API et le SSR rejoignent le réseau du proxy.
- **Images construites par GitHub Actions** (`.github/workflows/build-images.yml`) et publiées sur GHCR : le VPS ne compile rien, ce qui supprime le pic mémoire du build pendant un déploiement. L'image API est commune aux environnements ; l'image SSR est construite par environnement, car Vite fige `VITE_GHOSTY_API_URL` et `VITE_GHOSTY_APP_URL` dans le bundle.
- **Configuration** : les réglages publics (domaines, `APP_ENV`, mémoire) sont versionnés dans `deploy/environments/` ; les secrets (`APP_KEY`, mots de passe MySQL) sont générés sur le VPS dans `stack.env` et ne quittent jamais la machine ; `backend.env` reçoit les réglages optionnels (mail, etc.).
- **Appels SSR → API** : le domaine de l'API est résolu vers le proxy (`extra_hosts`), l'appel reste sur la machine et passe par le même certificat que le navigateur.
- **Proxies de confiance** : Laravel fait confiance aux plages privées (`bootstrap/app.php`) pour lire l'IP du visiteur dans `X-Forwarded-For`. Le proxy Caddy écrase cet en-tête quand il vient de l'extérieur, et l'API n'est joignable que par lui.
- **Journaux de l'API** : Laravel écrit à la fois sur stderr (`docker compose logs`) et dans `storage/logs/` (canal `daily`, 14 jours). Ces fichiers sont dans le volume `storage` et survivent donc au remplacement du conteneur à chaque déploiement.
- **Déploiement** : `make deploy_dev` déclenche la construction sur GitHub, attend sa fin, copie `compose.yml` et les scripts sur le VPS, puis lance `deploy.sh` : téléchargement des images, maintenance, `ghosty:update-database`, redémarrage, vérification HTTPS. Les images de plus de sept jours non utilisées sont supprimées ; une version antérieure reste redéployable depuis GHCR.
- La prod est décrite (`deploy/environments/prod.env`) mais n'est installée qu'au moment de la bascule depuis le legacy.

## Alternatives Considered

| Alternative | Pros | Cons |
|---|---|---|
| **Docker Compose sur un VPS (retenu)** | Isolation base, mémoire et versions ; images reproductibles ; retour arrière par image ; prod déplaçable telle quelle | Un jour de mise en place ; deux MySQL dans 4 Go ; dépôt d'images à authentifier |
| Installation native, deux environnements (ADR-22 étendu) | Rien de nouveau à apprendre | Serveur MySQL partagé ; compilation du front sur la machine de prod ; pas de limite mémoire par environnement |
| Deux VPS | Isolation totale, y compris pannes de machine | Double coût ; deux machines à administrer |
| Construction des images sur le VPS | Pas de registre | Pic mémoire du build sur la machine qui sert la prod |

## Consequences

- **Positive**: un incident du dev (plantage, fuite mémoire, base corrompue, `--reset`) reste confiné au dev ; le VPS n'a besoin que de Docker ; la configuration d'un environnement tient dans des fichiers versionnés.
- **Negative**: déployer demande `gh` (GitHub CLI) sur le poste du développeur ; les journaux du SSR, de MySQL et du proxy passent par `docker compose logs` et disparaissent quand le conteneur est recréé ; un premier déploiement reconstruit toutes les couches (quelques minutes).
- **Risks**: la machine reste commune : une panne du VPS, un disque plein ou une erreur de configuration du proxy touchent les deux environnements. Le groupe `docker` donne l'équivalent d'un accès root à l'utilisateur `ghosty`. Les avertissements d'ADR-22 sur les cookies (`.ghosty.fr` envoyé à `dev.ghosty.fr`) et sur la sauvegarde de la base hors du VPS restent valables.

## Références

- `deploy/README.md`, `deploy/compose.yml`, `deploy/edge/`, `deploy/docker/`, `deploy/environments/`
- `deploy/provision.sh`, `deploy/deploy.sh`, `deploy/stack.sh`, `deploy/release.ps1`, `makefile`
- `.github/workflows/build-images.yml`
- `bootstrap/app.php`, `tests/Feature/Http/TrustedProxiesTest.php`
