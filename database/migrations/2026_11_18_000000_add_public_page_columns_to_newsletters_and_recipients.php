<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The public newsletter page: the header image (base path without width, its extension and the size of its largest stored width) and where a recipient
 * came from, with the consent given on the sign-up page. Existing recipients were all added by their owner.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('newsletters', function (Blueprint $table) {
            $table->string('header_image', 200)->nullable();
            $table->string('header_image_ext', 4)->nullable();
            $table->unsignedSmallInteger('header_image_width')->nullable();
            $table->unsignedSmallInteger('header_image_height')->nullable();
        });

        Schema::table('newsletter_recipients', function (Blueprint $table) {
            // 'owner' or 'signup'
            $table->string('source', 10)->default('owner');
            $table->string('consent_source', 300)->nullable();
            $table->timestamp('consented_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('newsletter_recipients', function (Blueprint $table) {
            $table->dropColumn(['source', 'consent_source', 'consented_at']);
        });

        Schema::table('newsletters', function (Blueprint $table) {
            $table->dropColumn(['header_image', 'header_image_ext', 'header_image_width', 'header_image_height']);
        });
    }
};
