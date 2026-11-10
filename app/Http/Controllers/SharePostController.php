<?php

namespace App\Http\Controllers;

use App\Billing\Entitlements;
use App\Billing\Plan;
use App\Config\AppSettings;
use App\Jobs\GenerateShareTextJob;
use App\Limits\Quota;
use App\Limits\QuotaExceeded;
use App\Models\NewsletterEdition;
use App\Models\SharedPost;
use App\Models\ShareText;
use App\Models\StarredPost;
use App\Models\User;
use App\Newsletter\Newsletters;
use App\Share\Network;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * The share list: starred posts picked for sharing, each with an AI-generated text per selected network.
 * Each user has their own list, keyed by post URL.
 */
class SharePostController extends Controller
{
    protected const int MAX_TEXT_LENGTH = 5000;

    public function __construct(
        protected Quota $quota,
    ) {
    }

    public function index(AppSettings $settings)
    {
        $user = $this->currentUser();
        $left = $this->quota->generationsLeft($user);
        $hasAi = Entitlements::for($user)->has('ai');
        // Without sharing in the plan the entries are kept but not shown, only the upgrade note
        $sharing = Entitlements::for($user)->has('sharing');

        $inNewsletter = $sharing && Newsletters::availableFor($user) ? $this->newsletterStates($user) : null;

        // The texts of every network, also of deselected ones: the view shows those of the selected networks
        $posts = !$sharing ? [] : $user->sharedPosts()->with('texts')->orderByDesc('shared_at')->orderByDesc('id')->get()
            ->map(fn (SharedPost $post) => [
                ...$post->toArray(),
                'texts' => (object) $post->texts->mapWithKeys(fn (ShareText $text) => [$text->network->value => $text->toArray()])->all(),
                // Null without newsletters; else whether, and in which edition, the post is in the newsletter
                'newsletter' => $inNewsletter === null ? null : ($inNewsletter[$post->url] ?? ['state' => null, 'edition' => null]),
            ]);

        return Inertia::render('Share', [
            'posts' => $posts,
            'networks' => Network::options($settings->shareNetworks()),
            'mastodon_instance' => $settings->mastodonInstance() ?: null,
            'generations' => [
                // 0 when unlimited or not in the plan, then nothing is shown
                'limit' => $hasAi ? Quota::limitFor($user, 'ai_generations_per_day') : 0,
                'left' => $left,
                'next_in' => $hasAi && $left === 0 ? $this->quota->nextGenerationIn($user) : null,
            ],
            // The refusal of a plan without AI share texts, which failed texts link to the Plan menu with
            'upgrade' => $hasAi ? null : Plan::aiMessage(),
            'plan_required' => $sharing ? null : Plan::sharingMessage(),
        ]);
    }

    /**
     * Add one of the user's starred posts and start generating a text for each selected network.
     * The post details are copied from the star, so the entry outlives unstarring.
     */
    public function store(Request $request, AppSettings $settings): Response
    {
        $url = $request->validate(['url' => ['required', 'string', 'max:2048']])['url'];

        $user = $this->currentUser();
        $this->quota->ensureFeature($user, 'sharing');
        if ($user->sharedPosts()->where('url', $url)->exists()) {
            return response()->noContent();
        }

        $starred = $user->starredPosts()->where('url', $url)->first();
        if (!$starred) {
            throw ValidationException::withMessages(['url' => 'Only starred posts can be added to the share list.']);
        }
        $this->quota->ensureCanShare($user);

        $post = $user->sharedPosts()->create([
            'url' => $starred->url,
            'title' => $starred->title,
            'description' => $starred->description,
            'published_at' => $starred->published_at,
            'thumbnail' => $this->copyThumbnail($starred),
            'source' => $starred->source,
            'feed' => $starred->feed,
            'feeds' => $starred->feeds,
            'shared_at' => time(),
        ]);

        // Each text is one generation. Over the limit, or on a plan without AI, a text is still added, as failed with
        // the reason and a Retry button
        foreach ($settings->shareNetworks() as $network) {
            try {
                $this->quota->useGeneration($user);
            } catch (QuotaExceeded $exception) {
                $post->texts()->create(['network' => $network, 'status' => ShareText::FAILED, 'error' => $exception->getMessage()]);
                continue;
            }
            $text = $post->texts()->create(['network' => $network, 'status' => ShareText::PENDING]);
            GenerateShareTextJob::dispatch($text->id);
        }

        return response()->noContent();
    }

