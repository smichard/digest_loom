<?php

namespace App\Http\Controllers;

use App\Billing\Entitlements;
use App\Mail\MailUrl;
use App\Models\Newsletter;
use App\Models\NewsletterEdition;
use App\Newsletter\NewsletterHeaderImage;
use App\Newsletter\NewsletterProfile;
use App\Newsletter\NewsletterRecipients;
use App\Newsletter\NewsletterRenderer;
use App\Newsletter\NewsletterSignupToken;
use App\Newsletter\Newsletters;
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
    protected const string SIGNUP_DONE = 'Please check your inbox to confirm your subscription.';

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

        $token = NewsletterSignupToken::make($newsletter);
        $source = self::signupSource($request->query('from'));

        return $this->revalidated($request, $this->overview($request, $newsletter, ['token' => $token, 'source' => $source]), $token);
    }

    /**
     * A visitor's sign-up. The page answers itself, so the typed address can be kept: 200 with the success message
     * (also for a bot, which learns nothing), 422 for a refused address or form, never a redirect, never cached.
     */
    public function signUp(Request $request, string $id, NewsletterRecipients $recipients): Response
    {
        $newsletter = $this->resolve($id);
        $email = is_string($request->input('email')) ? $request->input('email') : '';
        $source = self::signupSource($request->input('source'));
        $check = NewsletterSignupToken::check($newsletter, $request->input('token'));

        // A bot that fills the hidden field, or posts at once, is told it worked and nothing happens
        if ((string) $request->input('website', '') !== '' || $check === NewsletterSignupToken::TOO_FAST) {
            return $this->signupAnswer($request, $newsletter, 200, self::SIGNUP_DONE, '', $source);
        }
        if ($check !== NewsletterSignupToken::OK) {
            return $this->signupAnswer($request, $newsletter, 422, 'This form has expired, please try again.', $email, $source);
        }

        $result = $recipients->signUp($newsletter, $email, $source);

        return match ($result) {
            NewsletterRecipients::SIGNED_UP => $this->signupAnswer($request, $newsletter, 200, self::SIGNUP_DONE, '', $source),
            NewsletterRecipients::INVALID => $this->signupAnswer($request, $newsletter, 422, 'Please enter a valid email address.', $email, $source),
            default => $this->signupAnswer($request, $newsletter, 422, 'This newsletter can\'t accept sign-ups right now.', $email, $source),
        };
    }

    /**
     * The answer of a sign-up that was rate limited: the page with a message, status 429.
     */
    public function throttled(Request $request): Response
    {
        $newsletter = $this->resolve((string) $request->route('id'));
        $email = is_string($request->input('email')) ? $request->input('email') : '';

        return $this->signupAnswer($request, $newsletter, 429, 'Too many attempts, please try again later.', $email, self::signupSource($request->input('source')));
    }

    protected function signupAnswer(Request $request, Newsletter $newsletter, int $status, string $message, string $email, string $source): Response
    {
        $response = $this->overview($request, $newsletter, [
            'token' => NewsletterSignupToken::make($newsletter),
            'source' => $source,
            'message' => $message,
            'success' => $status === 200,
            'email' => $email,
        ]);

        return $response->setStatusCode($status)->header('Cache-Control', 'no-store');
    }

    /**
     * 'edition_<n>' when the sign-up came through an edition's teaser, otherwise 'overview'.
     */
    protected static function signupSource(mixed $value): string
    {
        return is_string($value) && preg_match('/^edition_[1-9][0-9]{0,8}$/', $value) === 1 ? $value : 'overview';
    }

    /**
     * The overview page of a newsletter whose page is on, with the sign-up form's state.
     * @param array<string, mixed> $signup
     */
    protected function overview(Request $request, Newsletter $newsletter, array $signup): Response
    {
        $editions = $this->published($newsletter)->orderByDesc('number')
            ->paginate(self::PER_PAGE, ['number', 'subject', 'sent_at', 'snapshot']);
        $page = $editions->currentPage();
        abort_if($page > 1 && $editions->isEmpty(), 404);
        $overview = self::url($newsletter);

        return response()->view('newsletter.archive', [
            ...$this->layout($newsletter),
            'meta' => $this->meta($newsletter, $newsletter->name, $newsletter->introduction, $overview . ($page > 1 ? '?page=' . $page : ''), 'website'),
            'introduction' => self::paragraphs($newsletter->introduction),
            'author' => NewsletterProfile::author($newsletter->user),
            'editions' => $editions->getCollection()->map(fn (NewsletterEdition $edition) => [
                'number' => $edition->number,
                'subject' => $edition->subject,
                'sent_at' => $edition->sent_at,
                'url' => self::url($newsletter, $edition->number),
                'picture' => self::picture($edition),
            ]),
            'gallery' => $newsletter->archive_layout === Newsletter::LAYOUT_GALLERY,
            'newer' => $page > 1 ? $overview . ($page > 2 ? '?page=' . ($page - 1) : '') : null,
            'older' => $editions->hasMorePages() ? $overview . '?page=' . ($page + 1) : null,
            'signup' => $signup + ['message' => null, 'success' => false, 'email' => ''],
            'overview' => $overview,
            'privacyUrl' => Newsletters::privacyUrl(),
        ]);
    }

    /**
     * A gallery card's image: the first link picture of the sent edition, or null for the placeholder.
     */
    protected static function picture(NewsletterEdition $edition): ?string
    {
        foreach ($edition->snapshot['items'] ?? [] as $item) {
            if (is_string($item['picture'] ?? null) && $item['picture'] !== '') {
                return $item['picture'];
            }
        }

        return null;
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
            'image' => null,
            'meta' => $this->meta($newsletter, $found->subject, $excerpt, self::url($newsletter, $number), 'article'),
            'overview' => $overview,
            'number' => $number,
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
     * What the layout needs of every page: the name and the header image, which an edition page leaves out of the layout
     * (it always has the brand header; the image stays its share image).
     * @return array<string, mixed>
     */
    protected function layout(Newsletter $newsletter): array
    {
        return [
            'name' => $newsletter->name,
            'image' => NewsletterHeaderImage::sources($newsletter),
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
     * the same. A part of the content that differs on every request, like the sign-up form's token, is left out of the
     * ETag, so it doesn't stop revalidation.
     */
    protected function revalidated(Request $request, Response $response, ?string $volatile = null): Response
    {
        $response->header('Cache-Control', self::CACHE);
        $response->setEtag(hash('sha256', $volatile === null ? (string) $response->getContent() : str_replace($volatile, '', (string) $response->getContent())));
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
