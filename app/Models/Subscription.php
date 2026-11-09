<?php

namespace App\Models;

use App\Billing\Entitlements;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * An account's Paddle subscription, as last reported by Paddle's webhooks.
 *
 * @property int $id
 * @property int $user_id
 * @property string $paddle_subscription_id
 * @property string $status
 * @property string|null $price_id
 * @property Carbon|null $current_period_ends_at
 * @property Carbon|null $scheduled_cancel_at
 * @property Carbon $last_event_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class Subscription extends Model
{
    public const string ACTIVE = 'active';
    public const string TRIALING = 'trialing';
    public const string PAST_DUE = 'past_due';
    public const string PAUSED = 'paused';
    public const string CANCELED = 'canceled';

    /** Statuses that entitle the paid plan. past_due keeps it while Paddle retries the payment. */
    public const array ENTITLING = [self::ACTIVE, self::TRIALING, self::PAST_DUE];

    protected $fillable = ['user_id', 'paddle_subscription_id', 'status', 'price_id', 'current_period_ends_at', 'scheduled_cancel_at', 'last_event_at'];

    // Microseconds, so Paddle's occurred_at keeps its order between events of the same second
    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected function casts(): array
    {
        return [
            'current_period_ends_at' => 'datetime',
            'scheduled_cancel_at' => 'datetime',
            'last_event_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // The plan is memoised per request, so a change must be seen at once
        $forget = fn (Subscription $subscription) => app(Entitlements::class)->forget($subscription->user_id);
        static::saved($forget);
        static::deleted($forget);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Whether the subscription entitles the paid plan: active, trialing or past due, and not past a scheduled cancel.
     * A subscription cancelled at the end of the period keeps the plan until then, even before Paddle's
     * subscription.canceled webhook arrives.
     */
    public function isEntitling(?Carbon $now = null): bool
    {
        if (!in_array($this->status, self::ENTITLING, true)) {
            return false;
        }

        return $this->scheduled_cancel_at === null || $this->scheduled_cancel_at->isAfter($now ?? now());
    }
}
