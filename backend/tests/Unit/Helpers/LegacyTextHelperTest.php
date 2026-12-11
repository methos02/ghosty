<?php

namespace Tests\Unit\Helpers;

use App\Helpers\LegacyTextHelper;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class LegacyTextHelperTest extends TestCase
{
    #[Test]
    public function compares_titles_whatever_the_case_spaces_and_apostrophe(): void
    {
        $this->assertSame(
            LegacyTextHelper::titleKey("Celui qu'il me faut"),
            LegacyTextHelper::titleKey(' celui qu&#039;il ME faut '),
        );
        $this->assertSame(
            LegacyTextHelper::titleKey("Celui qu'il me faut"),
            LegacyTextHelper::titleKey('Celui qu’il me faut'),
        );
    }

    #[Test]
    public function turns_html_paragraphs_into_text_paragraphs(): void
    {
        $text = LegacyTextHelper::plainText('<p>La nuit tombait.</p><p>Il <strong>courait</strong>.</p>');

        $this->assertSame("La nuit tombait.\n\nIl courait.", $text);
    }

    #[Test]
    public function turns_a_line_break_into_a_paragraph(): void
    {
        $this->assertSame("Première ligne\n\nSeconde ligne", LegacyTextHelper::plainText('Première ligne<br />Seconde ligne'));
    }

    #[Test]
    public function decodes_the_html_entities(): void
    {
        $this->assertSame('« Déjà » l’été & le froid', LegacyTextHelper::plainText('&laquo;&nbsp;D&eacute;j&agrave;&nbsp;&raquo; l&rsquo;&eacute;t&eacute; &amp; le froid'));
    }

    #[Test]
    public function keeps_an_escaped_tag_as_plain_text(): void
    {
        $this->assertSame('<script>alert(1)</script>', LegacyTextHelper::plainText('&lt;script&gt;alert(1)&lt;/script&gt;'));
    }

    #[Test]
    public function drops_the_empty_lines_and_surrounding_spaces(): void
    {
        $this->assertSame("Un\n\nDeux", LegacyTextHelper::plainText("  Un  \r\n\r\n\r\n<p></p>  Deux "));
    }
}
