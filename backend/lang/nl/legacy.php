<?php

return [
    'target_not_empty' => 'De doeldatabase bevat al gebruikers: voer `php artisan migrate:fresh` en daarna `php artisan db:seed --class=GenresSeeder` uit vóór de import.',
    'imported' => [
        'genres' => 'Aangemaakte genres',
        'users' => 'Gebruikers',
        'novels' => 'Romans',
        'chapters' => 'Hoofdstukken',
        'likes' => 'Steunbetuigingen',
        'follows' => 'Gevolgde verhaallijnen',
    ],
    'reported' => [
        'genre_created' => 'Genre « :name » (legacy :id) ontbreekt op de nieuwe site: aangemaakt.',
        'users_without_writing' => ':count accounts zonder roman of hoofdstuk, geen moderator of admin: niet geïmporteerd (hun steunbetuigingen en favorieten ook niet).',
        'novel_excluded' => 'Roman :id « :title »: staat in database/legacy/excluded-novels.json, niet geïmporteerd, net als de hoofdstukken.',
        'username_renamed' => 'Gebruiker :id: gebruikersnaam « :username » is al in gebruik (hoofdletters niet meegerekend), hernoemd naar « :renamed ».',
        'email_replaced' => 'Gebruiker :id: e-mailadres « :email » is al in gebruik, vervangen door « :replaced ».',
        'novel_without_author' => 'Roman :id: auteur :author_id niet gevonden, roman niet geïmporteerd.',
        'novel_without_genre' => 'Roman :id: genre :genre_id niet gevonden, roman niet geïmporteerd.',
        'chapter_without_novel' => 'Hoofdstuk :id: roman :novel_id niet geïmporteerd, hoofdstuk niet geïmporteerd.',
        'chapter_without_parent' => 'Hoofdstuk :id (roman :novel_id, positie :order): concurrent van het eerste hoofdstuk, niet geïmporteerd.',
    ],
];
