<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * One identity provider user whose account was deleted here, waiting for the operator to remove it at the provider.
 * The row is a work item, not an archive: signing in again removes it, and so does marking it as removed. It holds
 * only the identity metadata the cleanup needs, never anything the account owned.
 *
 * @property int $id
 * @property string $auth_subject
 * @property string $provider_user_id
 * @property string|null $name
 * @property string|null $email
 * @property Carbon|null $last_signed_in_at
 * @property string $deleted_by
 * @property Carbon $created_at
 */
class SignInCleanup extends Model
{
    /** The account's owner deleted it */
    public const string BY_USER = 'user';
    /** An administrator deleted it in the console */
    public const string BY_ADMIN = 'admin';

    protected $table = 'sign_in_cleanups';

    public const ?string UPDATED_AT = null;

    protected $fillable = ['auth_subject', 'provider_user_id', 'name', 'email', 'last_signed_in_at', 'deleted_by'];

    protected function casts(): array
    {
        return [
            'last_signed_in_at' => 'datetime',
        ];
    }

    /**
     * The entry a deleted OIDC account leaves, filled before the account is deleted.
     */
    public static function forUser(User $user, string $deletedBy = self::BY_USER): self
    {
        return self::query()->create([
            'auth_subject' => $user->auth_subject,
            'provider_user_id' => self::providerUserId($user->auth_subject),
            'name' => $user->name,
            'email' => $user->email,
            'last_signed_in_at' => $user->last_login_at,
            'deleted_by' => $deletedBy,
        ]);
    }

    /**
     * The provider's user ID, the part after the issuer: "https://idp.example/realms/rss|1234567890" → "1234567890".
     * The app builds auth_subject in exactly that shape and provider IDs contain no "|".
     */
    public static function providerUserId(string $authSubject): string
    {
        return Str::afterLast($authSubject, '|');
    }

    /**
     * Only entries whose identity has no account: a returning sign-in must never be offered for removal.
     * @return Builder<static>
     */
    public static function withoutAccount(): Builder
    {
        $query = self::query();
        $query->whereNotIn('auth_subject', User::query()->select('auth_subject'));

        return $query;
    }
}
