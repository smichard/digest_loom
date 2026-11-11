<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Deliveries belong to a digest, so two digests of one user can be due at the same time. The column is nullable
 * only for the data migration that follows, which gives every kept delivery its digest.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('digest_deliveries', function (Blueprint $table) {
            $table->foreignId('digest_id')->nullable()->constrained()->cascadeOnDelete();
        });

        Schema::table('digest_deliveries', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'period_start']);
            $table->unique(['digest_id', 'period_start']);
        });
    }

    public function down(): void
    {
        // One row per user and period again: keep the first delivery of each
        $keep = DB::table('digest_deliveries')->selectRaw('MIN(id)')->groupBy('user_id', 'period_start');
        DB::table('digest_deliveries')->whereNotIn('id', $keep)->delete();

        Schema::table('digest_deliveries', function (Blueprint $table) {
            $table->dropUnique(['digest_id', 'period_start']);
            $table->dropConstrainedForeignId('digest_id');
            $table->unique(['user_id', 'period_start']);
        });
    }
};
