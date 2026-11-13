<?php

namespace App\Share;

use App\Config\AppSettings;
use App\Jobs\GenerateShareTextJob;
use App\Limits\Quota;
use App\Limits\QuotaExceeded;
use App\Models\ShareText;
use App\Models\StarredPost;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/**
 * The rules for adding starred posts to a user's share list and removing them again.
 */
class SharedPosts
{
    public function __construct(
        protected Quota $quota,
    ) {
    }

    /**
     * Add one of the user's starred posts and start generating a text for each selected network, unless that is switched off.
     * The post details are copied from the star, so the entry outlives unstarring.
     * @throws QuotaExceeded
     */
    public function add(User $user, string $url, AppSettings $settings): AddResult
    {
        $this->quota->ensureFeature($user, 'sharing');
        if ($user->sharedPosts()->where('url', $url)->exists()) {
            return AddResult::AlreadyShared;
        }

        $starred = $user->starredPosts()->where('url', $url)->first();
        if (!$starred) {
            return AddResult::NotStarred;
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

        // Without generation on add a missing text is the "not generated yet" state, generated later on request
        if (!$settings->generateOnAdd()) {
            return AddResult::Added;
        }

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

        return AddResult::Added;
    }

    /**
     * Also without sharing in the plan, so entries kept from a paid plan can be cleaned up.
     * Returns whether there was an entry.
     */
    public function remove(User $user, string $url): bool
    {
        $post = $user->sharedPosts()->where('url', $url)->first();
        if (!$post) {
            return false;
        }
        if (str_starts_with($post->thumbnail, 'shared/')) {
            Storage::disk('public')->delete($post->thumbnail);
        }
        $post->delete();

        return true;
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
