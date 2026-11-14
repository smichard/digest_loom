<?php

namespace App\Share;

use App\Config\AppSettings;
use App\Jobs\GenerateShareTextJob;
use App\Limits\Quota;
use App\Limits\QuotaExceeded;
use App\Models\SharedPost;
use App\Models\ShareText;
use App\Models\StarredPost;
use App\Models\User;
use App\Rss\PostThumbnailFetcher;
use Illuminate\Support\Facades\Storage;

/**
 * The rules for adding starred posts and links to a user's share list and removing them again.
 */
class SharedPosts
{
    public function __construct(
        protected Quota $quota,
        protected PostThumbnailFetcher $fetcher,
    ) {
    }

    /**
     * Add one of the user's starred posts and start generating a text for each selected network, unless that is switched off.
     * The post details are copied from the star, so the entry outlives unstarring.
     * @throws QuotaExceeded
     */
    public function add(User $user, string $url, AppSettings $settings): AddResult
    {
        $duplicate = $this->checkCanAdd($user, $url);
        if ($duplicate) {
            return $duplicate;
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
        $this->generateTexts($post, $user, $settings);

        return AddResult::Added;
    }

    /**
     * Add a link the reader entered, with the title, description and image of the linked page.
     * A page that can't be read, or has no metadata, still adds the link with its host as the title.
     * @throws QuotaExceeded
     */
    public function addLink(User $user, string $url, AppSettings $settings): AddResult
    {
        $duplicate = $this->checkCanAdd($user, $url);
        if ($duplicate) {
            return $duplicate;
        }
        $this->quota->ensureCanShare($user);

        $host = (string) parse_url($url, PHP_URL_HOST) ?: $url;
        $metadata = $this->fetcher->fetchMetadataForUrl($url);

        $post = $user->sharedPosts()->create([
            'url' => $url,
            'title' => $metadata['title'] !== '' ? $metadata['title'] : $host,
            'description' => $metadata['description'],
            'published_at' => 0,
            'thumbnail' => $metadata['image'] ? $this->storeThumbnail($user, $url, $metadata['image']) : '',
            'source' => '',
            'feed' => ['name' => $host, 'color' => '', 'url' => '', 'tags' => [], 'favicon' => ''],
            'feeds' => [],
            'shared_at' => time(),
        ]);
        $this->generateTexts($post, $user, $settings);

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
     * The plan and duplicate checks both add paths share. Returns why the entry can't be added, or null to go ahead.
     * @throws QuotaExceeded
     */
    protected function checkCanAdd(User $user, string $url): ?AddResult
    {
        $this->quota->ensureFeature($user, 'sharing');
        if ($user->sharedPosts()->where('url', $url)->exists()) {
            return AddResult::AlreadyShared;
        }

        return null;
    }

    /**
     * Start one text generation per selected network, unless generation on add is switched off.
     * @throws QuotaExceeded
     */
    protected function generateTexts(SharedPost $post, User $user, AppSettings $settings): void
    {
        // Without generation on add a missing text is the "not generated yet" state, generated later on request
        if (!$settings->generateOnAdd()) {
            return;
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
    }

    /**
     * Store the fetched page image. The file name includes the user ID, so removing an entry never deletes
     * another user's copy. Returns the path, or '' when the file could not be written.
     * @param array{extension: string, data: string} $image
     */
    protected function storeThumbnail(User $user, string $url, array $image): string
    {
        $path = 'shared/' . $user->id . '-' . sha1($url) . '.' . $image['extension'];

        return Storage::disk('public')->put($path, $image['data']) ? $path : '';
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
