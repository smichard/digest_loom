<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One of a user's digests: its own schedule (read in the account time zone), tags, summary choice and on/off state.
 *
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string $frequency daily, weekdays or weekly
 * @property int $weekday ISO weekday 1-7, used by weekly digests
 * @property int $hour
 * @property string[] $tags Without "#"; none means the home page feeds
 * @property bool $ai_summary
 * @property bool $enabled
 * @property Carbon|null $schedule_saved_at Due times before this are not sent
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read User $user
 */
class Digest extends Model
{
    /** The most digests one user can have */
    public const int MAX_PER_USER = 10;

    protected $fillable = ['user_id', 'name', 'frequency', 'weekday', 'hour', 'tags', 'ai_summary', 'enabled', 'schedule_saved_at'];

    protected function casts(): array
    {
        return [
            'weekday' => 'integer',
            'hour' => 'integer',
            'tags' => 'array',
            'ai_summary' => 'boolean',
            'enabled' => 'boolean',
            'schedule_saved_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<DigestDelivery, $this>
     */
    public function deliveries(): HasMany
    {
        return $this->hasMany(DigestDelivery::class);
    }
}
