# ADR-21: Import des données de l'ancien site

**Date**: 2026-11-30
**Status**: Accepted — exécuté en production le 2026-12-11, code d'import retiré ensuite (`git log` du merge `feature/legacy-import`). Reste la vérification de l'ancien mot de passe (`PasswordCheckService`, `users.legacy_password`), tant que des membres importés ne se sont pas reconnectés.

## Context

L'ancien Ghosty (PHP 5.6, 2016) tourne sur une base MySQL hébergée chez OVH (`ghostyfrplprod`, 16 tables `t_*`, structure dans [database/legacy/schema.sql](../../database/legacy/schema.sql)). Ses membres et leurs textes doivent passer dans le nouveau schéma, dont le modèle diffère :

- un roman y était une **suite linéaire** : à chaque position (`oeu_order`), plusieurs propositions s'affrontaient, une était acceptée (`oeu_statut = 1`), les autres rejetées (`-1`) ou en cours de vote (`0`) ; le nouveau modèle est un **arbre** ([ADR-07](ADR-07-modele-multivers-arbre-de-chapitres.md)) ;
- les votes valaient `-1`, `0` ou `+1` ; le soutien est désormais positif seul ([ADR-08](ADR-08-soutien-positif-et-continuite-automatique.md)) ;
- les mots de passe sont en SHA1 avec un sel fixe ;
- `t_commentaire.com_id`, `com_id_posteur`, `com_id_parent` et `t_signalement.sig_id_oeuvre` sont des `tinyint` : une valeur au-delà de 127 a pu être écrêtée à 127.

Codes de l'ancien schéma (relevés dans le code legacy, cf. [AUDIT_MIGRATION.md](../../../AUDIT_MIGRATION.md)) : `use_droit` 0 non confirmé, 1 lecteur, 2 auteur, 3 modérateur, 4 admin ; `rom_statut` -1 rejeté, 0 brouillon, 1 vote, 2 écriture, 10 fini ; `oeu_type` 1 chapitre, 2 illustration ; `oeu_statut` -1 rejeté, 0 en vote, 1 accepté, 2 brouillon ; `vot_type` 1 chapitre, 2 illustration.

## Decision

**1. Une commande, une base cible vide.** `php artisan ghosty:import-legacy` lit une **copie** de l'ancienne base par la connexion `legacy` (variables `LEGACY_DB_*`), en lecture seule, et écrit dans une base fraîche (`migrate:fresh`, genres seulement). Elle refuse de tourner si la table `users` n'est pas vide, et tout se fait dans une transaction : un échec n'écrit rien. Rejouer l'import = `migrate:fresh` puis relancer.

**2. Les identifiants repartent de zéro** (amendement du 2026-12-11) : le site est inactif depuis dix ans, aucune ancienne adresse n'est à rediriger. Chaque ligne reçoit un nouvel identifiant ; une correspondance ancien → nouveau, tenue en mémoire le temps de l'import, rattache chapitres, soutiens et suivis. Le rapport cite les anciens identifiants, pour vérifier dans la copie de l'ancienne base.

**3. La suite linéaire devient un arbre** (`LegacyChapterTreeHelper`) :
- les chapitres acceptés, par `oeu_order` croissant, forment un tronc ; le premier est la racine ;
- toute autre proposition à la position *n* (rejetée, en vote, brouillon) devient enfant du chapitre du tronc de plus grande position inférieure à *n* : une **branche alternative**, lisible et poursuivable ;
- un roman sans chapitre accepté prend pour racine sa proposition la plus ancienne de plus petite position ;
- une proposition concurrente de la racine n'a pas de parent possible : elle n'est pas importée et figure au rapport.

Statuts : rejeté, en vote et accepté → `published` ; brouillon → `draft`.

**4. Le tronc est la branche principale de départ, les soutiens peuvent la détrôner** ([ADR-08](ADR-08-soutien-positif-et-continuite-automatique.md)). L'import recalcule `branch_like_count`, pose le dernier chapitre accepté dans `main_branch_last_chapter_id`, puis lance l'élection habituelle, qui ne bascule que sur un cumul **strictement supérieur** ; le tout **sans notification**. Sans ce point de départ, un roman sans soutien élirait sa racine (égalité départagée par la date de publication), et la lecture ne suivrait pas forcément les chapitres acceptés.

**5. Ce qui est importé, et comment.**

