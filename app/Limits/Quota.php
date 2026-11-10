<?php

namespace App\Limits;

use App\Billing\Entitlements;
use App\Billing\Plan;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Per-user count limits, checked where rows are created: the LIMIT_* values of config/limits.php, or with billing the
 * limits of the user's plan. A limit of 0 means unlimited. Lowering a limit or ending a plan never deletes anything;
 * it only refuses adding more.
 */
class Quota
{
    /**
     * @throws QuotaExceeded
     */
    public function ensureCanSaveFeeds(User $user, int $newTotal): void
    {
        $limit = self::limitFor($user, 'feeds');
        if ($limit > 0 && $newTotal > $limit) {
            throw new QuotaExceeded("You can follow at most {$limit} feeds.", 'feeds');
        }
    }

    /**
     * @throws QuotaExceeded
     */
    public function ensureCanStar(User $user): void
    {
        if ($this->starsLeft($user) === 0) {
            throw new QuotaExceeded('You can star at most ' . self::limitFor($user, 'starred') . ' posts. Unstar some to add more.', 'starred');
        }
    }

    /**
     * How many more posts the user can star, or null when unlimited.
     */
    public function starsLeft(User $user): ?int
    {
        $limit = self::limitFor($user, 'starred');
        return $limit > 0 ? max(0, $limit - $user->starredPosts()->count()) : null;
    }

    /**
     * Refuse an action of a feature the user's plan doesn't include, with the note that names the plan that does.
     * @throws QuotaExceeded
     */
    public function ensureFeature(User $user, string $feature): void
    {
        if (!Entitlements::for($user)->has($feature)) {
            throw new QuotaExceeded(Plan::featureMessage($feature), 'plan');
        }
    }

    /**
     * @throws QuotaExceeded
     */
    public function ensureCanShare(User $user): void
    {
        $limit = self::limitFor($user, 'shared');
        if ($limit > 0 && $user->sharedPosts()->count() >= $limit) {
            throw new QuotaExceeded("Your share list can hold at most {$limit} posts.", 'shared');
        }
    }

    /**
     * Count one AI generation (a share text, a retry or a digest summary) in the user's 24-hour window. Refused
     * without counting when the user's plan has no AI. The queue's own retries after transient errors don't come
     * through here, so they don't count.
     * @throws QuotaExceeded
     */
    public function useGeneration(User $user): void
    {
        if (!Entitlements::for($user)->has('ai')) {
            throw new QuotaExceeded(Plan::aiMessage(), 'plan');
        }

        $limit = self::limitFor($user, 'ai_generations_per_day');
        if ($limit === 0) {
            return;
        }

        $key = self::generationKey($user);
        if (RateLimiter::tooManyAttempts($key, $limit)) {
            throw new QuotaExceeded("You have used today's {$limit} AI generations. Try again later.", 'ai_generations');
        }
        RateLimiter::hit($key, 86400);
    }

    /**
     * The generations left in the current window, or null when unlimited.
     */
    public function generationsLeft(User $user): ?int
    {
        $limit = self::limitFor($user, 'ai_generations_per_day');
        return $limit > 0 ? RateLimiter::remaining(self::generationKey($user), $limit) : null;
    }

    /**
     * Seconds until the window resets.
     */
    public function nextGenerationIn(User $user): int
    {
        return RateLimiter::availableIn(self::generationKey($user));
    }

    protected static function generationKey(User $user): string
    {
        return 'ai-gen:' . $user->id;
    }

    public static function limitFor(User $user, string $name): int
    {
        return Entitlements::for($user)->limit($name);
    }
}
