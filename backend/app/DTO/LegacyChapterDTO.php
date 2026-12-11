<?php

namespace App\DTO;

use App\Helpers\LegacyRowHelper;
use stdClass;

/**
 * @see memory-bank/decisions/ADR-21-import-des-donnees-legacy.md
 */
final readonly class LegacyChapterDTO
{
    private const STATUS_DRAFT = 2;

    public function __construct(
        public int $id,
        public int $novelId,
        public int $authorId,
        public string $title,
        public string $content,
        public string $summary,
        public int $order,
        public int $status,
        public ?string $publishedAt
    ) {}

    public static function fromRow(stdClass $row): self
    {
        return new self(
            id: LegacyRowHelper::integer($row, 'oeu_ID'),
            novelId: LegacyRowHelper::integer($row, 'oeu_ID_roman'),
            authorId: LegacyRowHelper::integer($row, 'oeu_ID_auteur'),
            title: trim(LegacyRowHelper::nullableText($row, 'oeu_titre') ?? ''),
            content: LegacyRowHelper::text($row, 'oeu_contenu'),
            summary: trim(LegacyRowHelper::nullableText($row, 'oeu_resume') ?? ''),
            order: LegacyRowHelper::integer($row, 'oeu_order'),
            status: LegacyRowHelper::integer($row, 'oeu_statut'),
            publishedAt: LegacyRowHelper::nullableText($row, 'oeu_date_publi'),
        );
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    /**
     * @return array{id: int, order: int, status: int}
     */
    public function treeNode(): array
    {
        return ['id' => $this->id, 'order' => $this->order, 'status' => $this->status];
    }
}
