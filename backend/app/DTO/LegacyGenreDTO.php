<?php

namespace App\DTO;

use App\Helpers\LegacyRowHelper;
use stdClass;

/**
 * @see memory-bank/decisions/ADR-21-import-des-donnees-legacy.md
 */
final readonly class LegacyGenreDTO
{
    public function __construct(
        public int $id,
        public string $name
    ) {}

    public static function fromRow(stdClass $row): self
    {
        return new self(
            id: LegacyRowHelper::integer($row, 'gen_id'),
            name: trim(LegacyRowHelper::text($row, 'gen_genre')),
        );
    }
}
