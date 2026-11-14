<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The favorites page and its public feed got independent switches. Before, a feed switch left on while the page was off
 * served nothing; turn those off so the update makes nothing public that was hidden. Data only, so there is no way back.
 */
return new class () extends Migration {
    public function up(): void
    {
        DB::table('favorites_pages')->where('is_public', false)->where('feed_public', true)->update(['feed_public' => false]);
    }

    public function down(): void
    {
        // The switches that were turned off can't be told apart from ones the owner turned off, and needn't be
    }
};
