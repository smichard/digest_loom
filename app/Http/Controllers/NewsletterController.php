<?php

namespace App\Http\Controllers;

use App\Jobs\SendNewsletterMessageJob;
use App\Limits\Quota;
use App\Markdown;
use App\Models\NewsletterDelivery;
use App\Models\NewsletterEdition;
use App\Models\NewsletterItem;
use App\Models\NewsletterRecipient;
use App\Models\SharedPost;
use App\Models\User;
use App\Newsletter\Newsletter;
use App\Newsletter\NewsletterDesign;
use App\Newsletter\NewsletterHeaderImage;
use App\Newsletter\NewsletterRenderer;
use App\Newsletter\NewsletterTextEnhancer;
use App\Share\ShareTextException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * The newsletter page: the current edition with its subject, free text and links, and the sent editions.
 * Every change applies to the signed-in user's draft only, so a sent edition is never written.
 */
class NewsletterController extends Controller
{
    public const string ONLY_SHARE_LIST = 'Only share list posts can be added to the newsletter.';
    public const string ALREADY_SENT = 'This edition was sent and can no longer be changed.';
    public const string SENT_ALREADY = 'Already sent.';
    public const string NO_NAME = 'Choose a newsletter name first, in Settings → Newsletter.';

    public function index()
    {
        $user = $this->currentUser();
        $newsletter = $user->newsletter;
        $edition = Newsletter::current($user);

        return Inertia::render('Newsletter', [
            'edition' => [
                'number' => $edition->number,
                'subject' => $edition->subject,
                'free_text' => $edition->free_text,
                'secondary_text' => (string) $edition->secondary_text,
                'image' => NewsletterHeaderImage::sources($edition)['src'] ?? null,
                'items' => $edition->items->map(fn (NewsletterItem $item) => [
                    'url' => $item->url,
                    'title' => $item->title,
                    'description' => $item->description,
                    'feed_name' => $item->feed_name,
                    'thumbnail' => $item->thumbnail,
                ])->all(),
            ],
            'image_limits' => ['max_bytes' => NewsletterHeaderImage::MAX_BYTES, 'min_width' => NewsletterHeaderImage::MIN_WIDTH],
            // Whether the design shows the header image, which the page then lets the owner set
            'image_shown' => in_array(NewsletterDesign::HEADER_IMAGE, NewsletterDesign::of($newsletter)['blocks'], true),
            // Whether the design shows the secondary text, which the page then lets the owner write
            'secondary_shown' => in_array(NewsletterDesign::CLOSING, NewsletterDesign::of($newsletter)['blocks'], true),
            'secondary_max' => NewsletterDesign::MAX_TEXT,
            // Whether the design shows the free text, which the page notes when it doesn't
            'body_shown' => in_array(NewsletterDesign::BODY, NewsletterDesign::of($newsletter)['blocks'], true),
            'past' => $this->pastEditions($user),
            // Publish and Hide are offered only while the archive is public
            'archive_public' => (bool) $newsletter?->archive_public,
            // The public page's address while it is on, which is when the newsletter page links to it
            'public_url' => $newsletter !== null && $newsletter->archive_public && $newsletter->public_id !== null
                ? NewsletterArchiveController::url($newsletter)
                : null,
            'send' => [
                'named' => $user->newsletter()->exists(),
                'recipients' => $user->newsletterRecipients()->where('status', NewsletterRecipient::CONFIRMED)->count(),
                'email_verified' => $user->email !== null && $user->email_verified_at !== null,
            ],
        ]);
    }

