<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A single-use token of a link in account email. The token itself is only in the link; the database keeps its
 * SHA-256, so a copy of the database can't be used to sign in.
 *
 * @property int $id
 * @property string $purpose
 * @property string $email
 * @property int|null $user_id
 * @property string $token_hash
 * @property Carbon $expires_at
 * @property Carbon|null $used_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class AccountToken extends Model
{
    public const string SIGN_IN = 'sign_in';
    public const string EMAIL_CHANGE = 'email_change';

    // How long a link of each purpose stays valid
    protected const array LIFETIME_MINUTES = [
        self::SIGN_IN => 15,
        self::EMAIL_CHANGE => 24 * 60,
    ];

    protected $fillable = ['purpose', 'email', 'user_id', 'token_hash', 'expires_at', 'used_at'];
    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    /**
     * Store a new token for the given purpose and target address and return the token for the link.
     * The user is null for a sign-in link of an address without an account.
     */
    public static function issue(string $purpose, string $email, ?User $user = null): string
    {
        $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        self::query()->create([
            'purpose' => $purpose,
            'email' => $email,
            'user_id' => $user?->id,
            'token_hash' => self::hash($token),
            'expires_at' => now()->addMinutes(self::LIFETIME_MINUTES[$purpose]),
        ]);

        return $token;
    }

    /**
     * The unused, unexpired token of this purpose, without using it up (for the page a link opens).
     */
    public static function findUsable(string $purpose, string $token): ?self
    {
        return self::usable($purpose, $token)->first();
    }

    /**
     * Use up the token and return it, or null when it is unknown, expired or already used. The check and the
     * marking are one conditional UPDATE, so of two concurrent confirmations only one succeeds.
     */
    public static function consume(string $purpose, string $token): ?self
    {
        $consumed = self::usable($purpose, $token)->update(['used_at' => now()]);

        return $consumed === 1 ? self::query()->where('token_hash', self::hash($token))->first() : null;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return Builder<static>
     */
    protected static function usable(string $purpose, string $token): Builder
    {
        return self::query()
            ->where('purpose', $purpose)
            ->where('token_hash', self::hash($token))
            ->where('expires_at', '>', now())
            ->where('used_at', null);
    }

    protected static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
