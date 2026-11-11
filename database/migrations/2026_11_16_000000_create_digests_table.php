<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A user's digests, up to ten, each with its own schedule, tags and summary choice. The weekday is kept for daily
 * rows too. schedule_saved_at stops a due time before the last schedule change from being sent late.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::create('digests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 50);
            $table->string('frequency', 10)->default('daily');
            $table->unsignedTinyInteger('weekday')->default(1);
            $table->unsignedTinyInteger('hour')->default(7);
            $table->json('tags');
            $table->boolean('ai_summary')->default(false);
            $table->boolean('enabled')->default(true);
            $table->timestamp('schedule_saved_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('digests');
    }
};
