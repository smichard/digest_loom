<?php

namespace App\Jobs;

use App\Feeds\StarterFeeds;
use App\Feeds\UserFeeds;
use App\Limits\Quota;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

/**
 * Gives a new account the starter feeds, once. The marker is set before the feeds are added, so a crash leaves an
 * account with fewer feeds rather than seeding it twice.
 */
class SeedStarterFeedsJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(protected User $user)
    {
    }

    public function handle(UserFeeds $userFeeds): void
    {
        $toFetch = [];

        DB::transaction(function () use ($userFeeds, &$toFetch): void {
            // Held until commit, so a second job for the account waits and then sees the marker
            DB::table('users')->where('id', $this->user->id)->lockForUpdate()->first();
            $user = User::query()->find($this->user->id);
            if (!$user || $user->feeds_seeded_at !== null) {
                return;
            }
            $user->forceFill(['feeds_seeded_at' => now()])->save();

            $limit = Quota::limitFor($user, 'feeds');
            $room = $limit > 0 ? max(0, $limit - $user->feeds()->count()) : PHP_INT_MAX;

            foreach (StarterFeeds::list() as $starter) {
                if ($room <= 0) {
                    break;
                }
                $userFeed = $userFeeds->follow($user, $starter['title'], $starter['url'], $starter['tags']);
                if ($userFeed === null) {
                    continue;
                }
                $room--;
                if ((int) $userFeed->feed->last_fetched_at === 0) {
                    $toFetch[] = $userFeed->feed;
                }
            }
        });

        foreach ($toFetch as $feed) {
            RefreshFeedJob::dispatch($feed);
        }
    }
}
