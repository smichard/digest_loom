<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A user's own link on a post, kept by post URL so it follows the same article across feeds
 * and outlives the post being pruned while it is starred or on the share list.
 *
 * @property int $id
 * @property int $user_id
 * @property User $user
 * @property string $post_url
 * @property string $post_hash
 * @property string $url
 * @property string|null $label
 * @property int $position
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class CustomLink extends Model
{
    protected $fillable = ['user_id', 'post_url', 'post_hash', 'url', 'label', 'position'];
    protected $hidden = ['user_id', 'post_url', 'post_hash', 'created_at', 'updated_at'];

    protected function casts(): array
    {
        return [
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
}
