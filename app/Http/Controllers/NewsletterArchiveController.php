<?php

namespace App\Http\Controllers;

use App\Billing\Entitlements;
use App\Mail\MailUrl;
use App\Models\Newsletter;
use App\Models\NewsletterEdition;
use App\Models\NewsletterHandle;
use App\Newsletter\NewsletterRenderer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * A newsletter's public archive: the list of its published sent editions and each of them as sent, without the
 * personal unsubscribe link. Served without a session, so the responses carry no cookie and may be cached. Caches
 * revalidate every time (an ETag makes that a cheap 304), so hiding an edition or turning the archive off takes
 * effect at once.
 */
class NewsletterArchiveController extends Controller
{
    protected const string CACHE = 'public, no-cache';

    /**
     * The archive URL of a handle on APP_URL, with an optional edition number.
     */
    public static function url(string $handle, ?int $number = null): string
    {
        return MailUrl::to('n/' . $handle . ($number !== null ? '/' . $number : ''));
    }

    public function index(Request $request, string $handle): Response|RedirectResponse
    {
        $newsletter = $this->resolve($handle);
        if ($newsletter instanceof RedirectResponse) {
            return $newsletter;
        }

        $current = (string) $newsletter->currentHandle?->handle;
        $editions = $newsletter->user->newsletterEditions()
            ->where('status', NewsletterEdition::SENT)->where('published', true)
            ->orderByDesc('number')->get(['number', 'subject', 'sent_at']);

        return $this->revalidated($request, response()->view('newsletter.archive', [
            'name' => $newsletter->name,
            'introduction' => self::paragraphs($newsletter->introduction),
            'editions' => $editions->map(fn (NewsletterEdition $edition) => [
                'number' => $edition->number,
                'subject' => $edition->subject,
                'sent_at' => $edition->sent_at,
                'url' => self::url($current, $edition->number),
            ])->all(),
        ]));
    }

    public function edition(Request $request, string $handle, int $number): Response|RedirectResponse
    {
        $newsletter = $this->resolve($handle, '/' . $number);
        if ($newsletter instanceof RedirectResponse) {
            return $newsletter;
        }

        $html = $newsletter->user->newsletterEditions()
            ->where('number', $number)->where('status', NewsletterEdition::SENT)->where('published', true)
            ->value('html');
        abort_if($html === null, 404);

        $public = NewsletterRenderer::public((string) $html, self::url((string) $newsletter->currentHandle?->handle));

        return $this->revalidated($request, response($public)->header('Content-Type', 'text/html; charset=UTF-8'));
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
     * The newsletter of a current handle while its archive is public, its account isn't suspended and its plan
     * includes newsletters, or a
     * permanent redirect from a handle it retired within the last 90 days. Anything else is 404.
     */
    protected function resolve(string $handle, string $suffix = ''): Newsletter|RedirectResponse
    {
        $row = NewsletterHandle::query()->with('newsletter.user')->where('handle', $handle)->first();
        abort_if($row === null, 404);
        $newsletter = $row->newsletter;
        abort_unless($newsletter->archive_public && !$newsletter->user->isSuspended() && Entitlements::for($newsletter->user)->has('newsletter'), 404);

        if ($row->retired_at === null) {
            return $newsletter;
        }
        $current = $newsletter->currentHandle;
        abort_if($current === null || $row->retired_at->lt(now()->subDays(NewsletterHandle::RESERVED_DAYS)), 404);

        return redirect()->to(self::url($current->handle) . $suffix, 301)->header('Cache-Control', self::CACHE);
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