    /**
     * Save an edited text. Only a generated text can be edited, so generation can't overwrite an edit.
     */
    public function update(Request $request): Response
    {
        $data = $request->validate([
            'url' => ['required', 'string', 'max:2048'],
            'network' => ['required', 'string', Rule::enum(Network::class)],
            'text' => ['required', 'string', 'max:' . self::MAX_TEXT_LENGTH],
        ]);
        $this->quota->ensureFeature($this->currentUser(), 'sharing');

        $text = $this->findOrFail($data['url'])->texts()->where('network', $data['network'])->first();
        if ($text?->status !== ShareText::READY) {
            throw ValidationException::withMessages(['text' => 'The text can be edited once it has been generated.']);
        }
        $text->update(['text' => $data['text']]);

        return response()->noContent();
    }

    /**
     * Generate a network's text again after a failure, or for the first time for a network selected after adding.
     * A generated text is never replaced.
     */
    public function retry(Request $request, AppSettings $settings): Response
    {
        $data = $request->validate([
            'url' => ['required', 'string', 'max:2048'],
            'network' => ['required', 'string', Rule::enum(Network::class)],
        ]);
        $this->quota->ensureFeature($this->currentUser(), 'sharing');

        $network = Network::from($data['network']);
        if (!in_array($network, $settings->shareNetworks(), true)) {
            throw ValidationException::withMessages(['network' => "{$network->label()} is not selected in Settings → Social Media."]);
        }
        $post = $this->findOrFail($data['url']);
        $text = $post->texts()->where('network', $network)->first();
        if ($text && $text->status !== ShareText::FAILED) {
            throw ValidationException::withMessages(['url' => 'Only a failed text can be generated again.']);
        }
        $this->quota->useGeneration($this->currentUser());
        $text = $post->texts()->updateOrCreate(['network' => $network], ['status' => ShareText::PENDING, 'error' => null]);
        GenerateShareTextJob::dispatch($text->id);

        return response()->noContent();
    }

    /**
     * Also without sharing in the plan, so entries kept from a paid plan can be cleaned up.
     */
    public function destroy(Request $request): Response
    {
        $url = $request->validate(['url' => ['required', 'string', 'max:2048']])['url'];

        $post = $this->currentUser()->sharedPosts()->where('url', $url)->first();
        if ($post) {
            if (str_starts_with($post->thumbnail, 'shared/')) {
                Storage::disk('public')->delete($post->thumbnail);
            }
            $post->delete();
        }

        return response()->noContent();
    }

    /**
     * The newsletter state of each link in any of the user's editions, by URL: "current" for the draft, "sent"
     * with the edition's number otherwise.
     * @return array<string, array{state: string, edition: int}>
     */
    protected function newsletterStates(User $user): array
    {
        $states = [];
        $rows = DB::table('newsletter_items')
            ->join('newsletter_editions', 'newsletter_editions.id', '=', 'newsletter_items.edition_id')
            ->where('newsletter_items.user_id', $user->id)
            ->get(['newsletter_items.url', 'newsletter_editions.status', 'newsletter_editions.number']);
        foreach ($rows as $row) {
            $states[(string) $row->url] = [
                'state' => $row->status === NewsletterEdition::DRAFT ? 'current' : 'sent',
                'edition' => (int) $row->number,
            ];
        }

        return $states;
    }

    protected function findOrFail(string $url): SharedPost
    {
        $post = $this->currentUser()->sharedPosts()->where('url', $url)->first();
        if (!$post) {
            throw ValidationException::withMessages(['url' => 'This post is not in the share list.']);
        }

        return $post;
    }

    /**
     * Copy the star's thumbnail, which is deleted on unstarring. Returns the copy's path, or '' when there is none.
     * The file name includes the user ID, so removing an entry never deletes another user's copy.
     */
    protected function copyThumbnail(StarredPost $starred): string
    {
        if (!preg_match('/^starred\/[A-Za-z0-9_\/-]+\.([A-Za-z0-9]+)$/', $starred->thumbnail, $match)) {
            return '';
        }

        $storage = Storage::disk('public');
        if (!$storage->exists($starred->thumbnail)) {
            return '';
        }

        $copy = 'shared/' . $starred->user_id . '-' . sha1($starred->url) . '.' . strtolower($match[1]);
        $storage->copy($starred->thumbnail, $copy);

        return $copy;
    }
}
