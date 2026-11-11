<?php

namespace App\Models;

use App\Feeds\StarterFeeds;
use App\Jobs\SeedStarterFeedsJob;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * A person who can sign in: the local account from the environment, an OIDC account, or an email account that signs
 * in by link. An email account's auth_subject is its normalized address.
 *
 * @property int $id
 * @property string $name
 * @property string|null $email
 * @property Carbon|null $email_verified_at
 * @property string $auth_provider
 * @property string $auth_subject
 * @property string $feed_token
 * @property string|null $remember_token
 * @property string|null $paddle_customer_id
 * @property bool $oidc_admin
 * @property Carbon|null $suspended_at
 * @property string|null $suspension_reason
 * @property string|null $comp_plan
 * @property int|null $limit_feeds
 * @property int|null $limit_starred
 * @property int|null $limit_shared
 * @property int|null $limit_ai_per_day
 * @property Carbon|null $last_login_at
 * @property Carbon|null $feeds_seeded_at When the starter feeds were added; set for accounts that predate them
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read int|null $feeds_count With withCount('feeds') or loadCount
 * @property-read int|null $starred_posts_count With withCount('starredPosts') or loadCount
 * @property-read Newsletter|null $newsletter
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    public const string LOCAL = 'local';
    public const string OIDC = 'oidc';
    public const string EMAIL = 'email';

    /** Every sign-in path and the RejectSuspended middleware refuse a suspended account with this */
    public const string SUSPENDED_MESSAGE = 'This account is suspended.';

    /** The columns of the limit overrides an administrator sets, by plan limit */
    public const array LIMIT_OVERRIDES = [
        'feeds' => 'limit_feeds',
        'starred' => 'limit_starred',
        'shared' => 'limit_shared',
        'ai_generations_per_day' => 'limit_ai_per_day',
    ];

    protected $fillable = ['name', 'email', 'email_verified_at', 'auth_provider', 'auth_subject', 'feed_token', 'last_login_at'];
    protected $hidden = ['remember_token', 'feed_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'feeds_seeded_at' => 'datetime',
            'oidc_admin' => 'boolean',
            'suspended_at' => 'datetime',
            'limit_feeds' => 'integer',
            'limit_starred' => 'integer',
            'limit_shared' => 'integer',
            'limit_ai_per_day' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            $user->feed_token = $user->feed_token ?: self::newFeedToken();
        });

        // Every sign-in method creates its account here; the job adds the starter feeds in the background
        static::created(function (User $user) {
            if (StarterFeeds::list() !== []) {
                SeedStarterFeedsJob::dispatch($user)->afterCommit();
            }
        });
    }

    /**
     * The user's feed list, in their order.
     * @return HasMany<UserFeed, $this>
     */
    public function feeds(): HasMany
    {
        $feeds = $this->hasMany(UserFeed::class);
        $feeds->getQuery()->orderBy('position');

        return $feeds;
    }

    /**
     * @return HasMany<StarredPost, $this>
     */
    public function starredPosts(): HasMany
    {
        return $this->hasMany(StarredPost::class);
    }

    /**
     * @return HasMany<SharedPost, $this>
     */
    public function sharedPosts(): HasMany
    {
        return $this->hasMany(SharedPost::class);
    }

    /**
     * The user's own links on posts, in the order they were added.
     * @return HasMany<CustomLink, $this>
     */
    public function customLinks(): HasMany
    {
        $links = $this->hasMany(CustomLink::class);
        $links->getQuery()->orderBy('position')->orderBy('id');

        return $links;
    }

    /**
     * @return HasOne<McpToken, $this>
     */
    public function mcpToken(): HasOne
    {
        return $this->hasOne(McpToken::class);
    }

    /**
     * The user's digests, in the order they were created.
     * @return HasMany<Digest, $this>
     */
    public function digests(): HasMany
    {
        $digests = $this->hasMany(Digest::class);
        $digests->getQuery()->orderBy('id');

        return $digests;
    }

    /**
     * @return HasMany<DigestDelivery, $this>
     */
    public function digestDeliveries(): HasMany
    {
        return $this->hasMany(DigestDelivery::class);
    }

    /**
     * The user's newsletter name and archive settings, once saved.
     * @return HasOne<Newsletter, $this>
     */
    public function newsletter(): HasOne
    {
        return $this->hasOne(Newsletter::class);
    }

    /**
     * The user's newsletter templates, in their order.
     * @return HasMany<NewsletterTemplate, $this>
     */
    public function newsletterTemplates(): HasMany
    {
        $templates = $this->hasMany(NewsletterTemplate::class);
        $templates->getQuery()->orderBy('position')->orderBy('id');

        return $templates;
    }

    /**
     * @return HasMany<NewsletterEdition, $this>
     */
    public function newsletterEditions(): HasMany
    {
        return $this->hasMany(NewsletterEdition::class);
    }

    /**
     * @return HasMany<NewsletterItem, $this>
     */
    public function newsletterItems(): HasMany
    {
        return $this->hasMany(NewsletterItem::class);
    }

    /**
     * @return HasMany<NewsletterRecipient, $this>
     */
    public function newsletterRecipients(): HasMany
    {
        return $this->hasMany(NewsletterRecipient::class);
    }

    /**
     * @return HasMany<NewsletterSuppression, $this>
     */
    public function newsletterSuppressions(): HasMany
    {
        return $this->hasMany(NewsletterSuppression::class);
    }

    /**
     * The account's Paddle subscription, when it ever had one.
     * @return HasOne<Subscription, $this>
     */
    public function subscription(): HasOne
    {
        return $this->hasOne(Subscription::class);
    }

    /**
     * @return HasMany<Setting, $this>
     */
    public function settings(): HasMany
    {
        return $this->hasMany(Setting::class);
    }

    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    public static function newFeedToken(): string
    {
        do {
            $token = Str::random(40);
        } while (self::query()->where('feed_token', $token)->exists());

        return $token;
    }

    /**
     * Laravel puts a hash of this into the remember cookie and, through auth.session, into the session. For the
     * local account it is a fingerprint of the configured username and password, so removing or renaming the
     * account or changing its password signs out its browsers. OIDC and email accounts have no password, so it is ''.
     */
    public function getAuthPassword(): string
    {
        if ($this->auth_provider !== self::LOCAL) {
            return '';
        }

        return hash('sha256', config('rss_auth.username') . "\0" . (config('rss_auth.password_hash') ?: config('rss_auth.password')));
    }
}
