<?php

namespace App\Jobs;

use App\Billing\Entitlements;
use App\Config\AppSettings;
use App\Config\ConfiguredFeed;
use App\Config\ConfiguredFeedList;
use App\Config\ConfiguredFeedProvider;
use App\Digest\Digests;
use App\Digest\DigestSchedule;
use App\Digest\DigestSummaryGenerator;
use App\Http\Controllers\DigestUnsubscribeController;
use App\Limits\Quota;
use App\Limits\QuotaExceeded;
use App\Mail\DigestMail;
use App\Models\Digest;
use App\Models\DigestDelivery;
use App\Models\Post;
use App\Models\User;
use App\Posts\CustomLinks;
use App\Rss\PostProvider;
use App\Share\ShareTextException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Prepare and send one delivery of one digest. Only a pending delivery is worked on, so a job that runs again (a retry or
 * a second worker) never sends a period twice.
 */
class SendDigestJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 3;

    /** @var int[] Seconds before the second and third attempt */
    public array $backoff = [60, 300];

    /**
     * Below the database queue's retry_after of 90 seconds, so a slow attempt is never picked up a second time
     * while it still runs.
     */
    public int $timeout = 75;

    public function __construct(
        public readonly int $deliveryId,
    ) {
    }

    public const int MAX_ITEMS = 30;
    protected const int DESCRIPTION_LENGTH = 200;

    public function handle(PostProvider $postProvider, DigestSummaryGenerator $summaries, Quota $quota, CustomLinks $customLinks): void
    {
        $delivery = $this->pendingDelivery();
        if ($delivery === null) {
            return;
        }

        $user = $delivery->user;
        $digest = $delivery->digest;
        $settings = new AppSettings($user);
        // Deleted, turned off, no longer verified, suspended or no longer in the plan since it was queued: nothing is sent for this period
        if ($digest === null || !Digests::available() || !$digest->enabled || $user->email === null || $user->email_verified_at === null || $user->isSuspended()
            || !Entitlements::for($user)->has('digest')) {
            $delivery->delete();
            return;
        }

        ['posts' => $posts, 'more' => $more] = $this->content($postProvider, $delivery, $digest, $settings);
        if ($posts->isEmpty()) {
            $delivery->update(['status' => DigestDelivery::SKIPPED_EMPTY]);
            return;
        }

        $timezone = $settings->timezone();
        // The user's own links for the listed posts, in one query
        $linksByPost = $customLinks->mapForPosts($user, $posts->pluck('url')->all());
        $items = $posts->map(fn (Post $post) => [
            'title' => $post->title,
            // Stored post links are http(s), anything else is shown without a link
            'url' => preg_match('#^https?://#i', $post->url) ? $post->url : null,
            'feed' => $post->getAttribute('feed') instanceof ConfiguredFeed ? $post->getAttribute('feed')->name : '',
            'date' => ((int) $post->published_at > 0 ? Carbon::createFromTimestamp((int) $post->published_at) : $post->created_at)->setTimezone($timezone)->format('D j M, H:i'),
            'description' => Str::limit($post->description, self::DESCRIPTION_LENGTH),
            'links' => $linksByPost[$post->url] ?? [],
        ])->values()->all();

        // Only on the first attempt: a retry after a mail failure doesn't pay for a second summary
        $summary = $digest->ai_summary && $this->attempts() <= 1 ? $this->summary($summaries, $quota, $user, $settings, $items) : null;

        // Sent here, not queued again, so the delivery is sent only once the mailer accepted the message
        Mail::to($user->email)->sendNow(new DigestMail($digest->name, $digest->frequency, $items, DigestUnsubscribeController::url($user, $digest), $more, $summary));

        $delivery->update([
            'status' => DigestDelivery::SENT,
            'item_count' => count($items),
            'summary_included' => $summary !== null,
            'sent_at' => now(),
        ]);
    }

    /**
     * Called by the queue once every attempt failed.
     */
    public function failed(?Throwable $exception): void
    {
        Log::warning('Digest could not be sent', ['delivery_id' => $this->deliveryId, 'error' => $exception?->getMessage()]);
        DigestDelivery::query()->whereKey($this->deliveryId)->where('status', DigestDelivery::PENDING)->update(['status' => DigestDelivery::FAILED]);
    }

    /**
     * The AI overview, or null when the provider isn't set up, no generation is left or the provider fails: the
     * digest then goes out without it. A used up quota makes no request.
     * @param array<int, array{title: string, url: string|null, feed: string, date: string, description: string, links: array<int, array<string, mixed>>}> $items
     */
    protected function summary(DigestSummaryGenerator $summaries, Quota $quota, User $user, AppSettings $settings, array $items): ?string
    {
        if (!$settings->hasAiProvider()) {
            return null;
        }

        try {
            $quota->useGeneration($user);
            return $summaries->generate($user, $items);
        } catch (QuotaExceeded|ShareTextException $exception) {
            Log::info('Digest sent without its summary', ['delivery_id' => $this->deliveryId, 'reason' => $exception->getMessage()]);
            return null;
        }
    }

    /**
     * The newest posts first seen in the period: after the previous sent digest's due time (or one period back for
     * the first digest) and up to this one's. Posts of quiet periods are therefore in the next digest that is sent.
     * @return array{posts: Collection<int, Post>, more: int}
     */
    protected function content(PostProvider $postProvider, DigestDelivery $delivery, Digest $digest, AppSettings $settings): array
    {
        $end = $delivery->period_start;
        $start = $digest->deliveries()
            ->where('status', DigestDelivery::SENT)
            ->where('period_start', '<', $end)
            ->max('period_start');
        $start = $start !== null
            ? Carbon::parse($start)
            : DigestSchedule::previous($digest->frequency, $digest->hour, $settings->timezone(), $end);

        $feeds = $this->feeds($delivery->user, $digest);
        $condition = fn (Builder $query) => $query->where('created_at', '>', $start)->where('created_at', '<=', $end);

        ['posts' => $posts, 'hasMore' => $hasMore] = $postProvider->getLatest($feeds, self::MAX_ITEMS, 1, $condition);
        $more = $hasMore ? Post::query()->where($condition)->whereIn('feed_id', $feeds->getFeedIds())->count() - self::MAX_ITEMS : 0;

        return ['posts' => $posts, 'more' => $more];
    }

    /**
     * The home page feeds, or the feeds with any of the chosen tags, as in the app. Reading them is not an access,
     * so a digest doesn't keep otherwise unused posts alive.
     */
    protected function feeds(User $user, Digest $digest): ConfiguredFeedList
    {
        $provider = ConfiguredFeedProvider::forUser($user, trackAccess: false);
        $tags = $digest->tags;
        if ($tags === []) {
            return $provider->getVisible();
        }

        $feeds = [];
        foreach ($tags as $tag) {
            foreach ($provider->getForTag('#' . $tag) as $feed) {
                $feeds[$feed->feed->id] = $feed;
            }
        }

        return new ConfiguredFeedList(array_values($feeds));
    }

    protected function pendingDelivery(): ?DigestDelivery
    {
        return DigestDelivery::query()->with(['user', 'digest'])->whereKey($this->deliveryId)->where('status', DigestDelivery::PENDING)->first();
    }
}
