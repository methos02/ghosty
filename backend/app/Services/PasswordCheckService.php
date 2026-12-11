<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\UserRepository;
use Illuminate\Support\Facades\Hash;

/**
 * @see memory-bank/decisions/ADR-21-import-des-donnees-legacy.md
 */
class PasswordCheckService
{
    private const LEGACY_SALT = 'az';

    public function __construct(
        private readonly UserRepository $usersR
    ) {}

    public function matches(User $user, string $password): bool
    {
        if (Hash::check($password, $user->password)) {
            return true;
        }

        if (! $this->matchesLegacyHash($user->legacy_password, $password)) {
            return false;
        }

        $this->usersR->update($user, ['password' => $password, 'legacy_password' => null]);

        return true;
    }

    private function matchesLegacyHash(?string $legacyHash, string $password): bool
    {
        if ($legacyHash === null) {
            return false;
        }

        return hash_equals($legacyHash, sha1(self::LEGACY_SALT.$password))
            || hash_equals($legacyHash, sha1(self::LEGACY_SALT.htmlspecialchars($password)));
    }
}
