<?php

namespace App\Newsletter;

use App\Config\PublicStorage;
use App\Http\Controllers\NewsletterArchiveController;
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

    /** Where the public archive puts its link back to the list, right after <body> */
    public const string ARCHIVE_NAV = '<!--archive-nav-->';

    /** The footer logo's place in the stored HTML: sending embeds the image, the preview inlines it */
    public const string BRAND_SYMBOL = '[[brand-symbol]]';

    /** Around the date line and the brand footer, which the public archive leaves out (its page has its own), and around the template's content */
    public const string META_START = '<!--meta-->';
    public const string META_END = '<!--/meta-->';
    public const string FOOTER_START = '<!--brand-footer-->';
    public const string FOOTER_END = '<!--/brand-footer-->';
    public const string CONTENT_START = '<!--content-->';
    public const string CONTENT_END = '<!--/content-->';

    /** Around the unsubscribe paragraph, which the public archive leaves out */
    public const string UNSUBSCRIBE_START = '<!--unsubscribe-->';
    public const string UNSUBSCRIBE_END = '<!--/unsubscribe-->';

    /**
     * The snapshot of a draft: the template values it uses now with the newsletter name as title, and copies of its
     * items, pictures as absolute APP_URL or bucket links. A sent edition keeps the title it was sent with after a rename.
     * @return array{template: array<string, string>, author: array{name: string|null, linkedin: string|null, picture: string|null}|null, items: array<int, array{url: string, title: string, description: string, feed_name: string, picture: string|null}>}
     */
    public static function snapshot(NewsletterEdition $edition): array
    {
        return [
            'template' => [...Newsletter::templateValues($edition), 'title' => Newsletter::name($edition->user)],
            'author' => NewsletterProfile::author($edition->user->newsletter, true),
            'items' => $edition->items()->get()->map(fn (NewsletterItem $item) => [
                'url' => $item->url,
                'title' => $item->title,
                'description' => $item->description,
                'feed_name' => $item->feed_name,
                'picture' => $item->thumbnail !== '' ? PublicStorage::bucketUrl($item->thumbnail) ?? MailUrl::to('storage/' . $item->thumbnail) : null,
            ])->all(),
        ];
    }

    /**
     * @param array{template: array<string, string>, items: array<int, array<string, string|null>>} $snapshot
     * @return array{html: string, text: string}
     */
    public function render(NewsletterEdition $edition, array $snapshot): array
    {
        $template = [...NewsletterTemplate::DEFAULT, 'title' => Newsletter::UNNAMED, ...$snapshot['template']];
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
            'author' => $snapshot['author'] ?? null,
            'header' => self::paragraphs($template['header']),
            'footer' => self::paragraphs($template['footer']),
            'items' => $items,
            'unsubscribeUrl' => self::UNSUBSCRIBE,
            'date' => now()->format('F j, Y'),
            'onlineUrl' => self::onlineUrl($edition),
        ];

        return [
            'html' => view('mail.newsletter', $data)->render(),
            'text' => view('mail.newsletter-text', $data)->render(),
        ];
    }

    /**
     * The address of the edition's public page while the newsletter's page is on and the edition is published, else null.
     */
    protected static function onlineUrl(NewsletterEdition $edition): ?string
    {
        $newsletter = $edition->user->newsletter;
        if ($newsletter === null || !$newsletter->archive_public || $newsletter->public_id === null || !$edition->published) {
            return null;
        }

        return NewsletterArchiveController::url($newsletter, $edition->number);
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
     * The preview's HTML: the unsubscribe link does nothing and says it is a placeholder, and the footer logo is inlined.
     */
    public static function placeholder(string $html): string
    {
        $symbol = 'data:image/png;base64,' . base64_encode((string) file_get_contents(self::symbolPath()));

        return str_replace(['>Unsubscribe<', self::UNSUBSCRIBE, self::BRAND_SYMBOL], ['>Unsubscribe (placeholder)<', '#', $symbol], $html);
    }

    /**
     * A stored edition's HTML for the public archive: without the unsubscribe paragraph, the date line and the brand footer, and with a bar that links back
     * to the list. Editions sent before the markers existed keep the paragraph with a link that leads nowhere, and
     * get the bar after <body>.
     */
    public static function public(string $html, string $archiveUrl): string
    {
        $bar = '<div style="padding: 12px 16px; background-color: #ffffff; border-bottom: 1px solid #e5e7eb; font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Helvetica, Arial, sans-serif; font-size: 14px;">'
            . '<a href="' . e($archiveUrl) . '" style="color: #374151; text-decoration: none;">&larr; All editions</a></div>';

        foreach ([[self::UNSUBSCRIBE_START, self::UNSUBSCRIBE_END], [self::META_START, self::META_END], [self::FOOTER_START, self::FOOTER_END]] as [$start, $end]) {
            $html = (string) preg_replace('/' . preg_quote($start, '/') . '.*?' . preg_quote($end, '/') . '/s', '', $html);
        }
        $html = str_replace([self::CONTENT_START, self::CONTENT_END], '', $html);
        $html = str_replace(self::UNSUBSCRIBE, '#', $html);

        if (str_contains($html, self::ARCHIVE_NAV)) {
            return str_replace(self::ARCHIVE_NAV, $bar, $html);
        }

        return (string) preg_replace_callback('/<body\b[^>]*>/i', fn (array $body) => $body[0] . $bar, $html, 1);
    }

    /**
     * The white brand symbol of the footer.
     */
    public static function symbolPath(): string
    {
        return resource_path('images/brand/mail/symbol-white.png');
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
