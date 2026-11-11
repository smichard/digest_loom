<?php

namespace App\Http\Controllers;

use App\Billing\Entitlements;
use App\Mail\MailUrl;
use App\Models\Newsletter;
use App\Models\NewsletterEdition;
use App\Models\NewsletterTemplate;
use App\Newsletter\NewsletterHeaderImage;
use App\Newsletter\NewsletterRenderer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * A newsletter's public page, found by its ID with the name as a decorative path segment: the overview with the
 * description and the list of its published sent editions, and each edition as sent, without the personal unsubscribe
 * link. Served without a session, so the responses carry no cookie and may be cached. Caches revalidate every time (an
 * ETag makes that a cheap 304), so hiding an edition or turning the page off takes effect at once.
 */
class NewsletterArchiveController extends Controller
{
    protected const string CACHE = 'public, no-cache';
    protected const int PER_PAGE = 50;
    protected const int DESCRIPTION_LENGTH = 160;

    /**
     * The address of a newsletter's page on APP_URL: /newsletter/<id>/<name>, with an optional edition at
     * /edition_<number>.
     */
    public static function url(Newsletter $newsletter, ?int $number = null): string
    {
        return MailUrl::to('newsletter/' . $newsletter->public_id . '/' . Newsletter::urlName($newsletter->name) . ($number !== null ? '/edition_' . $number : ''));
    }

    public function index(Request $request, string $id, ?string $name = null): Response|RedirectResponse
    {
        $newsletter = $this->resolve($id);
        if ($name !== Newsletter::urlName($newsletter->name)) {
            return $this->canonical($newsletter);
        }

        $editions = $this->published($newsletter)->orderByDesc('number')
            ->paginate(self::PER_PAGE, ['number', 'subject', 'sent_at']);
        $page = $editions->currentPage();
        abort_if($page > 1 && $editions->isEmpty(), 404);
        $overview = self::url($newsletter);

        return $this->revalidated($request, response()->view('newsletter.archive', [
            ...$this->layout($newsletter),
            'meta' => $this->meta($newsletter, $newsletter->name, $newsletter->introduction, $overview . ($page > 1 ? '?page=' . $page : ''), 'website'),
            'introduction' => self::paragraphs($newsletter->introduction),
            'editions' => $editions->getCollection()->map(fn (NewsletterEdition $edition) => [
                'number' => $edition->number,
                'subject' => $edition->subject,
                'sent_at' => $edition->sent_at,
                'url' => self::url($newsletter, $edition->number),
            ]),
            'newer' => $page > 1 ? $overview . ($page > 2 ? '?page=' . ($page - 1) : '') : null,
            'older' => $editions->hasMorePages() ? $overview . '?page=' . ($page + 1) : null,
        ]));
    }

    public function edition(Request $request, string $id, ?string $name, string $edition): Response|RedirectResponse
    {
        $number = (int) substr($edition, strlen('edition_'));
        $newsletter = $this->resolve($id);
        if ($name !== Newsletter::urlName($newsletter->name)) {
            return $this->canonical($newsletter, $number);
        }

        $published = $this->published($newsletter);
        $found = (clone $published)->where('number', $number)->first(['number', 'subject', 'free_text', 'snapshot', 'html', 'sent_at']);
        abort_if($found === null || $found->html === null, 404);
        $neighbour = fn (string $operator, string $direction) => (clone $published)->where('number', $operator, $number)->orderBy('number', $direction)->first(['number', 'subject']);
        $link = fn (?NewsletterEdition $other) => $other === null ? null : ['number' => $other->number, 'subject' => $other->subject, 'url' => self::url($newsletter, $other->number)];

        $overview = self::url($newsletter);
        $public = NewsletterRenderer::public((string) $found->html, $overview);
        $excerpt = trim((string) preg_replace('/\s+/u', ' ', $found->free_text));
        if ($excerpt === '') {
            $excerpt = (string) ($found->snapshot['items'][0]['title'] ?? '');
        }

        return $this->revalidated($request, response()->view('newsletter.edition', [
            ...$this->layout($newsletter),
            'meta' => $this->meta($newsletter, $found->subject, $excerpt, self::url($newsletter, $number), 'article'),
            'overview' => $overview,
            'sentAt' => $found->sent_at,
            'body' => preg_match('/<body\b[^>]*>(.*)<\/body>/is', $public, $body) === 1 ? $body[1] : $public,
            'previous' => $link($neighbour('<', 'desc')),
            'next' => $link($neighbour('>', 'asc')),
        ]));
    }

    /**
     * The newsletter's sent editions that are in the public archive.
     * @return Builder<NewsletterEdition>
     */
    protected function published(Newsletter $newsletter): Builder
    {
        return NewsletterEdition::query()->where('user_id', $newsletter->user_id)->where('status', NewsletterEdition::SENT)->where('published', true);
    }

    /**
     * What the layout needs of every page: the name, the header image and the banner colour, which is the accent of the
     * owner's first template.
     * @return array<string, mixed>
     */
    protected function layout(Newsletter $newsletter): array
    {
        return [
            'name' => $newsletter->name,
            'image' => NewsletterHeaderImage::sources($newsletter),
            'accent' => $newsletter->user->newsletterTemplates()->orderBy('position')->value('accent_color') ?? NewsletterTemplate::DEFAULT['accent_color'],
        ];
    }

    /**
     * The page's title, description (plain text cut to 160 characters), canonical address and share image, which is the
     * 1200 px header image when there is one.
     * @return array<string, string>
     */
    protected function meta(Newsletter $newsletter, string $title, string $text, string $canonical, string $type): array
    {
        $description = Str::limit(trim((string) preg_replace('/\s+/u', ' ', $text)), self::DESCRIPTION_LENGTH, '…', true);
        $image = NewsletterHeaderImage::sources($newsletter);

        return ['title' => $title, 'description' => $description, 'canonical' => $canonical, 'type' => $type] + ($image === null ? [] : ['image' => $image['src']]);
    }

    /**
     * The response with the cache header and an ETag of its content, or an empty 304 when the client's copy is still
     * the same.
     */
    protected function revalidated(Request $request, Response $response): Response
    {
        $response->header('Cache-Control', self::CACHE);
        $response->setEtag(hash('sha256', (string) $response->getContent()));
        $response->isNotModified($request);

        return $response;
    }

    /**
     * The newsletter with this ID while its archive is public, its account isn't suspended and its plan includes
     * newsletters. Anything else is 404, so a hidden archive reveals nothing, not even through a redirect.
     */
    protected function resolve(string $id): Newsletter
    {
        $newsletter = Newsletter::query()->with('user')->where('public_id', $id)->first();
        abort_if($newsletter === null, 404);
        abort_unless($newsletter->archive_public && !$newsletter->user->isSuspended() && Entitlements::for($newsletter->user)->has('newsletter'), 404);

        return $newsletter;
    }

    /**
     * A permanent redirect to the address with the newsletter's current name, keeping the edition number.
     */
    protected function canonical(Newsletter $newsletter, ?int $number = null): RedirectResponse
    {
        return redirect()->to(self::url($newsletter, $number), 301)->header('Cache-Control', self::CACHE);
    }

    /**
     * The introduction's paragraphs, split on blank lines like the edition's free text.
     * @return string[]
     */
    protected static function paragraphs(string $text): array
    {
        $parts = preg_split('/\R\s*\R/u', trim(str_replace("\r\n", "\n", $text))) ?: [];

        return array_values(array_filter(array_map('trim', $parts), fn (string $part) => $part !== ''));
    }
}