    /**
     * Save the subject, free text and, when sent, secondary text of the current edition. The edition's number comes with the request,
     * so a page that still shows an edition sent meanwhile can't write into the next one.
     */
    public function update(Request $request): Response
    {
        $user = $this->currentUser();
        $data = $request->validate([
            'number' => ['required', 'integer'],
            'subject' => ['required', 'string', 'max:200'],
            'free_text' => ['nullable', 'string', 'max:' . NewsletterEdition::MAX_FREE_TEXT],
            'secondary_text' => ['sometimes', 'nullable', 'string', 'max:' . NewsletterDesign::MAX_TEXT],
        ], [
            'secondary_text.max' => 'The secondary text can have at most ' . NewsletterDesign::MAX_TEXT . ' characters.',
        ]);

        $this->saveDraft($user, $data['number'], [
            'subject' => $data['subject'],
            'free_text' => $data['free_text'] ?? '',
            // Only when sent: the field is shown only while its block is on, and the kept text stays otherwise
            ...(array_key_exists('secondary_text', $data) ? ['secondary_text' => $data['secondary_text'] ?? ''] : []),
        ]);

        return response()->noContent();
    }

    /**
     * Replace the header image of the draft edition named by the request's number, which a sent edition refuses.
     * Answers with the address of the largest stored file. The newsletter must exist.
     */
    public function storeImage(Request $request, NewsletterHeaderImage $images): JsonResponse
    {
        $data = $request->validate(['number' => ['required', 'integer'], 'image' => ['required', 'file']]);
        $edition = $this->draft($this->currentUser(), $data['number']);

        $refused = $images->store($edition, (string) file_get_contents($data['image']->getRealPath()));
        if ($refused !== null) {
            throw ValidationException::withMessages(['image' => $refused]);
        }

        return response()->json(['image' => NewsletterHeaderImage::sources($edition)['src'] ?? null]);
    }

    /**
     * Remove the header image of the draft edition named by the request's number. Files a sent edition shows stay.
     */
    public function destroyImage(Request $request, NewsletterHeaderImage $images): JsonResponse
    {
        $data = $request->validate(['number' => ['required', 'integer']]);
        $images->remove($this->draft($this->currentUser(), $data['number']));

        return response()->json(['image' => null]);
    }

    /**
     * Send the current edition to the confirmed recipients. The guarded update freezes it once: a second request
     * (a double click) finds no draft and changes nothing. The snapshot and the documents are stored with the
     * freeze, one delivery per confirmed recipient is inserted, and the jobs are queued after the commit.
     */
    public function send(Request $request, NewsletterRenderer $renderer): JsonResponse
    {
        $user = $this->currentUser();
        $number = (int) $request->validate(['edition_number' => ['required', 'integer']])['edition_number'];
        $edition = $user->newsletterEditions()->where('number', $number)->first();
        abort_if($edition === null, 404);
        if ($edition->status !== NewsletterEdition::DRAFT) {
            return response()->json(['message' => self::SENT_ALREADY], 409);
        }

        $missing = match (true) {
            $user->newsletter()->doesntExist() => self::NO_NAME,
            $edition->items()->doesntExist() => 'Add at least one link before sending.',
            $user->newsletterRecipients()->where('status', NewsletterRecipient::CONFIRMED)->doesntExist() => 'You have no confirmed recipient yet.',
            $user->email === null || $user->email_verified_at === null => 'Add and confirm an email address in Account before sending.',
            default => null,
        };
        if ($missing !== null) {
            throw ValidationException::withMessages(['edition_number' => $missing]);
        }

        $snapshot = NewsletterRenderer::snapshot($edition);
        $documents = $renderer->render($edition, $snapshot);

        $deliveryIds = DB::transaction(function () use ($edition, $user, $snapshot, $documents): ?array {
            $frozen = NewsletterEdition::query()->whereKey($edition->id)->where('status', NewsletterEdition::DRAFT)->update([
                'status' => NewsletterEdition::SENT,
                'sent_at' => now(),
                'snapshot' => json_encode($snapshot),
                'html' => $documents['html'],
                'text' => $documents['text'],
            ]);
            if ($frozen === 0) {
                return null;
            }

            $now = now();
            DB::table('newsletter_deliveries')->insertUsing(
                ['edition_id', 'recipient_id', 'email', 'status', 'created_at', 'updated_at'],
                $user->newsletterRecipients()->getQuery()->toBase()
                    ->where('status', NewsletterRecipient::CONFIRMED)
                    ->selectRaw('?, id, email, ?, ?, ?', [$edition->id, NewsletterDelivery::PENDING, $now, $now]),
            );

            return $edition->deliveries()->pluck('id')->all();
        });
        if ($deliveryIds === null) {
            return response()->json(['message' => self::SENT_ALREADY], 409);
        }

        foreach ($deliveryIds as $id) {
            SendNewsletterMessageJob::dispatch($id);
        }

        return response()->json(['number' => $edition->number, 'recipients' => count($deliveryIds)]);
    }

