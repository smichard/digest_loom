<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Email sign-in links no longer exist; a link sent before the upgrade must not work, so its token goes.
 */
return new class extends Migration {
    public function up(): void
    {
        DB::table('account_tokens')->where('purpose', 'sign_in')->delete();
    }

    public function down(): void
    {
        // Deleted tokens can't come back
    }
};
