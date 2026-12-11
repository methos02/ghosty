<?php

namespace App\DTO;

use App\Helpers\LegacyRowHelper;
use stdClass;

/**
 * @see memory-bank/decisions/ADR-21-import-des-donnees-legacy.md
 */
final readonly class LegacyUserDTO
{
    private const UNCONFIRMED_LEVEL = 0;

    private const MODERATOR_LEVEL = 3;

    private const ADMIN_LEVEL = 4;

    public function __construct(
        public int $id,
        public string $username,
        public string $email,
        public string $passwordHash,
        public int $level,
        public bool $wantsNotifications,
        public bool $isDeleted
    ) {}

    public static function fromRow(stdClass $row): self
    {
        return new self(
            id: LegacyRowHelper::integer($row, 'use_id'),
            username: trim(LegacyRowHelper::text($row, 'use_pseudo')),
            email: trim(LegacyRowHelper::text($row, 'use_mail')),
            passwordHash: LegacyRowHelper::text($row, 'use_mdp'),
            level: LegacyRowHelper::integer($row, 'use_droit'),
            wantsNotifications: LegacyRowHelper::integer($row, 'use_notif') === 1,
            isDeleted: LegacyRowHelper::integer($row, 'use_supplogiq') === 1,
        );
    }

    public function isConfirmed(): bool
    {
        return $this->level !== self::UNCONFIRMED_LEVEL;
    }

    public function isModerator(): bool
    {
        return $this->level === self::MODERATOR_LEVEL;
    }

    public function isAdmin(): bool
    {
        return $this->level === self::ADMIN_LEVEL;
    }
}
