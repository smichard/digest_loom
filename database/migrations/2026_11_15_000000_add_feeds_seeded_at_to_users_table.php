<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The marker that an account got its starter feeds. Every account that exists now counts as seeded, so only accounts
 * created after the upgrade are seeded.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('feeds_seeded_at')->nullable();
        });

        DB::table('users')->update(['feeds_seeded_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('feeds_seeded_at');
        });
    }
};
