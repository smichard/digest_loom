<?php

namespace App\Console\Commands;

use App\Models\Feed;
use App\Models\UserFeed;
use App\Rss\PostPruner;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PruneUnfollowedFeedsCommand extends Command
{
    // Kept this long after the last follower left, in case the feed was removed by mistake
    protected const int GRACE_DAYS = 7;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'rss:prune-unfollowed-feeds';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete feeds nobody has followed for ' . self::GRACE_DAYS . ' days, with their posts, thumbnails and favicon';

    /**
     * Execute the console command.
     */
    public function handle(PostPruner $pruner): int
    {
        $storage = Storage::disk('public');
        $feeds = Feed::query()
            ->where('followers_lost_at', '<', now()->subDays(self::GRACE_DAYS))
            ->whereNotIn('id', UserFeed::query()->select('feed_id'))
            ->get();

        $feeds->each(function (Feed $feed) use ($pruner, $storage) {
            $pruner->pruneFeed($feed);
            $storage->deleteDirectory("thumbs/{$feed->id}");
            $storage->delete(array_filter(
                $storage->files('favicons'),
                fn (string $path) => str_starts_with($path, "favicons/{$feed->id}."),
            ));
            $feed->delete();
        });

        $this->line("Deleted {$feeds->count()} unfollowed feed(s).");
        return 0;
    }
}
