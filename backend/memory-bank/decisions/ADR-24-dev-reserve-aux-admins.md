# ADR-24: Environnement de dev réservé aux administrateurs

**Date**: 2026-12-01
**Status**: Accepted

## Context

`dev.ghosty.fr` est public ([ADR-23](ADR-23-conteneurs-docker-sur-le-vps.md)). Il sert à valider une branche avant la prod, avec les données de démo des seeders. Ouvert à tous, il exposerait du code non publié, serait indexable, et ses comptes de démo (mot de passe `password` en local) permettraient à n'importe qui de se connecter en administrateur.

FindArt résout le même besoin par un middleware qui renvoie toute page vers le formulaire de connexion. Une fois passé ce portail, on doit pouvoir parcourir le dev comme en prod : se déconnecter, voir le site en invité, se connecter avec un compte de lecteur ou de modérateur. Ghosty n'a pas de pages Blade : une API Laravel et un SSR Vue. La restriction doit donc vivre à deux endroits.

## Decision

Un interrupteur `ADMINS_ONLY=true` dans `deploy/environments/dev.env` (absent de `prod.env`) active la restriction des deux côtés. L'entrée se gagne par un **laissez-passer** : le cookie `ghosty_dev_access`, posé à la connexion d'un admin, chiffré avec `APP_KEY` et portant sa date d'expiration. Chaque réponse de l'API le renouvelle : il n'expire qu'après **15 minutes d'inactivité**. Il survit à la déconnexion ; tant qu'il est valide, le dev se comporte comme la prod pour tout visiteur et tout compte.

Le code du dev ne doit pas polluer la prod : `AuthController`, le store d'auth et les composables n'en savent rien. Il tient dans un middleware côté API et dans un middleware du serveur Express du SSR, désactivés par la même variable.

| Couche | Mécanisme |
|---|---|
| API | `GHOSTY_ADMINS_ONLY` → `ghosty.access.admins_only`. `DevAccessGateMiddleware`, ajouté au groupe `api`, rend la main tout de suite quand l'interrupteur est coupé. Sinon il répond 403 à toute requête sans laissez-passer valide (`DevAccessPassHelper::hasValidPass`) et renouvelle celui des autres. Sur `auth.login`, il refuse (422) un identifiant non admin sans laissez-passer avant le contrôleur, puis pose le laissez-passer sur une connexion réussie. `auth.logout` passe sans contrôle et n'efface pas le laissez-passer. L'inscription tombe sous la règle générale. |
| SSR | `GHOSTY_ADMINS_ONLY`, lue par `server.js` au démarrage du conteneur (`compose.yml`) : un réglage d'exécution, sans reconstruire l'image. `accessPassGate.redirectWithoutPass`, middleware Express placé après les fichiers statiques, redirige vers `/portail?redirect=…` toute page demandée sans le cookie. Cette page dédiée affiche la mention du dev et ne propose que la connexion ; elle partage la logique de connexion avec la fenêtre de connexion (`useLogin`), pas son gabarit. Elle n'a aucune condition « dev / prod » : hors du dev, personne n'y est renvoyé. Le code applicatif (routeur, stores, bundle navigateur) n'en sait rien. Le cookie est HttpOnly : seul le serveur Express le voit, dans les en-têtes de la requête. Sa présence seule ne fait qu’afficher la coquille, l'API vérifie son chiffrement et son expiration. Si le laissez-passer expire en pleine navigation, l'API répond 403 jusqu'au rechargement suivant, qui renvoie vers `/portail`. Les async data du SSR transmettent les cookies du visiteur à l'API. |
| Seed | Le mot de passe du compte `admin` vient de `GHOSTY_SEED_PASSWORD` (`password` à défaut, en local) ; les autres comptes de démo gardent `password`, puisque seul un navigateur déjà passé par le portail peut s’y connecter. `provision.sh` génère ce secret dans `stack.env` sur le VPS, hors du dépôt. `ghosty:update-database --reset`, refusé en production, reconstruit la base avec **toutes** les données de démo. |

L'API reste la vraie barrière ; le serveur SSR ne fait qu'éviter d'afficher une coquille vide.

## Alternatives Considered

| Alternative | Pros | Cons |
|---|---|---|
| **Laissez-passer posé par la connexion admin (retenu)** | Même comptes et même parcours qu'en prod ; testable ; aucun code dans le routeur ni le bundle | Deux middlewares à maintenir (API + serveur SSR) |
| Garde du routeur Vue + flag `VITE_*` figé au build | Redirige aussi pendant la navigation | Trois endroits pour une règle ; rebuild pour changer d'avis ; code retiré du bundle prod seulement par une forme d'écriture fragile |
| Authentification HTTP Basic sur le proxy Caddy | Aucune ligne de code applicatif | Un second mot de passe partagé ; casse les appels SSR → API ; ne teste pas la connexion réelle |
| Mot de passe de démo dans `users.json` (comme FindArt) | Aucun secret à gérer | Quiconque lit le dépôt se connecte en admin sur le dev |
| Réserver chaque requête au rôle admin | Rien à gérer en plus du token | Impossible de voir le dev en invité ou avec un autre compte |
| Contrôle dans `AuthController` et le store d'auth | Moins de fichiers | Du code du dev dans le chemin de connexion et le bundle de la prod |
| Laissez-passer en base (table) | Révocable un par un | Une table et une migration pour un environnement de test |

## Consequences

- **Positive**: le dev n'est utilisable que par les admins ; aucun mot de passe de démo dans le dépôt ; `make deploy_dev RESET=1` remet un jeu de données complet.
- **Negative**: après 15 minutes sans requête, il faut repasser par une connexion admin. Un laissez-passer ne se révoque pas seul : changer `APP_KEY` les invalide tous.
- **Risks**: un laissez-passer copié depuis un navigateur donne l'accès sans compte tant qu'il sert au moins une fois tous les quarts d'heure. Si `ADMINS_ONLY` était ajouté par erreur à `prod.env`, seuls les admins pourraient se connecter. Un `--reset` en dehors du dev efface tout et sème les comptes de démo : il reste refusé en production.

## Références

- `app/Http/Middleware/DevAccessGateMiddleware.php`, `app/Helpers/DevAccessPassHelper.php`, `config/ghosty.php`
- `database/seeders/UserSeeder.php`, `app/Console/Commands/UpdateDatabaseCommand.php`
- `frontend/server.js`, `frontend/src/ssr/engine/access-pass-gate.js`, `frontend/src/views/auth/AdminPortalPage.vue`, `frontend/src/core-vue/composables/auth/use-login.js`
- `deploy/environments/dev.env`, `deploy/compose.yml`, `deploy/provision.sh`, `.github/workflows/build-images.yml`
