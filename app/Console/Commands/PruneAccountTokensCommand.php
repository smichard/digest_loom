<?php

namespace App\Console\Commands;

use App\Models\AccountToken;
use Illuminate\Console\Command;

class PruneAccountTokensCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'rss:prune-account-tokens';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete expired email link tokens and those used more than a day ago';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $deleted = AccountToken::query()
            ->where('expires_at', '<=', now())
            ->orWhere('used_at', '<', now()->subDay())
            ->delete();

        $this->line("Deleted {$deleted} account token(s).");
        return 0;
    }
}
