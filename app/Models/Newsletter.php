<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * A user's newsletter: its name, the introduction of its public archive and whether that archive is public. Created
 * on the first save in the menu.
 *
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string $introduction
 * @property bool $archive_public
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read User $user
 * @property-read NewsletterHandle|null $currentHandle
 */
class Newsletter extends Model
{
    public const int MAX_NAME = 60;
    public const int MIN_NAME = 3;
    public const int MAX_INTRODUCTION = 2000;

    protected $fillable = ['user_id', 'name', 'introduction', 'archive_public'];

    protected function casts(): array
    {
        return [
            'archive_public' => 'boolean',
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
     * The current handle and the retired ones.
     * @return HasMany<NewsletterHandle, $this>
     */
    public function handles(): HasMany
    {
        return $this->hasMany(NewsletterHandle::class);
    }

    /**
     * @return HasOne<NewsletterHandle, $this>
     */
    public function currentHandle(): HasOne
    {
        $handle = $this->hasOne(NewsletterHandle::class);
        $handle->getQuery()->whereNull('retired_at');

        return $handle;
    }
}
