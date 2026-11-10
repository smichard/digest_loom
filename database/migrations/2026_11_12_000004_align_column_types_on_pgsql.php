<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Column types that SQLite never enforced, made to fit the stored values on PostgreSQL. Rebuilding the tables on
 * SQLite would cascade into the rows that reference them, and SQLite stores the values as they are anyway.
 */
return new class extends Migration
{
    /** Created as timestamps, but they have always held Unix times */
    private const UNIX_TIMES = [
        'feeds' => ['last_fetched_at', 'last_accessed_at'],
        'posts' => ['published_at'],
    ];

    /** Written with microseconds (Subscription::$dateFormat), which a timestamp without precision rounds away */
    private const MICROSECOND_TIMES = [
        'subscriptions' => ['current_period_ends_at', 'scheduled_cancel_at', 'created_at', 'updated_at'],
    ];

    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        foreach (self::UNIX_TIMES as $table => $columns) {
            foreach ($columns as $column) {
                DB::statement("ALTER TABLE {$table} ALTER COLUMN {$column} TYPE bigint USING extract(epoch FROM {$column})::bigint");
            }
        }
        foreach (self::MICROSECOND_TIMES as $table => $columns) {
            foreach ($columns as $column) {
                DB::statement("ALTER TABLE {$table} ALTER COLUMN {$column} TYPE timestamp(6) without time zone");
            }
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        foreach (self::UNIX_TIMES as $table => $columns) {
            foreach ($columns as $column) {
                DB::statement("ALTER TABLE {$table} ALTER COLUMN {$column} TYPE timestamp(0) without time zone USING to_timestamp({$column})");
            }
        }
        foreach (self::MICROSECOND_TIMES as $table => $columns) {
            foreach ($columns as $column) {
                DB::statement("ALTER TABLE {$table} ALTER COLUMN {$column} TYPE timestamp(0) without time zone");
            }
        }
    }
};
