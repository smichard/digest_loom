<?php

namespace App\Newsletter;

use App\Config\PublicStorage;
use App\Markdown;
use App\Http\Controllers\NewsletterArchiveController;
use App\Mail\MailUrl;
use App\Models\NewsletterEdition;
use App\Models\NewsletterItem;

/**
 * Renders an edition's HTML and plain-text documents from a snapshot of the newsletter's design and the edition's
 * items. The documents show the design's blocks in its order, leaving out blocks without content. All user input is
 * escaped by the views; the HTML uses a table layout with inline styles only, as mail clients need.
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

    /** Around the date line and the brand footer, which the public archive leaves out (its page has its own), and around the design's content */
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
     * The snapshot of a draft: the newsletter's design now with the newsletter name as title and the edition's header
     * image's address and secondary text, and copies of its items, pictures as absolute APP_URL or bucket links. A sent edition keeps the title,
     * design and image it was sent with.
     * @return array{design: array<string, mixed>, author: array{name: string|null, linkedin: string|null, picture: string|null}|null, items: array<int, array{url: string, title: string, description: string, feed_name: string, picture: string|null}>}
     */
    public static function snapshot(NewsletterEdition $edition): array
    {
        $newsletter = $edition->user->newsletter;
        $image = NewsletterHeaderImage::sources($edition);

        return [
            'design' => [
                ...NewsletterDesign::of($newsletter),
                'title' => Newsletter::name($edition->user),
                'closing' => (string) $edition->secondary_text,
                'image' => $image === null ? null : ['src' => $image['src'], 'width' => $image['width'], 'height' => $image['height']],
            ],
            'author' => NewsletterProfile::author($edition->user, true),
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
     * @param array{design?: array<string, mixed>, template?: array<string, string>, author?: array<string, string|null>|null, items: array<int, array<string, string|null>>} $snapshot
     * @return array{html: string, text: string}
     */
    public function render(NewsletterEdition $edition, array $snapshot): array
    {
        $design = self::design($snapshot);
        $items = array_map(fn (array $item) => [
            ...$item,
            // Stored links came from feeds and are http(s); anything else is shown without a link
            'url' => preg_match('#^https?://#i', (string) $item['url']) ? $item['url'] : null,
        ], $snapshot['items']);
        $image = is_array($design['image']) && preg_match('#^https?://#i', (string) ($design['image']['src'] ?? '')) ? $design['image'] : null;
        // A colour that isn't #rrggbb never reaches a style attribute
        $accent = preg_match('/^#[0-9a-f]{6}$/i', (string) $design['accent']) ? $design['accent'] : NewsletterDesign::DEFAULT['accent'];
        $data = [
            'subject' => $edition->subject,
            'title' => (string) $design['title'],
            'accent' => $accent,
            'layout' => in_array($design['template'], NewsletterDesign::TEMPLATES, true) ? $design['template'] : NewsletterDesign::LIST,
            'image' => $image,
            // The text part keeps the source, the HTML part the rendered Markdown
            'paragraphs' => self::paragraphs($edition->free_text),
            'bodyHtml' => Markdown::mail($edition->free_text, $accent),
            'author' => $snapshot['author'] ?? null,
            'tagline' => self::paragraphs((string) $design['tagline']),
            'taglineHtml' => Markdown::mail((string) $design['tagline'], $accent),
            'closing' => self::paragraphs((string) $design['closing']),
            'closingHtml' => Markdown::mail((string) $design['closing'], $accent),
            'footer' => self::paragraphs((string) $design['footer']),
            'footerHtml' => Markdown::mail((string) $design['footer'], $accent),
            'items' => $items,
            'unsubscribeUrl' => self::UNSUBSCRIBE,
            'date' => now()->format('F j, Y'),
            'onlineUrl' => self::onlineUrl($edition),
        ];
        // The blocks in their order, without those that have nothing to show
        $data['blocks'] = array_values(array_filter(is_array($design['blocks']) ? $design['blocks'] : NewsletterDesign::DEFAULT['blocks'], fn (mixed $block) => match ($block) {
            NewsletterDesign::HEADER_IMAGE => $image !== null,
            NewsletterDesign::BODY => $data['paragraphs'] !== [],
            NewsletterDesign::CLOSING => $data['closing'] !== [],
            NewsletterDesign::FOOTER => $data['footer'] !== [],
            NewsletterDesign::TITLE, NewsletterDesign::LINKS => true,
            default => false,
        }));

        return [
            'html' => view('mail.newsletter', $data)->render(),
            'text' => view('mail.newsletter-text', $data)->render(),
        ];
    }

    /**
     * A snapshot's design with defaults for what it lacks. Snapshots stored before designs existed hold template values
     * instead: their layout, header text (now the tagline), footer and accent colour, with the blocks of those days.
     * @param array{design?: array<string, mixed>, template?: array<string, string>} $snapshot
     * @return array<string, mixed>
     */
    protected static function design(array $snapshot): array
    {
        $defaults = [...NewsletterDesign::DEFAULT, 'title' => Newsletter::UNNAMED, 'image' => null, 'closing' => ''];
        if (isset($snapshot['design'])) {
            return [...$defaults, ...$snapshot['design']];
        }
        $template = $snapshot['template'] ?? [];

        return [
            ...$defaults,
            'template' => ($template['layout'] ?? null) === NewsletterDesign::CARDS ? NewsletterDesign::CARDS : NewsletterDesign::LIST,
            'tagline' => $template['header'] ?? '',
            'footer' => $template['footer'] ?? '',
            'accent' => $template['accent_color'] ?? $defaults['accent'],
            'title' => $template['title'] ?? $defaults['title'],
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
