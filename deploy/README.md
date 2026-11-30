# Déploiement sur VPS

Architecture et choix : [ADR-22](../backend/memory-bank/decisions/ADR-22-hebergement-sur-un-vps-unique.md).

Un seul VPS **Ubuntu 24.04 LTS** fait tourner Nginx, PHP 8.3-FPM, Node 24 (rendu SSR), MySQL 8 et le planificateur Laravel. Le code vit dans `/var/www/ghosty` et appartient à l'utilisateur système `ghosty`.

| Fichier | Rôle |
|---|---|
| `provision.sh` | Installation complète d'un VPS neuf, à lancer **une seule fois** en root |
| `deploy.sh` | Mise à jour du serveur, appelée par le `makefile` à la racine du dépôt |
| `templates/` | Configurations Nginx, PHP-FPM, systemd, cron, sudoers et `.env` |
| `../makefile` | Commandes à lancer **depuis ton PC** : `make deploy_dev`, `make deploy_prod`, `make check` |

## 1. Avant de commencer

1. **Commander le VPS** avec l'image **Ubuntu 24.04**. Le plus petit modèle OVH suffit. Ajouter ta clé SSH publique à la commande, et activer l'option de sauvegarde automatique si elle est proposée.
2. **DNS** (zone `ghosty.fr` chez OVH) : créer deux enregistrements `A` vers l'IP du VPS.
   - `dev` → IP du VPS
   - `api.dev` → IP du VPS

   Le site actuel sur `ghosty.fr` n'est pas touché.
3. **Merger** la branche qui contient ce dossier `deploy/` dans `main` et pousser : le serveur déploie `main`.

## 2. Installation (une fois)

Depuis ton poste, à la racine du dépôt :

```bash
scp -r deploy ubuntu@IP_DU_VPS:~
ssh ubuntu@IP_DU_VPS
sudo bash ~/deploy/provision.sh dev.ghosty.fr api.dev.ghosty.fr dev.ghosty.fr git@github.com:methos02/ghosty.git
```

Arguments : domaine du front, domaine de l'API, domaine du cookie de connexion, URL SSH du dépôt, et en option l'environnement (`staging` par défaut, `production` pour la prod, qui interdit la remise à zéro de la base).

Le script s'arrête deux fois :

1. **Deploy key** : il affiche une clé publique. L'ajouter sur GitHub (dépôt → *Settings* → *Deploy keys* → *Add deploy key*, **sans** cocher l'accès en écriture), puis appuyer sur Entrée.
2. **HTTPS** : répondre `o` si les DNS pointent déjà vers le VPS (vérifiable avec `ping dev.ghosty.fr`). Certbot demande un email pour les alertes d'expiration, puis configure la redirection HTTP → HTTPS. Le renouvellement est automatique.

Ce que fait le script :

- met le système à jour, installe les paquets, ouvre uniquement les ports 22, 80 et 443 ;
- crée l'utilisateur `ghosty` et sa clé de déploiement, et l'ouvre en SSH avec les mêmes clés que ton compte `ubuntu` ;
- crée la base MySQL `ghosty` avec un mot de passe aléatoire, écrit directement dans `backend/.env` (droits `600`), qui n'est jamais affiché ;
- génère `backend/.env` et `frontend/.env` à partir de `templates/` ;
- fait résoudre le domaine de l'API en `127.0.0.1`, pour que le serveur SSR appelle l'API sans sortir de la machine ;
- installe le pool PHP-FPM, le service `ghosty-ssr` et le cron du planificateur ;
- lance un premier déploiement de `main` ;
- active les sites Nginx.

Il peut être relancé sans risque : les étapes déjà faites (clone, base, `.env`) sont sautées.

## 3. Déployer depuis ton PC

Une seule fois, ajoute le serveur à ton fichier `~/.ssh/config` :

```
Host ghosty-dev
    HostName IP_DU_VPS
    User ghosty
```

Puis, depuis la racine du dépôt, sur la branche à déployer, **poussée sur GitHub** :