| Ancien | Nouveau | Règle |
|---|---|---|
| `t_user` | `users` | `use_droit` → rôles (`reader` toujours, `moderator`, `admin`) ; `author` posé si le membre a un chapitre publié ; `use_droit = 0` → email non vérifié ; `use_notif` → `notifications_enabled` ; `use_supplogiq = 1` → compte anonymisé ([ADR-20](ADR-20-identite-et-gestion-du-compte.md)) ; pseudo déjà pris sans la casse → suffixe `-{id}` |
| `t_genre` | `genres` | Rapproché par slug du nom ; un genre inconnu est créé |
| `t_roman` | `novels` | `rom_statut = -1` non importé |
| `t_oeuvre` (`oeu_type = 1`) | `chapters` | §3 ; contenu HTML converti en texte brut (paragraphes séparés par une ligne vide) ; titre vide → « Chapitre {position} » |
| `t_vote` (`vot_type = 1`, `vot_vote = 1`) | `likes` | Un par membre et par chapitre, ni sur son propre chapitre ni sur un brouillon |
| `t_favoris` (`fav_statut = 1`) | `follows` | Suivi du dernier chapitre de la branche principale du roman ([ADR-12](ADR-12-suivi-de-branche-et-parcours-de-lecture.md)) |

Les compteurs dénormalisés (`like_count`, `continuations_count`, `chapter_count`) sont recalculés en fin d'import, depuis les lignes importées.

**5 bis. Tri à l'import (amendement du 2026-12-11).** Seuls les membres qui ont écrit passent : auteur d'un roman ou d'un chapitre importé, plus les modérateurs et admins. Les autres comptes ne sont pas importés, avec leurs soutiens et favoris ; le rapport en donne le nombre. Les romans dont le titre figure dans [database/legacy/excluded-novels.json](../../database/legacy/excluded-novels.json) ne sont pas importés, ni leurs chapitres (titre comparé sans la casse, les espaces autour ni la forme de l'apostrophe) ; leur auteur n'est importé que s'il a écrit ailleurs. La liste se complète à la main, un import après l'autre.

**6. Ce qui n'est pas importé.** Les commentaires (`t_commentaire`, amendement du 2026-12-11) : peu nombreux et en majorité écrits par des comptes non importés. L'historique de modération (`t_signalement`, `t_rapport`, `t_alerte`) : on repart d'un historique vierge, les motifs et sanctions ne correspondent pas ([ADR-15](ADR-15-traitement-de-la-moderation.md)). Les notifications (HTML figé), les points (`t_point`, `t_cumule_point`), l'historique d'édition (`t_history`, `t_modif`), les préférences de lecture (`t_config_lecture`). Les colonnes d'identité civile et bancaire de `t_user` (`use_nom`, `use_prenom`, `use_birth`, `use_banque`, `use_iban`) : sans usage, elles ne sont jamais copiées. La fin d'un roman (`oeu_end`, `rom_statut = 10`) : un roman ne se clôt plus.

**7. Mots de passe : conversion à la connexion.** L'ancien hash est copié dans `users.legacy_password` et `password` reçoit un hash aléatoire. À la première connexion réussie contre l'ancien hash, le mot de passe est rehaché en bcrypt et `legacy_password` vidé. L'ancien hash est `sha1('az' . mot de passe)` (`tool/connexion.php` du legacy ; l'inscription passait le mot de passe par `htmlspecialchars`, les deux formes sont acceptées) ; `PasswordCheckService` le vérifie à la connexion.

**8. Le rapport d'import** liste chaque ligne écartée et pourquoi (proposition concurrente de la racine, roman exclu, comptes sans écrit…), pour une vérification à la main avant la bascule.

## Alternatives Considered

| Alternative | Pros | Cons |
|---|---|---|
| **Propositions rejetées en branches alternatives (retenu)** | Rien n'est perdu ; c'est l'esprit du multivers | Arbres plus touffus dès l'import |
| Tronc seul | Import simple | Perd le travail des auteurs non retenus |
| Laisser l'élection seule choisir | Aucune règle propre à l'import | Un roman sans soutien élirait sa racine ; la lecture quitterait le tronc |
| Imposer le tronc même moins soutenu | Fidèle à l'ancien site | Contredit ADR-08 ; le premier recalcul basculerait et notifierait |
| Réinitialisation des mots de passe par email | Aucun code legacy à garder | Exige « mot de passe oublié » et un service d'emails ; friction pour chaque membre |
| Script SQL direct | Rapide | Ni testable ni rejouable proprement ; contourne les slugs et les compteurs |

## Consequences

- **Positive** : un import rejouable et testé, sur une copie, autant de fois que nécessaire avant la bascule.
- **Negative** : deux connexions et un code d'import à maintenir jusqu'à la bascule ; `users.legacy_password` reste tant que des anciens membres ne se sont pas reconnectés.
- **À faire** : illustrations (`oeu_type = 2`), avatars et leurs fichiers, une fois l'arborescence des fichiers OVH connue ; contrôle des accents sur les vraies données (base `latin1`, tables `utf8mb3`).

## Références

- [ADR-07](ADR-07-modele-multivers-arbre-de-chapitres.md), [ADR-08](ADR-08-soutien-positif-et-continuite-automatique.md), [ADR-12](ADR-12-suivi-de-branche-et-parcours-de-lecture.md), [ADR-13](ADR-13-commentaires.md), [ADR-15](ADR-15-traitement-de-la-moderation.md), [ADR-20](ADR-20-identite-et-gestion-du-compte.md)
