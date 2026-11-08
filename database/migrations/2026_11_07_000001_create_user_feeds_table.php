<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // A user's view of a shared feed: their name, colour, tags, hidden flag and favicon site
        Schema::create('user_feeds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('feed_id')->constrained()->cascadeOnDelete();
            $table->string('name', 250);
            $table->string('color', 50)->default('');
            $table->json('tags');
            $table->boolean('hidden')->default(false);
            $table->string('site', 250)->default('');
            $table->integer('position');
            $table->timestamps();

            $table->unique(['user_id', 'feed_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_feeds');
    }
};
