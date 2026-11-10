<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Post links were limited to 250 characters, which SQLite never enforced. PostgreSQL refuses longer ones, and the
 * feed then can't be refreshed at all, so it gets the 2048 of the starred and shared copies. Titles are shortened to
 * 250 characters by the parser.
 */
return new class extends Migration
{
    private const COLUMNS = ['url', 'guid'];

    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        foreach (self::COLUMNS as $column) {
            DB::statement("ALTER TABLE posts ALTER COLUMN {$column} TYPE varchar(2048)");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        foreach (self::COLUMNS as $column) {
            DB::statement("ALTER TABLE posts ALTER COLUMN {$column} TYPE varchar(250) USING left({$column}, 250)");
        }
    }
};
