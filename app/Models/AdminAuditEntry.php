<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * One administrator action. Append-only: the model refuses updates and deletes, and no route changes the table.
 *
 * @property int $id
 * @property Carbon $created_at
 * @property int|null $admin_user_id
 * @property string $admin_name
 * @property string|null $admin_email
 * @property int|null $target_user_id
 * @property string|null $target_name
 * @property string|null $target_email
 * @property string $action
 * @property array<string, mixed>|null $details
 * @property string|null $ip
 */
class AdminAuditEntry extends Model
{
    public const string SUSPENDED = 'suspended';
    public const string UNSUSPENDED = 'unsuspended';
    public const string COMP_GRANTED = 'comp_granted';
    public const string COMP_REMOVED = 'comp_removed';
    public const string LIMIT_SET = 'limit_set';
    public const string LIMIT_CLEARED = 'limit_cleared';
    public const string DELETED = 'deleted';
    public const string BACKUP_REQUESTED = 'backup_requested';
    public const string SIGN_IN_REMOVED = 'sign_in_removed';

    protected $table = 'admin_audit_log';

    public const ?string UPDATED_AT = null;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'details' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Audit entries cannot be changed.'));
        static::deleting(fn () => throw new LogicException('Audit entries cannot be deleted.'));
    }

    /**
     * Record an action of the admin, on a target account or, for a backup request, none.
     * @param array<string, mixed> $details The reason, or the field with its old and new value
     */
    public static function record(User $admin, ?User $target, string $action, array $details, ?string $ip): self
    {
        return self::query()->create([
            'admin_user_id' => $admin->id,
            'admin_name' => $admin->name,
            'admin_email' => $admin->email,
            'target_user_id' => $target?->id,
            'target_name' => $target?->name,
            'target_email' => $target?->email,
            'action' => $action,
            'details' => $details === [] ? null : $details,
            'ip' => $ip,
        ]);
    }
}
