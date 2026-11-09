<?php

use App\Backups\Backups;
use App\Console\Commands\BackupCommand;
use App\Console\Commands\PrunePostsCommand;
use App\Console\Commands\PruneUnfollowedFeedsCommand;
use App\Console\Commands\UpdateFeedsCommand;
use App\Models\BackupRun;
use Illuminate\Support\Facades\Schedule;

Schedule::command(UpdateFeedsCommand::class)->everyFiveMinutes();
Schedule::command(PrunePostsCommand::class, ['-n'])->daily();
Schedule::command(PruneUnfollowedFeedsCommand::class)->daily();

// Backups only once the operator set one of their settings; a partly set up backup fails and names what is missing
if (Backups::requested()) {
    Schedule::command(BackupCommand::class)->dailyAt((string) config('backups.time'))->withoutOverlapping()->onOneServer();
    Schedule::call(fn () => BackupRun::query()->where('started_at', '<', now()->subDays(90))->delete())->name('prune-backup-runs')->daily();
}
