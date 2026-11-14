<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An account's optional public page of its starred posts: the permanent random ID of its address (made the first time
 * the page is turned on), the switches of the page and of its public feed, and the layout. One row per user, made on the
 * first save in the Favorites menu.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::create('favorites_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('public_id', 12)->nullable()->unique();
            $table->boolean('is_public')->default(false);
            $table->boolean('feed_public')->default(false);
            $table->string('layout', 20)->default('list');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('favorites_pages');
    }
};
