<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A post in the share list, copied from its starred post so it outlives unstarring,
 * with an AI-generated text per network for sharing it.
 *
 * @property int $id
 * @property int $user_id
 * @property User $user
 * @property string $url
 * @property string $title
 * @property string $description
 * @property int $published_at
 * @property string $thumbnail
 * @property string $source
 * @property array $feed
 * @property array $feeds
 * @property Collection<int, ShareText> $texts
 * @property int $shared_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class SharedPost extends Model
{
    protected $fillable = ['user_id', 'url', 'title', 'description', 'published_at', 'thumbnail', 'source', 'feed', 'feeds', 'shared_at'];
    protected $hidden = ['id', 'user_id', 'created_at', 'updated_at'];

    protected function casts(): array
    {
        return [
            'published_at' => 'integer',
            'shared_at' => 'integer',
            'feed' => 'array',
            'feeds' => 'array',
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
     * @return HasMany<ShareText, $this>
     */
    public function texts(): HasMany
    {
        return $this->hasMany(ShareText::class);
    }
}
