<?php

namespace Tests\Feature\Console;

use App\Models\Genre;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UpdateDatabaseCommandTest extends TestCase
{
    #[Test]
    public function it_seeds_the_genres_without_duplicating_them_on_a_second_run(): void
    {
        $this->assertSame(Command::SUCCESS, Artisan::call('ghosty:update-database'));
        $this->assertSame(Command::SUCCESS, Artisan::call('ghosty:update-database'));

        $this->assertSame(count(File::json(database_path('data/genres.json'))), Genre::query()->count());
    }

    #[Test]
    public function it_forgets_the_migrations_whose_file_was_deleted(): void
    {
        DB::table('migrations')->insert(['migration' => '9999_create_deleted_table', 'batch' => 1]);
        $ranBefore = DB::table('migrations')->count();

        $this->assertSame(Command::SUCCESS, Artisan::call('ghosty:update-database'));

        $this->assertFalse(DB::table('migrations')->where('migration', '9999_create_deleted_table')->exists());
        $this->assertSame($ranBefore - 1, DB::table('migrations')->count());
    }

    #[Test]
    public function it_refuses_to_reset_a_production_database(): void
    {
        $user = User::factory()->create();
        $this->app->detectEnvironment(fn (): string => 'production');

        $this->assertSame(Command::FAILURE, Artisan::call('ghosty:update-database', ['--reset' => true]));

        $this->assertModelExists($user);
    }
}
