<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * An address that unsubscribed from a user's newsletter, kept as a keyed hash so it stays suppressed after the
 * recipient row is removed.
 *
 * @property int $id
 * @property int $user_id
 * @property string $email_hash
 * @property Carbon|null $created_at
 */
class NewsletterSuppression extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'email_hash'];

    /**
     * The HMAC of a normalized address with APP_KEY.
     */
    public static function hash(string $email): string
    {
        return hash_hmac('sha256', $email, (string) config('app.key'));
    }
}
