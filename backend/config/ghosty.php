<?php

return [

    'chapters' => [
        'title_min_length' => 3,
        'title_max_length' => 150,
        'summary_max_length' => 500,
        'content_max_length' => 100000,
        'writes_per_minute' => 10,

        /* @see memory-bank/decisions/ADR-11-chapitre-publie-non-reecrivable.md */
        'correction' => [
            'window_hours' => 48,
            'max_changed_percent' => 1,
            'min_changed_words' => 5,
        ],

        'children_per_page' => 15,
    ],

    /* @see memory-bank/decisions/ADR-08-soutien-positif-et-continuite-automatique.md */
    'likes' => [
        'requires_verified_email' => true,
        'min_account_age_hours' => 24,
        'per_minute' => 5,
    ],

    'novels' => [
        'creations_per_hour' => 10,
    ],

    'reports' => [
        'description_max_length' => 1000,
        'per_hour' => 20,
    ],

    /* @see memory-bank/decisions/ADR-15-traitement-de-la-moderation.md */
    'moderation' => [
        'per_page' => 20,
        'removed_passage_marker' => '[[removed]]',
        'sanction_max_days' => 3650,
        'reason_max_length' => 1000,
    ],

    /* @see memory-bank/decisions/ADR-16-illustrations-du-roman.md */
    'covers' => [
        'max_size_kb' => 5120,
        'min_width' => 800,
        'min_height' => 450,
        'max_width' => 6000,
        'max_height' => 4000,
        'uploads_per_hour' => 10,
    ],

    /* @see memory-bank/decisions/ADR-10-notifications-in-app-agregees.md */
    'notifications' => [
        'per_page' => 20,
        'reads_per_minute' => 60,
    ],

    /* @see memory-bank/decisions/ADR-12-suivi-de-branche-et-parcours-de-lecture.md */
    'reading' => [
        'per_page' => 20,
        'reads_per_minute' => 30,
        'follows_per_minute' => 20,
    ],

    /* @see memory-bank/decisions/ADR-13-commentaires.md */
    'comments' => [
        'per_page' => 20,
        'content_max_length' => 2000,
        'per_minute' => 5,
    ],

    /* @see memory-bank/decisions/ADR-17-profils-et-signalement-utilisateur.md */
    'profiles' => [
        'per_page' => 20,
    ],

    /* @see memory-bank/decisions/ADR-20-identite-et-gestion-du-compte.md */
    'account' => [
        'per_minute' => 5,
        'username_checks_per_minute' => 30,
    ],

    /* @see memory-bank/decisions/ADR-20-identite-et-gestion-du-compte.md */
    'avatars' => [
        'max_size_kb' => 2048,
    ],

    /* @see memory-bank/decisions/ADR-18-indicateurs-du-mvp.md */
    'metrics' => [
        'default_days' => 30,
        'max_days' => 365,
        'inactive_after_days' => 30,
    ],

    /* @see memory-bank/decisions/ADR-24-dev-reserve-aux-admins.md */
    'access' => [
        'admins_only' => (bool) env('GHOSTY_ADMINS_ONLY', false),
        'pass_cookie' => 'ghosty_dev_access',
        'pass_lifetime_minutes' => 15,
    ],

    /* @see memory-bank/decisions/ADR-25-langue-neerlandaise.md */
    'locales' => ['fr', 'nl'],

    /* @see memory-bank/decisions/ADR-24-dev-reserve-aux-admins.md */
    'seed' => [
        'admin_password' => env('GHOSTY_SEED_PASSWORD') ?: 'password',
    ],

    /* @see memory-bank/decisions/ADR-22-hebergement-sur-un-vps-unique.md */
    'release' => [
        'version_file' => env('GHOSTY_RELEASE_VERSION_FILE', base_path('../.deployed-version')),
    ],

];
