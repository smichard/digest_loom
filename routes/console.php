<?php

use App\Backups\Backups;
use App\Console\Commands\BackupCommand;
use App\Console\Commands\BackupVerifyCommand;
use App\Console\Commands\PruneAccountTokensCommand;
use App\Console\Commands\PrunePostsCommand;
use App\Console\Commands\PruneUnfollowedFeedsCommand;
use App\Console\Commands\SendDigestsCommand;
use App\Console\Commands\UpdateFeedsCommand;
use App\Models\BackupRun;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schedule;

Schedule::command(UpdateFeedsCommand::class)->everyFiveMinutes();
Schedule::command(PrunePostsCommand::class, ['-n'])->daily();
Schedule::command(PruneUnfollowedFeedsCommand::class)->daily();
Schedule::command(PruneAccountTokensCommand::class)->daily();
// Exits at once while digests are off; a digest is due at most 15 minutes before it is queued
Schedule::command(SendDigestsCommand::class)->everyFifteenMinutes()->withoutOverlapping();

// Backups only once the operator set one of their settings; a partly set up backup fails and names what is missing
if (Backups::requested()) {
    Schedule::command(BackupCommand::class)->dailyAt((string) config('backups.time'))->withoutOverlapping()->onOneServer();
    // The newest backup is checked an hour after the Sunday backup
    Schedule::command(BackupVerifyCommand::class)->weeklyOn(0, Carbon::createFromFormat('H:i', (string) config('backups.time'))->addHour()->format('H:i'))->withoutOverlapping()->onOneServer();
    Schedule::call(fn () => BackupRun::query()->where('started_at', '<', now()->subDays(90))->delete())->name('prune-backup-runs')->daily();
}
