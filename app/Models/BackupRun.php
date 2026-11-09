<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * The outcome of one backup, verification or restore run.
 *
 * @property int $id
 * @property string $kind
 * @property string $status
 * @property Carbon $started_at
 * @property Carbon|null $finished_at
 * @property string|null $object_name
 * @property int|null $size_bytes
 * @property string|null $error
 */
class BackupRun extends Model
{
    public const string BACKUP = 'backup';
    public const string VERIFY = 'verify';
    public const string RESTORE = 'restore';

    public const string RUNNING = 'running';
    public const string SUCCEEDED = 'succeeded';
    public const string FAILED = 'failed';

    public $timestamps = false;

    protected $fillable = ['kind', 'status', 'started_at', 'finished_at', 'object_name', 'size_bytes', 'error'];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'size_bytes' => 'integer',
        ];
    }

    public static function start(string $kind): self
    {
        return self::query()->create(['kind' => $kind, 'status' => self::RUNNING, 'started_at' => now()]);
    }

    public function succeed(?string $objectName = null, ?int $sizeBytes = null): void
    {
        $this->update(['status' => self::SUCCEEDED, 'finished_at' => now(), 'object_name' => $objectName, 'size_bytes' => $sizeBytes]);
    }

    public function fail(string $error): void
    {
        $this->update(['status' => self::FAILED, 'finished_at' => now(), 'error' => mb_substr($error, 0, 1000)]);
    }
}
