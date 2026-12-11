<?php

namespace App\DTO;

use App\Helpers\LegacyRowHelper;
use stdClass;

/**
 * @see memory-bank/decisions/ADR-21-import-des-donnees-legacy.md
 */
final readonly class LegacyNovelDTO
{
    public function __construct(
        public int $id,
        public string $title,
        public int $authorId,
        public int $genreId,
        public ?string $publishedAt
    ) {}

    public static function fromRow(stdClass $row): self
    {
        return new self(
            id: LegacyRowHelper::integer($row, 'rom_id'),
            title: trim(LegacyRowHelper::text($row, 'rom_titre')),
            authorId: LegacyRowHelper::integer($row, 'rom_id_auteur'),
            genreId: LegacyRowHelper::integer($row, 'rom_id_genre'),
            publishedAt: LegacyRowHelper::nullableText($row, 'rom_date_publi'),
        );
    }
}
