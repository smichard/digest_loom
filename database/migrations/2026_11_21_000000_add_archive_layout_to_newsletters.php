<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * How the public page shows the published editions: as a list or as a gallery of cards.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('newsletters', function (Blueprint $table) {
            $table->string('archive_layout', 10)->default('list');
        });
    }

    public function down(): void
    {
        Schema::table('newsletters', function (Blueprint $table) {
            $table->dropColumn('archive_layout');
        });
    }
};
