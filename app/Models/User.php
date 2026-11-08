<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * A person who can sign in: the local account from the environment, or an OIDC account.
 *
 * @property int $id
 * @property string $name
 * @property string|null $email
 * @property string $auth_provider
 * @property string $auth_subject
 * @property string $feed_token
 * @property string|null $remember_token
 * @property Carbon|null $last_login_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    public const string LOCAL = 'local';
    public const string OIDC = 'oidc';

    protected $fillable = ['name', 'email', 'auth_provider', 'auth_subject', 'feed_token', 'last_login_at'];
    protected $hidden = ['remember_token', 'feed_token'];

    protected function casts(): array
    {
        return [
            'last_login_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            $user->feed_token = $user->feed_token ?: self::newFeedToken();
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
     * @return HasMany<Setting, $this>
     */
    public function settings(): HasMany
    {
        return $this->hasMany(Setting::class);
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
     * account or changing its password signs out its browsers.
     */
    public function getAuthPassword(): string
    {
        if ($this->auth_provider !== self::LOCAL) {
            return '';
        }

        return hash('sha256', config('rss_auth.username') . "\0" . (config('rss_auth.password_hash') ?: config('rss_auth.password')));
    }
}
