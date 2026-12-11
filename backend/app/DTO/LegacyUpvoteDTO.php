<?php

namespace App\DTO;

use App\Helpers\LegacyRowHelper;
use stdClass;

/**
 * @see memory-bank/decisions/ADR-21-import-des-donnees-legacy.md
 */
final readonly class LegacyUpvoteDTO
{
    public function __construct(
        public int $userId,
        public int $chapterId,
        public ?string $votedAt
    ) {}

    public static function fromRow(stdClass $row): self
    {
        return new self(
            userId: LegacyRowHelper::integer($row, 'vot_id_user'),
            chapterId: LegacyRowHelper::integer($row, 'vot_id_oeuvre'),
            votedAt: LegacyRowHelper::nullableText($row, 'vot_date'),
        );
    }
}
