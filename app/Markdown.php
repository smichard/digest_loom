<?php

namespace App;

use App\Markdown\ImageAsTextRenderer;
use App\Markdown\LinkRenderer;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\MarkdownConverter;

/**
 * The Markdown subset of the newsletter's prose fields: paragraphs, line breaks, bold, italic, links, lists, quotes,
 * inline code and headings. Raw HTML is shown as text, images as their alt text and links with an unsafe scheme are
 * refused, so a field can inject no markup and load no remote picture.
 *
 * The same converter renders both contexts: mail() adds inline styles, because mail clients ignore style sheets, and
 * web() adds the application's classes. plain() is the text without syntax, for a meta description.
 */
final class Markdown
{
    /** The longest field, so the preview endpoint's cap */
    public const int MAX_LENGTH = 5000;

    /** The link colour of the mail when the caller has no accent colour */
    protected const string MAIL_LINK = '#167D80';

    protected static ?MarkdownConverter $converter = null;

    public static function mail(string $text, ?string $accent = null): string
    {
        $colour = $accent !== null && preg_match('/^#[0-9a-f]{6}$/i', $accent) === 1 ? $accent : self::MAIL_LINK;

        return self::style(self::convert($text), [
            'p' => 'style="margin: 0 0 12px;"',
            'a' => 'style="color: ' . $colour . '; text-decoration: underline;"',
            'strong' => 'style="font-weight: bold;"',
            'em' => 'style="font-style: italic;"',
            'ul' => 'style="margin: 0 0 12px; padding-left: 20px;"',
            'ol' => 'style="margin: 0 0 12px; padding-left: 20px;"',
            'li' => 'style="margin: 0 0 4px;"',
            'blockquote' => 'style="margin: 0 0 12px; padding-left: 12px; border-left: 3px solid #e5e7eb; color: #6b7280;"',
            'code' => 'style="font-family: monospace; background-color: #f3f4f6; padding: 1px 4px; border-radius: 3px;"',
            'pre' => 'style="margin: 0 0 12px; padding: 12px; background-color: #f3f4f6; border-radius: 4px; overflow-x: auto; font-family: monospace; font-size: 14px;"',
            'h1' => 'style="margin: 0 0 8px; font-size: 22px; line-height: 1.3;"',
            'h2' => 'style="margin: 0 0 8px; font-size: 20px; line-height: 1.3;"',
            'h3' => 'style="margin: 0 0 8px; font-size: 18px; line-height: 1.3;"',
            'h4' => 'style="margin: 0 0 8px; font-size: 16px; line-height: 1.3;"',
            'h5' => 'style="margin: 0 0 8px; font-size: 15px; line-height: 1.3;"',
            'h6' => 'style="margin: 0 0 8px; font-size: 14px; line-height: 1.3;"',
            'hr' => 'style="margin: 16px 0; border: 0; border-top: 1px solid #e5e7eb;"',
        ]);
    }

    public static function web(string $text): string
    {
        return self::style(self::convert($text), [
            'p' => 'class="mt-3"',
            'a' => 'class="underline hover:no-underline"',
            'strong' => 'class="font-bold"',
            'em' => 'class="italic"',
            'ul' => 'class="mt-3 list-disc pl-5"',
            'ol' => 'class="mt-3 list-decimal pl-5"',
            'li' => 'class="mt-1"',
            'blockquote' => 'class="mt-3 border-l-2 border-line pl-3 text-muted"',
            'code' => 'class="rounded-sm bg-hover px-1"',
            'pre' => 'class="mt-3 overflow-x-auto rounded-sm bg-hover p-3 text-sm"',
            'h1' => 'class="mt-4 font-heading text-xl font-semibold"',
            'h2' => 'class="mt-4 font-heading text-xl font-semibold"',
            'h3' => 'class="mt-4 font-heading text-lg font-semibold"',
            'h4' => 'class="mt-4 font-heading text-base font-semibold"',
            'h5' => 'class="mt-4 font-heading text-base font-semibold"',
            'h6' => 'class="mt-4 font-heading text-base font-semibold"',
            'hr' => 'class="mt-4 border-line"',
        ]);
    }

    /**
     * The text without its Markdown syntax, on one line: for a meta description.
     */
    public static function plain(string $text): string
    {
        $html = (string) preg_replace('#<(?:br|/p|/li|/h[1-6]|/blockquote|/pre|/ul|/ol)\b[^>]*>#i', ' ', self::web($text));
        $plain = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $plain));
    }

    protected static function convert(string $text): string
    {
        return self::converter()->convert($text)->getContent();
    }

    protected static function converter(): MarkdownConverter
    {
        if (self::$converter !== null) {
            return self::$converter;
        }

        $environment = new Environment([
            // Raw HTML is shown as text rather than interpreted or dropped
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 20,
            // The fields keep their line breaks, as they did as plain text
            'renderer' => ['soft_break' => "<br>\n"],
        ]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addRenderer(Image::class, new ImageAsTextRenderer());
        $environment->addRenderer(Link::class, new LinkRenderer());

        return self::$converter = new MarkdownConverter($environment);
    }

    /**
     * Put the context's attributes on every rendered tag. The converter emits no attributes of its own but the link's,
     * so the attributes go right after the tag name.
     * @param array<string, string> $attributes
     */
    protected static function style(string $html, array $attributes): string
    {
        foreach ($attributes as $tag => $value) {
            $html = (string) preg_replace('/<' . $tag . '(?=[\s>])/', '<' . $tag . ' ' . $value, $html);
        }

        return $html;
    }
}
