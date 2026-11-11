<?php

namespace App\Http\Controllers;

use App\Billing\Entitlements;
use App\Mail\MailUrl;
use App\Models\Newsletter;
use App\Models\NewsletterEdition;
use App\Newsletter\NewsletterRenderer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * A newsletter's public archive, found by its ID with the name as a decorative path segment: the list of its published sent editions and each of them as sent, without the
 * personal unsubscribe link. Served without a session, so the responses carry no cookie and may be cached. Caches
 * revalidate every time (an ETag makes that a cheap 304), so hiding an edition or turning the archive off takes
 * effect at once.
 */
class NewsletterArchiveController extends Controller
{
    protected const string CACHE = 'public, no-cache';

    /**
     * The archive URL of a newsletter on APP_URL: /newsletter/<id>/<name>, with an optional edition number.
     */
    public static function url(Newsletter $newsletter, ?int $number = null): string
    {
        return MailUrl::to('newsletter/' . $newsletter->public_id . '/' . Newsletter::urlName($newsletter->name) . ($number !== null ? '/' . $number : ''));
    }

    public function index(Request $request, string $id, ?string $name = null): Response|RedirectResponse
    {
        $newsletter = $this->resolve($id);
        if ($name !== Newsletter::urlName($newsletter->name)) {
            return $this->canonical($newsletter);
        }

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
                'url' => self::url($newsletter, $edition->number),
            ])->all(),
        ]));
    }

    public function edition(Request $request, string $id, ?string $name, int $number): Response|RedirectResponse
    {
        $newsletter = $this->resolve($id);
        if ($name !== Newsletter::urlName($newsletter->name)) {
            return $this->canonical($newsletter, $number);
        }

        $html = $newsletter->user->newsletterEditions()
            ->where('number', $number)->where('status', NewsletterEdition::SENT)->where('published', true)
            ->value('html');
        abort_if($html === null, 404);

        $public = NewsletterRenderer::public((string) $html, self::url($newsletter));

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
