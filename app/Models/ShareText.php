<?php

namespace App\Models;

use App\Share\Network;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * The AI-generated text of a share list entry for one network.
 *
 * @property int $id
 * @property int $shared_post_id
 * @property SharedPost $sharedPost
 * @property Network $network
 * @property string|null $text
 * @property string $status
 * @property string|null $error
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class ShareText extends Model
{
    public const string PENDING = 'pending';
    public const string READY = 'ready';
    public const string FAILED = 'failed';

    protected $fillable = ['shared_post_id', 'network', 'text', 'status', 'error'];
    protected $visible = ['text', 'status', 'error'];

    protected function casts(): array
    {
        return [
            'network' => Network::class,
        ];
    }

    /**
     * @return BelongsTo<SharedPost, $this>
     */
    public function sharedPost(): BelongsTo
    {
        return $this->belongsTo(SharedPost::class);
    }
}
