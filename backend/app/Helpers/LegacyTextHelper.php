<?php

namespace App\Helpers;

/**
 * @see memory-bank/decisions/ADR-21-import-des-donnees-legacy.md
 */
final class LegacyTextHelper
{
    private const LINE_BREAK_TAGS = '#<br\s*/?>#i';

    private const BLOCK_END_TAGS = '#</(p|div|h[1-6]|li|blockquote)\s*>#i';

    public static function titleKey(string $title): string
    {
        $decoded = html_entity_decode($title, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return mb_strtolower(trim(str_replace("\u{2019}", "'", $decoded)));
    }

    public static function plainText(string $html): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $html);
        $text = (string) preg_replace(self::LINE_BREAK_TAGS, "\n", $text);
        $text = (string) preg_replace(self::BLOCK_END_TAGS, "\n\n", $text);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace("\u{00A0}", ' ', $text);

        $paragraphs = array_filter(
            array_map('trim', explode("\n", $text)),
            fn (string $paragraph): bool => $paragraph !== ''
        );

        return implode("\n\n", $paragraphs);
    }
}
