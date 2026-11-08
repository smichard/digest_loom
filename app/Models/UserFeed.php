<?php

namespace App\Models;

use Database\Factories\UserFeedFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A user's entry for a shared feed: the feed is fetched once, each follower names, colours and tags it.
 *
 * @property int $id
 * @property int $user_id
 * @property int $feed_id
 * @property User $user
 * @property Feed $feed
 * @property string $name
 * @property string $color
 * @property string[] $tags Ordered, without '#'
 * @property bool $hidden
 * @property string $site
 * @property int $position
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class UserFeed extends Model
{
    /** @use HasFactory<UserFeedFactory> */
    use HasFactory;

    protected $fillable = ['user_id', 'feed_id', 'name', 'color', 'tags', 'hidden', 'site', 'position'];

    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'hidden' => 'boolean',
            'position' => 'integer',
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
     * @return BelongsTo<Feed, $this>
     */
    public function feed(): BelongsTo
    {
        return $this->belongsTo(Feed::class);
    }
}
