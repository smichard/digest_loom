<?php

namespace App\Http\Controllers;

use App\Backups\BackupCreator;
use App\Backups\BackupReader;
use App\Backups\Backups;
use App\Models\AdminAuditEntry;
use App\Models\BackupRun;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Response;
use Throwable;

/**
 * The console's Backups tab: recent runs, the stored backups and "Back up now". Only when backups are configured,
 * 404 otherwise. A requested backup is started by the scheduler (routes/console.php), not by a queued job, because
 * a backup can run longer than the queue allows. Restoring stays on the command line.
 */
class AdminBackupController extends Controller
{
    /** Set by "Back up now", pulled by the scheduler entry that starts the backup */
    public const string REQUESTED = 'backup:requested';

    public const string BUSY = 'A backup is already requested or running.';

    public function show(): Response
    {
        abort_unless(Backups::configured(), 404);

        return AdminController::render('backups', ['backupState' => fn () => self::state()]);
    }

    /**
     * The stored backups, newest first, or the storage's error instead. A request of its own, so a slow or
     * unreachable storage doesn't hold up the tab.
     */
    public function stored(BackupReader $reader): JsonResponse
    {
        abort_unless(Backups::configured(), 404);

        try {
            $backups = [];
            foreach ($reader->list() as $name => $backup) {
                $backups[] = ['name' => $name, 'size' => $backup['size'], 'created_at' => $backup['time']->toIso8601String()];
            }
        } catch (Throwable $exception) {
            return response()->json(['backups' => null, 'error' => "The backup storage can't be read: " . mb_substr(trim($exception->getMessage()), 0, 500)]);
        }

        return response()->json(['backups' => $backups, 'error' => null]);
    }

    /**
     * Request a backup, which the scheduler starts within a minute. Refused while one is requested or running.
     */
    public function store(Request $request): JsonResponse
    {
        abort_unless(Backups::configured(), 404);
        if (self::busy()) {
            throw ValidationException::withMessages(['backup' => self::BUSY]);
        }

        /** @var User $admin */
        $admin = $request->user();
        DB::transaction(function () use ($request, $admin): void {
            AdminAuditEntry::record($admin, null, AdminAuditEntry::BACKUP_REQUESTED, [], $request->ip());
            Cache::forever(self::REQUESTED, true);
        });

        return response()->json(['backupState' => self::state()]);
    }

    /**
     * The newest 50 runs and whether a backup is requested or running.
     * @return array<string, mixed>
     */
    protected static function state(): array
    {
        return [
            'runs' => BackupRun::query()->latest('started_at')->latest('id')->limit(50)->get()->map(fn (BackupRun $run) => [
                'id' => $run->id,
                'kind' => $run->kind,
                'status' => $run->status,
                'started_at' => $run->started_at->toIso8601String(),
                'finished_at' => $run->finished_at?->toIso8601String(),
                'object_name' => $run->object_name,
                'size_bytes' => $run->size_bytes,
                'error' => $run->error,
            ])->all(),
            'requested' => Cache::has(self::REQUESTED),
            'running' => self::running(),
        ];
    }

    protected static function busy(): bool
    {
        return Cache::has(self::REQUESTED) || self::running();
    }

    /**
     * A backup or restore is recorded as running, or holds the backup lock.
     */
    protected static function running(): bool
    {
        if (BackupRun::query()->where('status', BackupRun::RUNNING)->exists()) {
            return true;
        }
        $lock = Cache::lock(BackupCreator::LOCK, 10);
        if (!$lock->get()) {
            return true;
        }
        $lock->release();

        return false;
    }
}
