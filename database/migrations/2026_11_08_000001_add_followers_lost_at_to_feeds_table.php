<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When a feed lost its last follower, so rss:prune-unfollowed-feeds can remove it after a grace period.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('feeds', function (Blueprint $table) {
            $table->timestamp('followers_lost_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('feeds', function (Blueprint $table) {
            $table->dropColumn('followers_lost_at');
        });
    }
};
