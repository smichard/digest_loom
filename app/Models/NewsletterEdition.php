<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * A numbered edition of a user's newsletter. The one draft is the current edition; sending freezes it with a
 * snapshot of the newsletter's design and its items and the documents rendered from them.
 *
 * @property int $id
 * @property int $user_id
 * @property int $number
 * @property string $status
 * @property string $subject
 * @property string $free_text
 * @property string|null $secondary_text
 * @property string|null $header_image
 * @property string|null $header_image_ext
 * @property int|null $header_image_width
 * @property int|null $header_image_height
 * @property array{design?: array<string, mixed>, template?: array<string, string>, items: array<int, array<string, string>>}|null $snapshot
 * @property string|null $html
 * @property string|null $text
 * @property Carbon|null $sent_at
 * @property bool $published In the public archive; only meaningful once sent
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read User $user
 * @property-read Collection<int, NewsletterItem> $items
 * @property-read Collection<int, NewsletterDelivery> $deliveries
 */
class NewsletterEdition extends Model
{
    public const string DRAFT = 'draft';
    public const string SENT = 'sent';

    public const int MAX_FREE_TEXT = 5000;

    protected $fillable = ['user_id', 'number', 'status', 'subject', 'free_text', 'secondary_text', 'header_image', 'header_image_ext', 'header_image_width', 'header_image_height', 'snapshot', 'html', 'text', 'sent_at', 'published'];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'header_image_width' => 'integer',
            'header_image_height' => 'integer',
            'snapshot' => 'array',
            'sent_at' => 'datetime',
            'published' => 'boolean',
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
     * The links in their arranged order, by default the order they were added.
     * @return HasMany<NewsletterItem, $this>
     */
    public function items(): HasMany
    {
        $items = $this->hasMany(NewsletterItem::class, 'edition_id');
        $items->getQuery()->orderBy('position')->orderBy('id');

        return $items;
    }

    /**
     * Store a new order for the links: the named URLs in the given order, then the links the list does not name
     * in their current order. URLs that are not in this edition are ignored, and positions are renumbered 1..n.
     * @param list<string> $urls
     */
    public function arrange(array $urls): void
    {
        DB::transaction(function () use ($urls) {
            /** @var Collection<string, NewsletterItem> $items */
            $items = $this->items()->get()->keyBy('url');
            $position = 0;

            foreach ($urls as $url) {
                $item = $items->pull($url);
                if ($item instanceof NewsletterItem) {
                    $item->update(['position' => ++$position]);
                }
            }

            // Whatever the list did not name keeps its current order, after the named links
            foreach ($items as $item) {
                $item->update(['position' => ++$position]);
            }
        });
    }

    /**
     * @return HasMany<NewsletterDelivery, $this>
     */
    public function deliveries(): HasMany
    {
        return $this->hasMany(NewsletterDelivery::class, 'edition_id');
    }
}
