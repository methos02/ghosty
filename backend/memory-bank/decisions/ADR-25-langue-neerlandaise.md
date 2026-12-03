# ADR-25: Le néerlandais comme seconde langue

**Date**: 2026-12-02
**Status**: Accepted

## Context

Ghosty sera publié sur deux domaines selon le pays : `ghosty.fr` pour la France, `ghosty.be` pour la Belgique. La Belgique demande le néerlandais en plus du français. L'interface était entièrement française : traductions vue-i18n compilées par `locale-vite`, messages Laravel dans `lang/fr`, quelques chaînes en dur dans `AuthController` et `LoginRequest`.

Le rendu est isomorphe ([ADR-06](ADR-06-rendu-ssr-authentifie.md)) : le serveur Node doit connaître la langue du visiteur pour rendre directement la bonne page, sans clignement vers le néerlandais à l'hydratation. La langue choisie vivait dans le `localStorage`, invisible du serveur, et l'instance vue-i18n est partagée par toutes les requêtes du processus Node.

La bascule `.fr` / `.be` (domaines, cookies d'auth par domaine, URL d'API, redirection géographique) est un chantier distinct. Cette décision prépare le néerlandais pour qu'un réglage par domaine s'y branche : `.fr` ne proposera que le français, `.be` les deux langues.

## Decision

**La langue voyage dans un cookie, et chaque couche la lit sans état partagé.**

| Couche | Mécanisme |
|---|---|
| Choix | Cookie `ghosty_locale` (un an, `SameSite=Lax`, lisible par le JS). Au premier passage, le serveur Express le pose d'après `Accept-Language` (`requestLocale.negotiate`) ; ensuite le sélecteur d'en-tête (`LocaleComponent`, affiché s'il y a plus d'une langue) le réécrit. Langues offertes : `locale-config.js` côté front, `ghosty.locales` côté API. Repli : français. |
| SSR | La langue de la requête est un store request-scoped (`createLocaleStore`, déclaré dans `store-registry.js`), rempli par `serverApp.prepare(url, { cookie, locale })` et sérialisé dans `__INITIAL_STATE__` comme les autres stores. `t()` est aussi appelé hors des composants (controllers, flash, en-tête `Accept-Language`), là où `inject()` n'atteint pas le store : `render()` exécute donc le rendu dans un `AsyncLocalStorage` (`ssr/engine/request-locale.js`) qui porte la langue de la requête, branché au service par `locale.setSource()`. `vueTranslate` passe cette langue à `t()` (`{ locale }`) sans toucher la langue globale de l'instance vue-i18n partagée : deux requêtes concurrentes ne se mélangent pas. Les messages d'une langue sont chargés une fois par processus (`ensureLocaleMessages`). `<html lang>` suit la langue. |
| Navigateur | Le store de langue est hydraté depuis `__INITIAL_STATE__` : le navigateur démarre dans la langue du rendu serveur, sans relire le cookie. `locale.switchTo()` charge les messages, change le store (les textes se re-rendent), réécrit le cookie et `<html lang>`, sans recharger la page. |
| API | Chaque requête de `req()` porte `Accept-Language` (y compris celles du SSR). `SetRequestLocaleMiddleware`, en tête du groupe `api`, choisit la langue par `getPreferredLanguage(ghosty.locales)`. Les messages sont dans `lang/fr` et `lang/nl` ; `fallback_locale` vaut `fr`. |
| Préférence | `users.locale` (défaut `fr`), posée à l'inscription d'après la langue de la requête et mise à jour par `PUT /me/account/locale` quand un lecteur connecté change de langue. `User` implémente `HasLocalePreference` : les e-mails et notifications Laravel partiront dans sa langue. |

Les contenus écrits par les auteurs (romans, chapitres, commentaires) ne sont pas traduits.

## Alternatives Considered

| Alternative | Pros | Cons |
|---|---|---|
| **Cookie + `Accept-Language` (retenu)** | URLs inchangées ; le serveur rend la bonne langue dès la première visite ; s'adaptera à un réglage par domaine | Google n'indexe que la langue par défaut d'un domaine |
| Préfixe d'URL `/nl/…` avec `hreflang` | Les deux langues indexées | Toutes les routes, liens et redirections à préfixer ; inutile sur `.fr`, peu utile tant que `.be` n'existe pas |
| Une instance vue-i18n par requête | Isolation naturelle | `t()` est un raccourci global appelé hors composants (controllers, flash) : il faudrait le rendre dépendant de l'app courante partout |
| Changer `global.locale` de l'instance partagée à chaque rendu | Une ligne | Deux rendus concurrents (asyncData `await`) se volent la langue |
| Garder la langue dans le `localStorage` | Déjà en place | Invisible du serveur : rendu toujours en français puis bascule à l'hydratation |

## Consequences

### Positive
- Une page est rendue directement dans la langue du visiteur, y compris à sa première visite.
- L'API répond dans la langue de l'interface, y compris aux appels faits par le SSR.
- Les futurs e-mails et notifications connaissent la langue de chaque compte.
- Ajouter une langue = une entrée dans `locale-config.js` et `ghosty.locales`, plus les fichiers de traduction.

### Negative
- Toute nouvelle clé de traduction s'écrit en deux langues (`locales/fr` et `locales/nl`, `lang/fr` et `lang/nl`).
- Les traductions néerlandaises initiales sont à relire par un locuteur natif.

### Risks
- **Clé oubliée en néerlandais** : vue-i18n affiche la clé brute. Comparer les clés fr / nl avant chaque livraison.
- **Code serveur hors du rendu** : un `t()` appelé hors de `render()` (sans `AsyncLocalStorage`) retombe sur la langue globale de l'instance, le français.

## References

- `frontend/src/ssr/engine/request-locale.js`
- `frontend/src/core/helpers/visitor-locale-helper.js`, `frontend/src/services/locale/`
- `backend/app/Http/Middleware/SetRequestLocaleMiddleware.php`, `backend/lang/nl/`
- [ADR-06](ADR-06-rendu-ssr-authentifie.md), [ADR-20](ADR-20-identite-et-gestion-du-compte.md)
