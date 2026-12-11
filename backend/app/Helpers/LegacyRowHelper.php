<?php

namespace App\Helpers;

use stdClass;
use UnexpectedValueException;

/**
 * @see memory-bank/decisions/ADR-21-import-des-donnees-legacy.md
 */
final class LegacyRowHelper
{
    public static function integer(stdClass $row, string $column): int
    {
        $value = self::nullableInteger($row, $column);

        if ($value === null) {
            throw new UnexpectedValueException("Colonne legacy « {$column} » : entier attendu, valeur absente.");
        }

        return $value;
    }

    public static function nullableInteger(stdClass $row, string $column): ?int
    {
        $value = $row->{$column} ?? null;

        if ($value === null || is_int($value)) {
            return $value;
        }

        if (is_string($value) && is_numeric($value)) {
            return (int) $value;
        }

        throw new UnexpectedValueException("Colonne legacy « {$column} » : entier attendu.");
    }

    public static function text(stdClass $row, string $column): string
    {
        $value = self::nullableText($row, $column);

        if ($value === null) {
            throw new UnexpectedValueException("Colonne legacy « {$column} » : texte attendu, valeur absente.");
        }

        return $value;
    }

    public static function nullableText(stdClass $row, string $column): ?string
    {
        $value = $row->{$column} ?? null;

        if ($value === null || is_string($value)) {
            return $value;
        }

        if (is_int($value)) {
            return (string) $value;
        }

        throw new UnexpectedValueException("Colonne legacy « {$column} » : texte attendu.");
    }
}
