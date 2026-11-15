<?php

namespace App\Models;

use App\Mail\MailUrl;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A user's public page of starred posts: its permanent random ID (made the first time the page is turned on), whether
 * the page and its feed are public, and the layout. Created on the first save in the Favorites menu.
 *
 * @property int $id
 * @property int $user_id
 * @property string|null $public_id
 * @property bool $is_public
 * @property bool $feed_public
 * @property string $layout "list", "cards", "two-column" or "grid"
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read User $user
 */
class FavoritesPage extends Model
{
    public const string LAYOUT_LIST = 'list';
    public const string LAYOUT_CARDS = 'cards';
    public const string LAYOUT_TWO_COLUMN = 'two-column';
    public const string LAYOUT_GRID = 'grid';
    /** @var list<string> */
    public const array LAYOUTS = [self::LAYOUT_LIST, self::LAYOUT_CARDS, self::LAYOUT_TWO_COLUMN, self::LAYOUT_GRID];
    /** Articles per page by layout: 12 and 24 fill whole rows of 1, 2, 3 and 4 cards @var array<string, int> */
    public const array PER_PAGE = [self::LAYOUT_LIST => 30, self::LAYOUT_CARDS => 12, self::LAYOUT_TWO_COLUMN => 12, self::LAYOUT_GRID => 24];

    protected $fillable = ['user_id', 'is_public', 'feed_public', 'layout'];

    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
            'feed_public' => 'boolean',
        ];
    }

    /**
     * The number of articles per page in this page's layout.
     */
    public function perPage(): int
    {
        return self::PER_PAGE[$this->layout] ?? self::PER_PAGE[self::LAYOUT_LIST];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The page's address on APP_URL, or null while it has no ID.
     */
    public function url(): ?string
    {
        return $this->public_id === null ? null : MailUrl::to($this->public_id . '/favorites');
    }

    /**
     * The public feed's address on APP_URL, or null while the page has no ID.
     */
    public function feedUrl(): ?string
    {
        return $this->public_id === null ? null : MailUrl::to($this->public_id . '/favorites.xml');
    }

    /**
     * A new random ID of 12 characters [a-z0-9], not used by another page.
     */
    public static function newPublicId(): string
    {
        do {
            $id = Newsletter::newPublicId();
        } while (self::query()->where('public_id', $id)->exists());

        return $id;
    }

    /**
     * Make the page's ID the first time it is needed. It never changes afterwards.
     */
    public function ensurePublicId(): void
    {
        if ($this->public_id === null) {
            $this->forceFill(['public_id' => self::newPublicId()])->save();
        }
    }
}
