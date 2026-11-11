<?php

namespace App\Newsletter;

use App\Config\PublicStorage;
use App\Mail\MailUrl;
use App\Models\NewsletterEdition;
use App\Models\NewsletterItem;
use App\Models\NewsletterTemplate;
use App\Posts\CustomLinks;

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

    /** Where the public archive puts its link back to the list, right after <body> */
    public const string ARCHIVE_NAV = '<!--archive-nav-->';

    /** Around the unsubscribe paragraph, which the public archive leaves out */
    public const string UNSUBSCRIBE_START = '<!--unsubscribe-->';
    public const string UNSUBSCRIBE_END = '<!--/unsubscribe-->';

    /**
     * The snapshot of a draft: the template values it uses now with the newsletter name as title, and copies of its
     * items, pictures as absolute APP_URL or bucket links. A sent edition keeps the title it was sent with after a rename.
     * @return array{template: array<string, string>, items: array<int, array{url: string, title: string, description: string, feed_name: string, picture: string|null, links: array<int, array<string, mixed>>}>}
     */
    public static function snapshot(NewsletterEdition $edition): array
    {
        $items = $edition->items()->get();
        // The owner's custom links for the edition's posts, in one query; sent editions keep them in their stored documents
        $linksByPost = app(CustomLinks::class)->mapForPosts($edition->user, $items->pluck('url')->all());

        return [
            'template' => [...Newsletter::templateValues($edition), 'title' => Newsletter::name($edition->user)],
            'items' => $items->map(fn (NewsletterItem $item) => [
                'url' => $item->url,
                'title' => $item->title,
                'description' => $item->description,
                'feed_name' => $item->feed_name,
                'picture' => $item->thumbnail !== '' ? PublicStorage::bucketUrl($item->thumbnail) ?? MailUrl::to('storage/' . $item->thumbnail) : null,
                'links' => $linksByPost[$item->url] ?? [],
            ])->all(),
        ];
    }

    /**
     * @param array{template: array<string, string>, items: array<int, array<string, mixed>>} $snapshot
     * @return array{html: string, text: string}
     */
    public function render(NewsletterEdition $edition, array $snapshot): array
    {
        $template = [...NewsletterTemplate::DEFAULT, 'title' => Newsletter::UNNAMED, ...$snapshot['template']];
        $items = array_map(fn (array $item) => [
            ...$item,
            // Stored links came from feeds and are http(s); anything else is shown without a link
            'url' => preg_match('#^https?://#i', (string) $item['url']) ? $item['url'] : null,
            // A snapshot from before custom links has none
            'links' => is_array($item['links'] ?? null) ? $item['links'] : [],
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
     * The preview's HTML: the unsubscribe link does nothing and says it is a placeholder.
     */
    public static function placeholder(string $html): string
    {
        return str_replace(['>Unsubscribe<', self::UNSUBSCRIBE], ['>Unsubscribe (placeholder)<', '#'], $html);
    }

    /**
     * A stored edition's HTML for the public archive: without the unsubscribe paragraph and with a bar that links back
     * to the list. Editions sent before the markers existed keep the paragraph with a link that leads nowhere, and
     * get the bar after <body>.
     */
    public static function public(string $html, string $archiveUrl): string
    {
        $bar = '<div style="padding: 12px 16px; background-color: #ffffff; border-bottom: 1px solid #e5e7eb; font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Helvetica, Arial, sans-serif; font-size: 14px;">'
            . '<a href="' . e($archiveUrl) . '" style="color: #374151; text-decoration: none;">&larr; All editions</a></div>';

        $quoted = preg_quote(self::UNSUBSCRIBE_START, '/') . '.*?' . preg_quote(self::UNSUBSCRIBE_END, '/');
        $html = (string) preg_replace('/' . $quoted . '/s', '', $html);
        $html = str_replace(self::UNSUBSCRIBE, '#', $html);

        if (str_contains($html, self::ARCHIVE_NAV)) {
            return str_replace(self::ARCHIVE_NAV, $bar, $html);
        }

        return (string) preg_replace_callback('/<body\b[^>]*>/i', fn (array $body) => $body[0] . $bar, $html, 1);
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
