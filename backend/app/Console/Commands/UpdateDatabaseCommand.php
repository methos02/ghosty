<?php

namespace App\Console\Commands;

use Database\Seeders\DatabaseSeeder;
use Database\Seeders\GenresSeeder;
use Illuminate\Console\Command;
use Illuminate\Database\Migrations\Migrator;

/**
 * @see memory-bank/decisions/ADR-22-hebergement-sur-un-vps-unique.md
 */
class UpdateDatabaseCommand extends Command
{
    protected $signature = 'ghosty:update-database {--reset : Drop every table, then rebuild the schema with the demo data}';

    protected $description = 'Bring the database schema and reference data in line with the deployed code';

    public function handle(Migrator $migrator): int
    {
        if ($this->option('reset')) {
            return $this->reset();
        }

        $forgotten = $this->forgetDeletedMigrations($migrator);
        $this->info("{$forgotten} deleted migration(s) forgotten.");

        $this->call('migrate', ['--force' => true]);
        $this->seedReferenceData();

        return self::SUCCESS;
    }

    private function reset(): int
    {
        if ($this->laravel->isProduction()) {
            $this->error('A reset would wipe production data: refused.');

            return self::FAILURE;
        }

        $this->call('migrate:fresh', ['--force' => true]);
        $this->call('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true]);

        return self::SUCCESS;
    }

    private function seedReferenceData(): void
    {
        $this->call('db:seed', ['--class' => GenresSeeder::class, '--force' => true]);
    }

    private function forgetDeletedMigrations(Migrator $migrator): int
    {
        if (! $migrator->repositoryExists()) {
            return 0;
        }

        $existingMigrations = array_keys($migrator->getMigrationFiles(database_path('migrations')));
        $deletedMigrations = array_diff($migrator->getRepository()->getRan(), $existingMigrations);

        foreach ($deletedMigrations as $deletedMigration) {
            $migrator->getRepository()->delete((object) ['migration' => $deletedMigration]);
        }

        return count($deletedMigrations);
    }
}
