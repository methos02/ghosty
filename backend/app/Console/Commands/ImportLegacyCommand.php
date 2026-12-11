<?php

namespace App\Console\Commands;

use App\Services\LegacyImportService;
use Illuminate\Console\Command;
use LogicException;

/**
 * @see memory-bank/decisions/ADR-21-import-des-donnees-legacy.md
 */
class ImportLegacyCommand extends Command
{
    protected $signature = 'ghosty:import-legacy';

    protected $description = 'Import the legacy Ghosty database (connection "legacy") into an empty database';

    public function handle(LegacyImportService $legacyImportService): int
    {
        try {
            $report = $legacyImportService->import();
        } catch (LogicException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->table(
            ['', ''],
            collect($report['imported'])
                ->map(fn (int $count, string $key): array => [__("legacy.imported.{$key}"), $count])
                ->values()
                ->all()
        );

        foreach ($report['reported'] as $line) {
            $this->warn($line);
        }

        return self::SUCCESS;
    }
}
