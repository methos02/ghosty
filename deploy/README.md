# Déploiement sur VPS (Docker)

Choix d'architecture : [ADR-22](../backend/memory-bank/decisions/ADR-22-hebergement-sur-un-vps-unique.md) (un seul VPS) et [ADR-23](../backend/memory-bank/decisions/ADR-23-conteneurs-docker-sur-le-vps.md) (un projet Docker par environnement), [ADR-24](../backend/memory-bank/decisions/ADR-24-dev-reserve-aux-admins.md) (dev réservé aux admins).

Le VPS (Ubuntu 24.04) ne fait tourner que Docker. Chaque environnement (`dev`, plus tard `prod`) a ses propres conteneurs : API, planificateur, SSR et **sa propre base MySQL**, avec une limite de mémoire. Un conteneur Caddy commun reçoit le trafic HTTPS et l'envoie au bon environnement. Les images sont construites par GitHub Actions, jamais sur le VPS.

| Fichier | Rôle |
|---|---|
| `provision.sh` | Prépare le VPS pour un environnement (à lancer en root, une fois par environnement) |
| `release.ps1` | Appelé par le `makefile` : fait construire les images sur GitHub, puis lance le déploiement sur le VPS |
| `deploy.sh` | Sur le VPS : télécharge les images, migre la base, redémarre les conteneurs, vérifie |
| `stack.sh` | Sur le VPS : raccourci `docker compose` pour un environnement |
| `compose.yml` | Conteneurs d'un environnement |
| `environments/*.env` | Domaines, `APP_ENV` et limites mémoire de chaque environnement (rien de secret) |
| `edge/` | Proxy d'entrée Caddy (HTTPS automatique) |
| `docker/` | Dockerfiles des images API (FrankenPHP) et SSR (Node) |
| `../.github/workflows/build-images.yml` | Construction et publication des images sur `ghcr.io` |

Sur le VPS, tout vit dans `/opt/ghosty` et appartient à l'utilisateur `ghosty` :

```
/opt/ghosty/edge/                  proxy Caddy, un fichier par site dans config/sites/
/opt/ghosty/dev/stack.env          secrets générés à l'installation (APP_KEY, mots de passe MySQL), jamais affichés
/opt/ghosty/dev/backend.env        réglages Laravel optionnels (mail, etc.), à éditer à la main
/opt/ghosty/dev/deployed-version   version en ligne
```

## 1. Une seule fois sur ton PC

1. **GitHub CLI** : `winget install GitHub.cli`, puis `gh auth login` (GitHub.com, SSH, connexion par le navigateur).
2. **Jeton pour le VPS** : sur GitHub, *Settings* → *Developer settings* → *Personal access tokens* → *Tokens (classic)* → *Generate new token*, avec **seulement** la case `read:packages`, sans date d'expiration ou avec une date lointaine. Le garder sous la main : `provision.sh` le demande.
3. **Accès SSH** : ajouter le serveur à `~/.ssh/config` (clé `id_rsa`, réservée à Ghosty) :
   ```
   Host ghosty
       HostName IP_DU_VPS
       User ghosty
       IdentityFile ~/.ssh/id_rsa
       IdentitiesOnly yes
   ```

## 2. DNS

Dans la zone `ghosty.team`, deux enregistrements `A` vers l'IP du VPS : `dev` et `api.dev`. Le site actuel sur `ghosty.fr` n'est pas touché.

## 3. Installer un environnement sur le VPS

