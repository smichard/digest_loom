<?php

namespace App\Newsletter;

use App\Mail\MailUrl;
use App\Models\NewsletterEdition;
use App\Models\NewsletterItem;
use App\Models\NewsletterTemplate;

/**
 * Renders an edition's HTML and plain-text documents from a snapshot of its template values and items. All user
 * input is escaped by the views; the HTML uses a table layout with inline styles only, as mail clients need.
 *
 * The unsubscribe link is the UNSUBSCRIBE marker: sending stores the documents with it and puts each recipient's
 * own link in its place, the preview replaces it with a placeholder.
 */
class NewsletterRenderer
{
    public const string UNSUBSCRIBE = '[[newsletter-unsubscribe]]';

    /**
     * The snapshot of a draft: the template values it uses now and copies of its items, pictures as absolute
     * APP_URL links.
     * @return array{template: array<string, string>, items: array<int, array{url: string, title: string, description: string, feed_name: string, picture: string|null}>}
     */
    public static function snapshot(NewsletterEdition $edition): array
    {
        return [
            'template' => Newsletter::templateValues($edition),
            'items' => $edition->items()->get()->map(fn (NewsletterItem $item) => [
                'url' => $item->url,
                'title' => $item->title,
                'description' => $item->description,
                'feed_name' => $item->feed_name,
                'picture' => $item->thumbnail !== '' ? MailUrl::to('storage/' . $item->thumbnail) : null,
            ])->all(),
        ];
    }

    /**
     * @param array{template: array<string, string>, items: array<int, array<string, string|null>>} $snapshot
     * @return array{html: string, text: string}
     */
    public function render(NewsletterEdition $edition, array $snapshot): array
    {
        $template = [...NewsletterTemplate::DEFAULT, ...$snapshot['template']];
        $items = array_map(fn (array $item) => [
            ...$item,
            // Stored links came from feeds and are http(s); anything else is shown without a link
            'url' => preg_match('#^https?://#i', (string) $item['url']) ? $item['url'] : null,
        ], $snapshot['items']);
        $data = [
            'subject' => $edition->subject,
            'template' => $template,
            // A colour that isn't #rrggbb never reaches a style attribute
            'accent' => preg_match('/^#[0-9a-f]{6}$/i', $template['accent_color']) ? $template['accent_color'] : NewsletterTemplate::DEFAULT['accent_color'],
            'cards' => $template['layout'] === NewsletterTemplate::CARDS,
            'paragraphs' => self::paragraphs($edition->free_text),
            'header' => self::paragraphs($template['header']),
            'footer' => self::paragraphs($template['footer']),
            'items' => $items,
            'unsubscribeUrl' => self::UNSUBSCRIBE,
        ];

        return [
            'html' => view('mail.newsletter', $data)->render(),
            'text' => view('mail.newsletter-text', $data)->render(),
        ];
    }

    /**
     * Put a recipient's unsubscribe link into stored documents.
     * @return array{html: string, text: string}
     */
    public static function personalize(string $html, string $text, string $unsubscribeUrl): array
    {
        return [
            'html' => str_replace(self::UNSUBSCRIBE, e($unsubscribeUrl), $html),
            'text' => str_replace(self::UNSUBSCRIBE, $unsubscribeUrl, $text),
        ];
    }

    /**
     * The preview's documents: the unsubscribe link does nothing and says it is a placeholder.
     * @return array{html: string, text: string}
     */
    public static function placeholder(string $html, string $text): array
    {
        return [
            'html' => str_replace(['>Unsubscribe<', self::UNSUBSCRIBE], ['>Unsubscribe (placeholder)<', '#'], $html),
            'text' => str_replace(self::UNSUBSCRIBE, '(placeholder)', $text),
        ];
    }

    /**
     * Paragraphs split on blank lines, trimmed, without empty ones.
     * @return string[]
     */
    protected static function paragraphs(string $text): array
    {
        $parts = preg_split('/\R\s*\R/u', trim(str_replace("\r\n", "\n", $text))) ?: [];

        return array_values(array_filter(array_map('trim', $parts), fn (string $part) => $part !== ''));
    }
}
