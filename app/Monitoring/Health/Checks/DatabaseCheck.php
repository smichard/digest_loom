<?php

namespace App\Monitoring\Health\Checks;

use App\Monitoring\Health\CheckResult;
use App\Monitoring\Health\HealthCheck;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The database can be read and written: a read and an upsert into the cache table.
 */
class DatabaseCheck implements HealthCheck
{
    public function run(): array
    {
        try {
            DB::select('SELECT 1');
            DB::table((string) config('cache.stores.database.table', 'cache'))->upsert(
                [['key' => 'health:write', 'value' => (string) time(), 'expiration' => time() + 3600]],
                ['key'],
                ['value', 'expiration'],
            );
        } catch (Throwable $exception) {
            // The error may name paths or settings, so it only goes to the log
            Log::warning('Health check: database not writable', ['error' => $exception->getMessage()]);
            return ['database' => new CheckResult(CheckResult::FAILING, 'The database cannot be read or written')];
        }

        return ['database' => new CheckResult(CheckResult::OK, 'Readable and writable')];
    }
}