| Commande | Effet |
|---|---|
| `make deploy_dev` | Déploie la branche courante sur le dev, quelle qu'elle soit |
| `make deploy_dev RESET=1` | Idem, mais vide la base et la reconstruit : à utiliser quand une migration de création a été **modifiée** |
| `make deploy_prod BUMP=patch` | Depuis `main` uniquement : lance `make check`, monte la version (`patch`, `minor` ou `major`), commite, tague `vX.Y.Z`, pousse, puis déploie sur `ghosty-prod` |
| `make check` | Pint, PHPStan, PHPUnit, ESLint et Vitest |

Chaque commande demande de taper `dev` ou `prod` pour confirmer.

### Numéro de version

- **Dev** : `{version de frontend/package.json}-{fin du nom de branche}.{commit}`, par exemple `1.0.0-vps-deployment.92c6d29`. Rien n'est commité.
- **Prod** : `npm version` monte la version de `frontend/package.json`, et un tag Git `vX.Y.Z` la marque.

Le serveur écrit la version dans `/var/www/ghosty/.deployed-version`. L'API et le serveur SSR l'annoncent dans l'en-tête `X-App-Version`. Un onglet resté ouvert sur l'ancienne version affiche alors « Une nouvelle version de Ghosty est disponible », et se recharge tout seul si un fichier JS de l'ancienne version a disparu.

### Ce que fait `deploy.sh` sur le serveur

1. récupère la branche **avant** de couper le site : si GitHub ne répond pas, le site reste en ligne ;
2. passe le site en maintenance ;
3. réinstalle les dépendances PHP et JS **seulement si** `composer.lock` ou `package-lock.json` a changé ;
4. `php artisan ghosty:update-database` : oublie les migrations supprimées, migre, met à jour les genres. Avec `--reset` : vide et reconstruit la base, refusé si `APP_ENV=production` ;
5. reconstruit le front avec le numéro de version, écrit `.deployed-version`, redémarre PHP et le SSR, remet le site en ligne ;
6. vérifie que l'API (`/up`) et la page d'accueil répondent.

Une étape qui échoue laisse le site en maintenance : corriger, puis relancer, ou faire `php artisan up` dans `backend/`.

## 4. Importer les données de l'ancien site

Une fois la branche `feature/legacy-migration` mergée :

1. importer le dump complet OVH dans une base `ghosty_legacy` du VPS, en root : `mysql -e "CREATE DATABASE ghosty_legacy"`, puis `mysql ghosty_legacy < dump.sql` ;
2. donner à l'utilisateur `ghosty` un accès en lecture : `mysql -e "GRANT SELECT ON ghosty_legacy.* TO 'ghosty'@'localhost'"` ;
3. dans `backend/.env`, ajouter `LEGACY_DB_DATABASE=ghosty_legacy`, et recopier `DB_USERNAME` et `DB_PASSWORD` dans `LEGACY_DB_USERNAME` et `LEGACY_DB_PASSWORD` ;
4. en tant que `ghosty`, dans `backend/` :
   ```bash
   php artisan optimize:clear
   php artisan ghosty:update-database --reset
   php artisan ghosty:import-legacy
   php artisan optimize
   ```
5. supprimer le fichier `dump.sql` du serveur.

## Diagnostic

| Symptôme | Commande |
|---|---|
| Page blanche ou 502 sur le front | `sudo journalctl -u ghosty-ssr -n 100` |
| Erreur 500 sur l'API | `tail -n 100 /var/www/ghosty/backend/storage/logs/laravel-*.log` |
| Erreur Nginx | `sudo tail -n 50 /var/log/nginx/error.log` |
| État des services | `systemctl status nginx php8.3-fpm ghosty-ssr mysql` |
| Planificateur | `sudo -u ghosty -H php /var/www/ghosty/backend/artisan schedule:list` |

## Avant la mise en production

- Sauvegarde quotidienne de la base **hors du VPS**, par exemple un `mysqldump` envoyé sur un stockage objet OVH.
- Noms de cookie distincts pour le dev, voir les risques d'ADR-22.
- Un vrai fournisseur d'email (`MAIL_*`) si l'application en envoie.
