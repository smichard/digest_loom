<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * An address on a user's newsletter list. It gets editions only once it confirmed through the link of its
 * confirmation mail. The token is stored as a SHA-256 hash.
 *
 * @property int $id
 * @property int $user_id
 * @property string $email
 * @property string $status
 * @property string|null $token_hash
 * @property Carbon|null $token_expires_at
 * @property Carbon|null $last_invited_at
 * @property Carbon|null $confirmed_at
 * @property Carbon|null $unsubscribed_at
 * @property string $source 'owner' or 'signup'
 * @property string|null $consent_source
 * @property Carbon|null $consented_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read User $user
 */
class NewsletterRecipient extends Model
{
    public const string PENDING = 'pending';
    public const string CONFIRMED = 'confirmed';
    public const string UNSUBSCRIBED = 'unsubscribed';

    protected $fillable = ['user_id', 'email', 'status', 'token_hash', 'token_expires_at', 'last_invited_at', 'confirmed_at', 'unsubscribed_at', 'source', 'consent_source', 'consented_at'];
    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return [
            'token_expires_at' => 'datetime',
            'last_invited_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'unsubscribed_at' => 'datetime',
            'consented_at' => 'datetime',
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
