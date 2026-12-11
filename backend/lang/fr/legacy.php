<?php

return [
    'target_not_empty' => 'La base cible contient déjà des utilisateurs : lancez `php artisan migrate:fresh` puis `php artisan db:seed --class=GenresSeeder` avant l\'import.',
    'imported' => [
        'genres' => 'Genres créés',
        'users' => 'Utilisateurs',
        'novels' => 'Romans',
        'chapters' => 'Chapitres',
        'likes' => 'Soutiens',
        'follows' => 'Suivis',
    ],
    'reported' => [
        'genre_created' => 'Genre « :name » (legacy :id) absent du nouveau site : créé.',
        'users_without_writing' => ':count comptes sans roman ni chapitre, ni modérateurs ni admins : non importés (leurs soutiens et favoris non plus).',
        'novel_excluded' => 'Roman :id « :title » : dans database/legacy/excluded-novels.json, non importé avec ses chapitres.',
        'username_renamed' => 'Utilisateur :id : pseudo « :username » déjà pris sans la casse, renommé « :renamed ».',
        'email_replaced' => 'Utilisateur :id : email « :email » déjà pris, remplacé par « :replaced ».',
        'novel_without_author' => 'Roman :id : auteur :author_id introuvable, roman non importé.',
        'novel_without_genre' => 'Roman :id : genre :genre_id introuvable, roman non importé.',
        'chapter_without_novel' => 'Chapitre :id : roman :novel_id non importé, chapitre non importé.',
        'chapter_without_parent' => 'Chapitre :id (roman :novel_id, position :order) : concurrent de la racine, non importé.',
    ],
];
