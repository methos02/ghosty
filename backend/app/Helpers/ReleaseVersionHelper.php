<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Config;

/**
 * @see memory-bank/decisions/ADR-22-hebergement-sur-un-vps-unique.md
 */
final class ReleaseVersionHelper
{
    public static function current(): ?string
    {
        $versionFile = Config::string('ghosty.release.version_file');

        if (! is_file($versionFile)) {
            return null;
        }

        $version = trim((string) file_get_contents($versionFile));

        return $version === '' ? null : $version;
    }
}
