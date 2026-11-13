<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The newsletter owner as author: a name, a LinkedIn profile address and a profile picture (base path without size and its extension).
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('newsletters', function (Blueprint $table) {
            $table->string('author_name', 60)->nullable();
            $table->string('author_linkedin', 200)->nullable();
            $table->string('author_picture', 200)->nullable();
            $table->string('author_picture_ext', 4)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('newsletters', function (Blueprint $table) {
            $table->dropColumn(['author_name', 'author_linkedin', 'author_picture', 'author_picture_ext']);
        });
    }
};