Depuis la racine du dépôt, sur ton PC (remplacer `root` par `ubuntu` si l'hébergeur fournit ce compte) :

```bash
scp -i ~/.ssh/id_rsa -r deploy root@IP_DU_VPS:~
ssh -i ~/.ssh/id_rsa root@IP_DU_VPS
sudo bash ~/deploy/provision.sh dev ton-email@exemple.fr
```

L'email sert à Let's Encrypt pour prévenir d'un certificat qui expire. Le script :

- met le système à jour, installe Docker, ajoute 2 Go de swap, n'ouvre que les ports 22, 80 et 443 ;
- crée l'utilisateur `ghosty` et l'ouvre en SSH avec les mêmes clés que le compte qui lance le script ;
- demande le **jeton GitHub** (saisie masquée) pour télécharger les images ;
- démarre le proxy Caddy et y ajoute les domaines de l'environnement ;
- prépare `/opt/ghosty/dev` et génère les secrets.

Il peut être relancé sans risque ; les secrets existants sont conservés. Pour ajouter la prod plus tard : `sudo bash ~/deploy/provision.sh prod ton-email@exemple.fr`, après avoir fait pointer `ghosty.team` et `api.ghosty.team` vers le VPS.

## 4. Déployer depuis ton PC

Depuis la racine du dépôt, sur une branche **poussée sur GitHub** :

| Commande | Effet |
|---|---|
| `make deploy_dev` | Déploie la branche courante sur le dev |
| `make deploy_dev RESET=1` | Idem, en vidant la base du dev et en la remplissant avec les données de démo des seeders : au premier déploiement, ou quand une migration de création a été **modifiée** |
| `make deploy_prod BUMP=patch` | Depuis `main` : `make check`, montée de version (`patch`, `minor`, `major`), commit, tag `vX.Y.Z`, push, puis déploiement de la prod |
| `make check` | Pint, PHPStan, PHPUnit, ESLint et Vitest |

Déroulement d'un déploiement :

1. GitHub Actions construit les images (`ghosty-api` et `ghosty-ssr`) et les publie ; le terminal suit la construction ;
2. `compose.yml`, les scripts et le fichier de l'environnement sont copiés sur le VPS ;
3. `deploy.sh` télécharge les images, passe l'API en maintenance, lance `php artisan ghosty:update-database` (avec `--reset` si demandé, refusé en production), redémarre les conteneurs, sort de maintenance et vérifie que l'API (`/up`) et le site répondent en HTTPS.

Versions : `{version de frontend/package.json}-{fin du nom de branche}.{commit}` pour le dev (ex. `1.0.0-docker-deployment.1ae5b14`), `X.Y.Z` pour la prod. L'API et le SSR l'annoncent dans l'en-tête `X-App-Version` ; un onglet resté ouvert sur l'ancienne version propose de recharger.

**Revenir à une version précédente** : sur le VPS, `/opt/ghosty/dev/deploy.sh <version>` ; l'image est téléchargée depuis GitHub.

**Accès au dev** : `ADMINS_ONLY=true` dans `environments/dev.env` renvoie toute page vers `/portail`, où seul un admin peut se connecter. Sa connexion pose dans le navigateur un laissez-passer qui expire après 15 minutes d'inactivité : ensuite, déconnecté ou avec n'importe quel compte, le dev se parcourt comme la prod. L'API et le SSR lisent ce réglage au démarrage : le changer ne demande qu'un `make deploy_dev`, sans reconstruire les images. Le compte `admin` a le mot de passe généré par `provision.sh` (`grep SEED_PASSWORD /opt/ghosty/dev/stack.env`) ; les autres comptes de démo (voir `backend/database/data/users.json`) gardent `password`.

## 5. Commandes utiles sur le VPS

En tant que `ghosty` (`ssh ghosty`) :

| Besoin | Commande |
|---|---|
| État des conteneurs | `/opt/ghosty/dev/stack.sh ps` |
| Journaux de l'API | `/opt/ghosty/dev/stack.sh logs -f api` |
| Journaux de l'API conservés (14 jours) | `/opt/ghosty/dev/stack.sh exec api tail -f storage/logs/laravel-$(date +%F).log` |
| Journaux du SSR | `/opt/ghosty/dev/stack.sh logs -f ssr` |
| Commande artisan | `/opt/ghosty/dev/stack.sh exec api php artisan <commande>` |
| Sortir de maintenance | `/opt/ghosty/dev/stack.sh exec api php artisan up` |
| Journaux du proxy | `docker compose --project-directory /opt/ghosty/edge logs -f caddy` |
| Mémoire par conteneur | `docker stats --no-stream` |

## 6. Importer les données de l'ancien site

Voir [ADR-21](../backend/memory-bank/decisions/ADR-21-import-des-donnees-legacy.md). L'import n'accepte qu'une base sans utilisateur : en prod, juste après le premier déploiement (qui crée les tables et les genres). Les romans à écarter sont listés dans `backend/database/legacy/excluded-novels.json`.

1. copier la sauvegarde OVH décompressée : `scp legacy.sql ghosty:/tmp/legacy.sql`, puis `ssh ghosty` ;
2. créer la base legacy dans le MySQL de l'environnement et donner la lecture à `ghosty` (le mot de passe root reste dans le conteneur) :
   ```bash
   /opt/ghosty/prod/stack.sh exec -T mysql sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" exec mysql -uroot' <<'SQL'
   CREATE DATABASE IF NOT EXISTS ghosty_legacy CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   GRANT SELECT ON ghosty_legacy.* TO 'ghosty'@'%';
   SQL
   /opt/ghosty/prod/stack.sh exec -T mysql sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" exec mysql -uroot --default-character-set=utf8mb4 ghosty_legacy' < /tmp/legacy.sql
   ```
3. lancer l'import (la connexion legacy est déjà configurée dans `compose.yml`) et lire le rapport :
   ```bash
   /opt/ghosty/prod/stack.sh exec api php artisan ghosty:import-legacy
   ```
4. supprimer la copie : `rm /tmp/legacy.sql`, puis `DROP DATABASE ghosty_legacy;` une fois l'import vérifié.

Les anciens membres se connectent avec leur ancien mot de passe : il est converti en bcrypt à la première connexion.

## 7. Redirection des anciens domaines

`REDIRECT_DOMAINS` dans `environments/prod.env` (`ghosty.fr www.ghosty.fr`) : `provision.sh` en fait un site Caddy qui renvoie en 301 vers l'accueil de `APP_DOMAIN`. Faire pointer leurs DNS (`A` de `@` et `www`) vers le VPS, puis relancer `provision.sh prod` ; Caddy obtient leurs certificats.

## Avant la mise en production

- Sauvegarde quotidienne de la base **hors du VPS** (par exemple un `mysqldump` envoyé sur Swiss Backup d'Infomaniak, compatible S3).
- Noms de cookie distincts pour le dev, voir les risques d'ADR-22.
- Un vrai fournisseur d'email dans `/opt/ghosty/prod/backend.env`.
- Limites mémoire de `environments/prod.env` à vérifier avec `docker stats` une fois le dev en service.
