<?php

namespace App\Console\Commands;

use App\Billing\Entitlements;
use App\Config\AppSettings;
use App\Digest\Digests;
use App\Digest\DigestSchedule;
use App\Jobs\SendDigestJob;
use App\Models\DigestDelivery;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class SendDigestsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'rss:send-digests';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Queue the email digests that are due';

    /**
     * Insert a pending delivery for each user whose latest due time has none yet, and queue it. The unique
     * (user_id, period_start) lets only one of two overlapping runs queue a period.
     */
    public function handle(): int
    {
        if (!Digests::available()) {
            $this->line('Digests are not enabled.');
            return 0;
        }

        $now = now();
        $queued = 0;
        $users = User::query()
            ->whereHas('settings', fn (Builder $settings) => $settings->where('key', 'digest_enabled')->where('value', '1'))
            ->whereNotNull('email')
            ->whereNotNull('email_verified_at')
            // Suspended accounts get no digest; their settings stay for an unsuspension
            ->whereNull('suspended_at');

        $users->orderBy('id')->each(function (User $user) use ($now, &$queued): void {
            // A plan without the digest (billing's free plan) sends none, but keeps the settings for an upgrade
            if (Entitlements::for($user)->has('digest') && $this->queueDue($user, $now)) {
                $queued++;
            }
        });

        $this->line("Queued {$queued} digest(s).");
        return 0;
    }

    /**
     * Queue the user's latest due period unless it is already queued or was due before the settings were saved.
     */
    protected function queueDue(User $user, CarbonInterface $now): bool
    {
        $settings = new AppSettings($user);
        $due = DigestSchedule::latestDue($settings->digestFrequency(), $settings->digestWeekday(), $settings->digestHour(), $settings->digestTimezone(), $now);

        // Settings saved after this due time take effect with the next one
        $savedAt = $settings->digestSavedAt();
        if ($savedAt !== null && $due->lessThan($savedAt)) {
            return false;
        }

        try {
            // Its own transaction, a savepoint inside another, so PostgreSQL can go on after the unique violation
            $delivery = DB::transaction(fn () => $user->digestDeliveries()->create(['period_start' => $due, 'status' => DigestDelivery::PENDING]));
        } catch (UniqueConstraintViolationException) {
            return false;
        }

        SendDigestJob::dispatch($delivery->id);
        return true;
    }
}
