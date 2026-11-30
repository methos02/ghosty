<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class GenresSeeder extends Seeder
{
    public function run(): void
    {
        /** @var array<int, array{id: int, name: string}> $genres */
        $genres = File::json(database_path('data/genres.json'));

        $rows = array_map(fn (array $genre): array => [
            'id' => $genre['id'],
            'name' => $genre['name'],
            'slug' => Str::slug($genre['name']),
            'created_at' => now(),
            'updated_at' => now(),
        ], $genres);

        DB::table('genres')->upsert($rows, ['id'], ['name', 'slug', 'updated_at']);
    }
}
