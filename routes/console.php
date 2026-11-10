<?php

use App\Backups\Backups;
use App\Console\Commands\BackupCommand;
use App\Console\Commands\BackupVerifyCommand;
use App\Console\Commands\PruneAccountTokensCommand;
use App\Console\Commands\PrunePostsCommand;
use App\Console\Commands\PruneUnfollowedFeedsCommand;
use App\Console\Commands\SendDigestsCommand;
use App\Console\Commands\UpdateFeedsCommand;
use App\Http\Controllers\AdminBackupController;
use App\Models\BackupRun;
use App\Monitoring\Health\Checks\SchedulerCheck;
use App\Monitoring\Heartbeat;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

// When the scheduler last ran, for the health report; runs every minute whatever else is due
Schedule::call(fn () => SchedulerCheck::mark())->name('health-scheduler-marker')->everyMinute();
if ((string) config('health.heartbeat_url') !== '') {
    Schedule::call(fn () => Heartbeat::send())->name('health-heartbeat')->everyFiveMinutes();
}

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

// "Back up now" in the admin console sets a flag; the backup starts within a minute, from cron rather than the queue,
// whose timeouts a long backup would exceed. The backup lock still keeps it apart from a running backup or restore
if (Backups::configured()) {
    Schedule::command(BackupCommand::class)->everyMinute()->when(fn () => (bool) Cache::pull(AdminBackupController::REQUESTED))
        ->withoutOverlapping()->runInBackground();
}
