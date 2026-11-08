<?php

namespace App\Http\Controllers;

use App\Jobs\GenerateShareTextJob;
use App\Limits\Quota;
use App\Limits\QuotaExceeded;
use App\Models\SharedPost;
use App\Models\StarredPost;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * The share list: starred posts picked for sharing, each with an AI-generated text.
 * Each user has their own list, keyed by post URL.
 */
class SharePostController extends Controller
{
    protected const int MAX_TEXT_LENGTH = 5000;

    public function __construct(
        protected Quota $quota,
    ) {
    }

    public function index()
    {
        $user = $this->currentUser();
        $left = $this->quota->generationsLeft($user);

        return Inertia::render('Share', [
            'posts' => $user->sharedPosts()->orderByDesc('shared_at')->orderByDesc('id')->get(),
            'generations' => [
                // 0 when unlimited, then nothing is shown
                'limit' => Quota::limit('ai_generations_per_day'),
                'left' => $left,
                'next_in' => $left === 0 ? $this->quota->nextGenerationIn($user) : null,
            ],
        ]);
    }

    /**
     * Add one of the user's starred posts. The post details are copied from the star, so the entry outlives unstarring.
     */
    public function store(Request $request): Response
    {
        $url = $request->validate(['url' => ['required', 'string', 'max:2048']])['url'];

        $user = $this->currentUser();
        if ($user->sharedPosts()->where('url', $url)->exists()) {
            return response()->noContent();
        }

        $starred = $user->starredPosts()->where('url', $url)->first();
        if (!$starred) {
            throw ValidationException::withMessages(['url' => 'Only starred posts can be added to the share list.']);
        }
        $this->quota->ensureCanShare($user);

        // Over the generation limit the post is still added, as failed with the reason and a Retry button
        try {
            $this->quota->useGeneration($user);
            $status = SharedPost::PENDING;
            $error = null;
        } catch (QuotaExceeded $exception) {
            $status = SharedPost::FAILED;
            $error = $exception->getMessage();
        }

        $post = $user->sharedPosts()->create([
            'url' => $starred->url,
            'title' => $starred->title,
            'description' => $starred->description,
            'published_at' => $starred->published_at,
            'thumbnail' => $this->copyThumbnail($starred),
            'source' => $starred->source,
            'feed' => $starred->feed,
            'feeds' => $starred->feeds,
            'status' => $status,
            'error' => $error,
            'shared_at' => time(),
        ]);
        if ($status === SharedPost::PENDING) {
            GenerateShareTextJob::dispatch($post->id);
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
            'text' => ['required', 'string', 'max:' . self::MAX_TEXT_LENGTH],
        ]);

        $post = $this->findOrFail($data['url']);
        if ($post->status !== SharedPost::READY) {
            throw ValidationException::withMessages(['text' => 'The text can be edited once it has been generated.']);
        }
        $post->update(['text' => $data['text']]);

        return response()->noContent();
    }

    /**
     * Generate again after a failure. A generated text is never replaced.
     */
    public function retry(Request $request): Response
    {
        $url = $request->validate(['url' => ['required', 'string', 'max:2048']])['url'];

        $post = $this->findOrFail($url);
        if ($post->status !== SharedPost::FAILED) {
            throw ValidationException::withMessages(['url' => 'Only a failed text can be generated again.']);
        }
        $this->quota->useGeneration($this->currentUser());
        $post->update(['status' => SharedPost::PENDING, 'error' => null]);
        GenerateShareTextJob::dispatch($post->id);

        return response()->noContent();
    }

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
