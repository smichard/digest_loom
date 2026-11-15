<?php

namespace Tests\Unit;

use App\Markdown;
use PHPUnit\Framework\TestCase;

final class MarkdownTest extends TestCase
{
    public function test_bold_italic_and_a_link(): void
    {
        $html = Markdown::web('A **bold** and *italic* [link](https://example.com/article).');

        $this->assertStringContainsString('<strong class="font-bold">bold</strong>', $html);
        $this->assertStringContainsString('<em class="italic">italic</em>', $html);
        $this->assertStringContainsString('<a class="underline hover:no-underline" href="https://example.com/article" target="_blank" rel="noopener noreferrer">link</a>', $html);
    }

    public function test_a_list_a_quote_and_a_heading(): void
    {
        $html = Markdown::web("## Notes\n\n- one\n- two\n\n> quoted");

        $this->assertStringContainsString('<h2 class="mt-4 font-heading text-xl font-semibold">Notes</h2>', $html);
        $this->assertStringContainsString('<ul class="mt-3 list-disc pl-5">', $html);
        $this->assertStringContainsString('<li class="mt-1">one</li>', $html);
        $this->assertStringContainsString('<blockquote class="mt-3 border-l-2 border-line pl-3 text-muted">', $html);
    }

    public function test_raw_html_is_shown_as_text(): void
    {
        $html = Markdown::web('<script>alert(1)</script>');

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }

    public function test_an_unsafe_link_keeps_its_text_without_the_address(): void
    {
        $html = Markdown::web('[click](javascript:alert(1))');

        $this->assertStringContainsString('>click</a>', $html);
        $this->assertStringNotContainsString('javascript:', $html);
    }

    public function test_an_image_is_shown_as_its_alt_text(): void
    {
        $html = Markdown::web('![A chart](https://example.com/chart.png)');

        $this->assertStringContainsString('<span>A chart</span>', $html);
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringNotContainsString('chart.png', $html);
    }

    public function test_a_single_newline_is_a_line_break(): void
    {
        $this->assertStringContainsString("first<br>\nsecond", Markdown::web("first\nsecond"));
    }

    public function test_plain_text_is_unchanged(): void
    {
        $this->assertSame("<p class=\"mt-3\">Cloud news, weekly</p>\n", Markdown::web('Cloud news, weekly'));
    }

    public function test_the_mail_context_styles_every_tag_inline(): void
    {
        $html = Markdown::mail("A **bold** [link](https://example.com)\n\n- one", '#cc3300');

        $this->assertStringContainsString('<p style="margin: 0 0 12px;">', $html);
        $this->assertStringContainsString('<strong style="font-weight: bold;">bold</strong>', $html);
        $this->assertStringContainsString('style="color: #cc3300; text-decoration: underline;"', $html);
        $this->assertStringContainsString('<ul style="margin: 0 0 12px; padding-left: 20px;">', $html);
        $this->assertStringNotContainsString('class=', $html);
    }

    public function test_the_mail_context_falls_back_to_its_own_link_colour(): void
    {
        $this->assertStringContainsString('style="color: #167D80;', Markdown::mail('[link](https://example.com)'));
        $this->assertStringContainsString('style="color: #167D80;', Markdown::mail('[link](https://example.com)', 'not-a-colour'));
    }

    public function test_plain_returns_the_text_without_syntax(): void
    {
        $this->assertSame('Notes on the cloud and a link.', Markdown::plain("Notes on **the cloud**\n\nand a [link](https://example.com)."));
    }
}
