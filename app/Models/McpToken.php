<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A user's personal MCP token. Only its hash and last four characters are stored; the token itself is shown once.
 *
 * @property int $id
 * @property int $user_id
 * @property User $user
 * @property string $token_hash
 * @property string $hint
 * @property bool $enabled
 * @property Carbon $issued_at
 * @property Carbon|null $last_used_at
 */
class McpToken extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'token_hash', 'hint', 'enabled', 'issued_at', 'last_used_at'];
    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'issued_at' => 'datetime',
            'last_used_at' => 'datetime',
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