    /**
     * Publish a sent edition in the public archive, or hide it from there. Nothing else about the edition changes.
     */
    public function publish(Request $request, int $number): Response
    {
        $published = (bool) $request->validate(['published' => ['required', 'boolean']])['published'];
        $updated = $this->currentUser()->newsletterEditions()
            ->where('number', $number)->where('status', NewsletterEdition::SENT)
            ->update(['published' => $published]);
        abort_if($updated === 0, 404);

        return response()->noContent();
    }

    /**
     * The current edition as recipients will get it, rendered live from the design and its items, with a placeholder
     * unsubscribe link. A plain document, not an Inertia page.
     */
    public function preview(NewsletterRenderer $renderer): Response
    {
        $edition = Newsletter::current($this->currentUser());
        $documents = $renderer->render($edition, NewsletterRenderer::snapshot($edition));

        return self::document(NewsletterRenderer::placeholder($documents['html']));
    }

    public static function document(string $html): Response
    {
        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Cache-Control' => 'no-store, private',
            'X-Robots-Tag' => 'noindex',
        ]);
    }

    /**
     * A sent edition: its frozen content and how far its delivery has come. A message stuck at sending for over
     * an hour belongs to a crashed attempt and is never sent again, so it counts as failed.
     */
    public function edition(int $number)
    {
        $edition = $this->sentEdition($number);
        $stuckBefore = now()->subHour();
        $deliveries = $edition->deliveries()->get(['status', 'updated_at']);
        $count = fn (callable $filter) => $deliveries->filter($filter)->count();

        return Inertia::render('NewsletterEdition', [
            'edition' => [
                'number' => $edition->number,
                'subject' => $edition->subject,
                'sent_at' => $edition->sent_at?->toIso8601String(),
                // The template's name of editions sent before designs existed
                'template' => $edition->snapshot['template']['name'] ?? null,
                'free_text' => $edition->free_text,
                'items' => array_map(fn (array $item) => [
                    'url' => $item['url'],
                    'title' => $item['title'],
                    'feed_name' => $item['feed_name'],
                ], $edition->snapshot['items'] ?? []),
            ],
            'counts' => [
                'sent' => $count(fn (NewsletterDelivery $delivery) => $delivery->status === NewsletterDelivery::SENT),
                'pending' => $count(fn (NewsletterDelivery $delivery) => $delivery->status === NewsletterDelivery::PENDING
                    || ($delivery->status === NewsletterDelivery::SENDING && $delivery->updated_at->greaterThan($stuckBefore))),
                'failed' => $count(fn (NewsletterDelivery $delivery) => $delivery->status === NewsletterDelivery::FAILED
                    || ($delivery->status === NewsletterDelivery::SENDING && !$delivery->updated_at->greaterThan($stuckBefore))),
            ],
        ]);
    }

    /**
     * The stored document of a sent edition, as it was sent, with a placeholder unsubscribe link.
     */
    public function viewEdition(int $number): Response
    {
        $edition = $this->sentEdition($number);

        return self::document(NewsletterRenderer::placeholder((string) $edition->html));
    }

    protected function sentEdition(int $number): NewsletterEdition
    {
        return $this->currentUser()->newsletterEditions()->where('number', $number)->where('status', NewsletterEdition::SENT)->firstOrFail();
    }

    /**
     * Rewrite the free text through the user's AI provider and save the result. Counts one AI generation; a refusal
     * or a provider failure leaves the text unchanged and answers with the reason.
     */
    public function enhance(Request $request, Quota $quota, NewsletterTextEnhancer $enhancer): JsonResponse
    {
        $user = $this->currentUser();
        $data = $request->validate([
            'number' => ['required', 'integer'],
            'text' => ['required', 'string', 'max:' . NewsletterEdition::MAX_FREE_TEXT],
        ]);
        $edition = $user->newsletterEditions()->where('number', $data['number'])->first();
        abort_if($edition === null, 404);
        if ($edition->status !== NewsletterEdition::DRAFT) {
            throw ValidationException::withMessages(['number' => self::ALREADY_SENT]);
        }

        $quota->useGeneration($user);
        try {
            $text = $enhancer->enhance($user, $data['text'], $edition->items->pluck('title')->all());
        } catch (ShareTextException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }
        $text = mb_substr($text, 0, NewsletterEdition::MAX_FREE_TEXT);
        $this->saveDraft($user, $edition->number, ['free_text' => $text]);

        return response()->json(['free_text' => $text]);
    }

    /**
     * Render one prose field's Markdown for the Write/Preview tabs. The four mail fields use the mail context, the
     * public page's description the web context, so the preview matches what the reader gets.
     */
    public function markdownPreview(Request $request): JsonResponse
    {
        $data = $request->validate([
            'text' => ['present', 'string', 'max:' . Markdown::MAX_LENGTH],
            'field' => ['required', 'string', Rule::in(['primary', 'secondary', 'tagline', 'footer', 'description'])],
        ], [
            'text.max' => 'The text can have at most ' . Markdown::MAX_LENGTH . ' characters.',
        ]);

        return response()->json([
            'html' => $data['field'] === 'description' ? Markdown::web($data['text']) : Markdown::mail($data['text']),
        ]);
    }

    /**
     * Add a share list post to the current edition. A link is in at most one of the user's editions: one in a sent
     * edition is refused, one in the current edition stays as it is. The unique (user_id, url) settles two adds at
     * once.
     */
    public function storeItem(Request $request): Response
    {
        $url = $request->validate(['url' => ['required', 'string', 'max:2048']])['url'];
        $user = $this->currentUser();

        $post = $user->sharedPosts()->where('url', $url)->first();
        if ($post === null) {
            throw ValidationException::withMessages(['url' => self::ONLY_SHARE_LIST]);
        }

        $existing = $user->newsletterItems()->with('edition')->where('url', $url)->first();
        if ($existing !== null) {
            if ($existing->edition->status === NewsletterEdition::SENT) {
                throw ValidationException::withMessages(['url' => "Already sent in edition {$existing->edition->number}."]);
            }
            return response()->noContent();
        }

        return $this->insertItem($user, $post);
    }

    /**
     * Copy the post into the current edition. A unique violation means a parallel request added it first.
     */
    protected function insertItem(User $user, SharedPost $post): Response
    {
        $edition = Newsletter::current($user);
        try {
            // Its own transaction, a savepoint inside another, so PostgreSQL can go on after the unique violation
            $item = DB::transaction(fn () => $edition->items()->create([
                'user_id' => $user->id,
                'url' => $post->url,
                'title' => $post->title,
                'description' => Str::limit($post->description, NewsletterItem::DESCRIPTION_LENGTH),
                'feed_name' => is_string($post->feed['name'] ?? null) ? $post->feed['name'] : '',
                'position' => (int) $edition->items()->max('position') + 1,
            ]));
        } catch (UniqueConstraintViolationException) {
            return response()->noContent();
        }

        $thumbnail = $this->copyThumbnail($post);
        if ($thumbnail !== '') {
            $item->update(['thumbnail' => $thumbnail]);
        }

        return response()->noContent();
    }

    /**
     * Store the order of the current edition's posts, as the editor saves it after a change. The list names the
     * posts the user arranged; posts it does not name keep their place at the end and unknown URLs are ignored.
     */
    public function arrangeItems(Request $request): Response
    {
        $urls = $request->validate([
            'urls' => ['present', 'array', 'max:1000'],
            'urls.*' => ['string', 'max:2048'],
        ])['urls'];

        Newsletter::current($this->currentUser())->arrange(array_values($urls));

        return response()->noContent();
    }

    /**
     * Remove a link from the current edition, which makes it addable again. Links of sent editions stay.
     */
    public function destroyItem(Request $request): Response
    {
        $url = $request->validate(['url' => ['required', 'string', 'max:2048']])['url'];

        $item = $this->currentUser()->newsletterItems()->where('url', $url)
            ->whereHas('edition', fn ($query) => $query->where('status', NewsletterEdition::DRAFT))
            ->first();
        abort_if($item === null, 404);

        if ($item->thumbnail !== '') {
            Storage::disk('public')->delete($item->thumbnail);
        }
        $item->delete();

        return response()->noContent();
    }

    /**
     * Write to the user's draft with the given number, or refuse when that edition is sent or isn't theirs.
     * @param array<string, mixed> $values
     */
    /**
     * The draft edition with this number for an image change. The image's folder is the newsletter's, so a user who
     * has not saved a name yet gets a 404.
     */
    protected function draft(User $user, int $number): NewsletterEdition
    {
        abort_if($user->newsletter()->doesntExist(), 404);
        $edition = $user->newsletterEditions()->where('number', $number)->first() ?? abort(404);
        if ($edition->status !== NewsletterEdition::DRAFT) {
            throw ValidationException::withMessages(['number' => self::ALREADY_SENT]);
        }

        return $edition;
    }

    protected function saveDraft(User $user, int $number, array $values): void
    {
        $saved = $user->newsletterEditions()->where('number', $number)->where('status', NewsletterEdition::DRAFT)->update($values);
        if ($saved === 0) {
            abort_unless($user->newsletterEditions()->where('number', $number)->exists(), 404);
            throw ValidationException::withMessages(['number' => self::ALREADY_SENT]);
        }
    }

    /**
     * The sent editions, newest first, with the number of messages sent.
     * @return array<int, array{number: int, subject: string, sent_at: string|null, recipients: int, published: bool}>
     */
    protected function pastEditions(User $user): array
    {
        return $user->newsletterEditions()->where('status', NewsletterEdition::SENT)
            ->withCount(['deliveries' => fn ($query) => $query->where('status', NewsletterDelivery::SENT)])
            ->orderByDesc('number')->get()
            ->map(fn (NewsletterEdition $edition) => [
                'number' => $edition->number,
                'subject' => $edition->subject,
                'sent_at' => $edition->sent_at?->toIso8601String(),
                'recipients' => (int) $edition->getAttribute('deliveries_count'),
                'published' => $edition->published,
            ])->all();
    }

    /**
     * Copy the share list entry's thumbnail, so the edition keeps it after the entry is removed. Returns the copy's
     * path, or '' when there is none. The file name includes the user ID, so the account's deletion finds it.
     */
    protected function copyThumbnail(SharedPost $post): string
    {
        if (!preg_match('/^shared\/[A-Za-z0-9_\/-]+\.([A-Za-z0-9]+)$/', $post->thumbnail, $match)) {
            return '';
        }

        $storage = Storage::disk('public');
        if (!$storage->exists($post->thumbnail)) {
            return '';
        }

        $copy = 'newsletter/' . $post->user_id . '-' . sha1($post->url) . '.' . strtolower($match[1]);
        $storage->copy($post->thumbnail, $copy);

        return $copy;
    }
}
