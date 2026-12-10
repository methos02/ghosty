<?php

namespace Database\Seeders;

use App\Models\Novel;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class NovelSeeder extends Seeder
{
    public function run(): void
    {
        /** @var array<int, array{title: string, language: string, genre_id: int, cover_url: string}> $novels */
        $novels = File::json(database_path('data/novels.json'));

        $authorId = User::where('username', 'auteur1')->value('id');

        foreach ($novels as $novel) {
            Novel::create([
                'title' => $novel['title'],
                'language' => $novel['language'],
                'genre_id' => $novel['genre_id'],
                'author_id' => $authorId,
                'cover_url' => $novel['cover_url'],
                'is_favorite' => false,
            ]);
        }
    }
}
