<?php

namespace App\DTO;

use App\Helpers\LegacyRowHelper;
use stdClass;

/**
 * @see memory-bank/decisions/ADR-21-import-des-donnees-legacy.md
 */
final readonly class LegacyFavoriteDTO
{
    public function __construct(
        public int $userId,
        public int $novelId,
        public ?string $favoritedAt
    ) {}

    public static function fromRow(stdClass $row): self
    {
        return new self(
            userId: LegacyRowHelper::integer($row, 'fav_id_user'),
            novelId: LegacyRowHelper::integer($row, 'fav_id_roman'),
            favoritedAt: LegacyRowHelper::nullableText($row, 'fav_date'),
        );
    }
}
