<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One message of an edition to one recipient. The unique (edition_id, recipient_id) and the claim from pending to
 * sending make sure it is sent at most once.
 *
 * @property int $id
 * @property int $edition_id
 * @property int|null $recipient_id
 * @property string|null $email
 * @property string $status
 * @property string|null $error
 * @property Carbon|null $sent_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read NewsletterEdition $edition
 * @property-read NewsletterRecipient|null $recipient
 */
class NewsletterDelivery extends Model
{
    public const string PENDING = 'pending';
    public const string SENDING = 'sending';
    public const string SENT = 'sent';
    public const string FAILED = 'failed';

    protected $fillable = ['edition_id', 'recipient_id', 'email', 'status', 'error', 'sent_at'];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<NewsletterEdition, $this>
     */
    public function edition(): BelongsTo
    {
        return $this->belongsTo(NewsletterEdition::class, 'edition_id');
    }

    /**
     * @return BelongsTo<NewsletterRecipient, $this>
     */
    public function recipient(): BelongsTo
    {
        return $this->belongsTo(NewsletterRecipient::class, 'recipient_id');
    }
}
