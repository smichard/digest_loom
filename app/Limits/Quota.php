<?php

namespace App\Limits;

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Per-user count limits from config/limits.php, checked where rows are created. A limit of 0 means unlimited.
 * Lowering a limit never deletes anything; it only refuses adding more.
 */
class Quota
{
    /**
     * @throws QuotaExceeded
     */
    public function ensureCanSaveFeeds(int $newTotal): void
    {
        $limit = self::limit('feeds');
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
            throw new QuotaExceeded('You can star at most ' . self::limit('starred') . ' posts. Unstar some to add more.', 'starred');
        }
    }

    /**
     * How many more posts the user can star, or null when unlimited.
     */
    public function starsLeft(User $user): ?int
    {
        $limit = self::limit('starred');
        return $limit > 0 ? max(0, $limit - $user->starredPosts()->count()) : null;
    }

    /**
     * @throws QuotaExceeded
     */
    public function ensureCanShare(User $user): void
    {
        $limit = self::limit('shared');
        if ($limit > 0 && $user->sharedPosts()->count() >= $limit) {
            throw new QuotaExceeded("Your share list can hold at most {$limit} posts.", 'shared');
        }
    }

    /**
     * Count one AI generation (a new share list entry or a retry) in the user's 24-hour window.
     * The queue's own retries after transient errors don't come through here, so they don't count.
     * @throws QuotaExceeded
     */
    public function useGeneration(User $user): void
    {
        $limit = self::limit('ai_generations_per_day');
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
        $limit = self::limit('ai_generations_per_day');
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

    public static function limit(string $name): int
    {
        return max(0, (int) config("limits.{$name}"));
    }
}
