<?php

namespace App\Console\Commands;

use App\Config\ConfiguredFeedProvider;
use App\Monitoring\Health\Checks\FeedUpdatesCheck;
use Illuminate\Console\Command;

class UpdateFeedsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'rss:update-outdated-feeds';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Trigger the update of outdated feeds';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $feeds = ConfiguredFeedProvider::allFollowed()->getAll();
        $feeds->reloadOutdatedFeeds();
        FeedUpdatesCheck::mark();

        return 0;
    }
}
