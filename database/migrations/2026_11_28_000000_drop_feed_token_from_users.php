<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * The personal token feed at /favorites?token=… is gone, so the tokens have no use. Rolling back re-adds the column and
 * gives every account a new token: the old ones are not stored anywhere and can't come back.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['feed_token']);
            $table->dropColumn('feed_token');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('feed_token', 40)->nullable()->unique();
        });

        $tokens = [];
        foreach (DB::table('users')->pluck('id') as $id) {
            do {
                $token = Str::random(40);
            } while (in_array($token, $tokens, true));
            $tokens[] = $token;
            DB::table('users')->where('id', $id)->update(['feed_token' => $token]);
        }
    }
};
