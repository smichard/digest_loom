<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A link in a newsletter edition, copied from the share list so the edition outlives the entry. The unique
 * (user_id, url) keeps each link in at most one of the user's editions.
 *
 * @property int $id
 * @property int $edition_id
 * @property int $user_id
 * @property string $url
 * @property string $title
 * @property string $description
 * @property string $feed_name
 * @property string $thumbnail
 * @property int $position
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read NewsletterEdition $edition
 */
class NewsletterItem extends Model
{
    public const int DESCRIPTION_LENGTH = 300;

    protected $fillable = ['edition_id', 'user_id', 'url', 'title', 'description', 'feed_name', 'thumbnail', 'position'];

    /**
     * @return BelongsTo<NewsletterEdition, $this>
     */
    public function edition(): BelongsTo
    {
        return $this->belongsTo(NewsletterEdition::class, 'edition_id');
    }
}
