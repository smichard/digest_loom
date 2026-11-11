<?php

namespace App\Console\Commands;

use App\Billing\Entitlements;
use App\Config\AppSettings;
use App\Digest\Digests;
use App\Digest\DigestSchedule;
use App\Jobs\SendDigestJob;
use App\Models\Digest;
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
     * Insert a pending delivery for each enabled digest whose latest due time has none yet, and queue it. The
     * unique (digest_id, period_start) lets only one of two overlapping runs queue a period.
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
            ->whereHas('digests', fn (Builder $digests) => $digests->where('enabled', true))
            ->whereNotNull('email')
            ->whereNotNull('email_verified_at')
            // Suspended accounts get no digest; their digests stay for an unsuspension
            ->whereNull('suspended_at');

        $users->orderBy('id')->each(function (User $user) use ($now, &$queued): void {
            // A plan without the digest (billing's free plan) sends none, but keeps the digests for an upgrade
            if (!Entitlements::for($user)->has('digest')) {
                return;
            }
            $settings = new AppSettings($user);
            foreach ($user->digests()->where('enabled', true)->get() as $digest) {
                if ($this->queueDue($digest, $settings, $now)) {
                    $queued++;
                }
            }
        });

        $this->line("Queued {$queued} digest(s).");
        return 0;
    }

    /**
     * Queue the digest's latest due period unless it is already queued or was due before the digest's schedule or
     * the account time zone was last saved: a change takes effect with the next due time, so a changed zone never
     * sends for a time that passed in the old one.
     */
    protected function queueDue(Digest $digest, AppSettings $settings, CarbonInterface $now): bool
    {
        $due = DigestSchedule::latestDue($digest->frequency, $digest->weekday, $digest->hour, $settings->timezone(), $now);

        $savedAt = collect([$digest->schedule_saved_at, $settings->timezoneSavedAt()])->filter()->max();
        if ($savedAt !== null && $due->lessThan($savedAt)) {
            return false;
        }

        try {
            // Its own transaction, a savepoint inside another, so PostgreSQL can go on after the unique violation
            $delivery = DB::transaction(fn () => $digest->deliveries()->create(['user_id' => $digest->user_id, 'period_start' => $due, 'status' => DigestDelivery::PENDING]));
        } catch (UniqueConstraintViolationException) {
            return false;
        }

        SendDigestJob::dispatch($delivery->id);
        return true;
    }
}
