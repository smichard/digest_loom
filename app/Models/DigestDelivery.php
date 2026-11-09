<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A user's digest of one period. Inserted as pending by rss:send-digests; the unique (user_id, period_start)
 * makes sure each period is queued and sent at most once.
 *
 * @property int $id
 * @property int $user_id
 * @property Carbon $period_start
 * @property string $status
 * @property int $item_count
 * @property bool $summary_included
 * @property Carbon|null $sent_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read User $user
 */
class DigestDelivery extends Model
{
    public const string PENDING = 'pending';
    public const string SENT = 'sent';
    public const string SKIPPED_EMPTY = 'skipped_empty';
    public const string FAILED = 'failed';

    protected $fillable = ['user_id', 'period_start', 'status', 'item_count', 'summary_included', 'sent_at'];

    protected function casts(): array
    {
        return [
            'period_start' => 'datetime',
            'summary_included' => 'boolean',
            'sent_at' => 'datetime',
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
