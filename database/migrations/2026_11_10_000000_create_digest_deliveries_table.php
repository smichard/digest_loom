<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per user and digest period. The unique (user_id, period_start) makes sure a period is sent at most once.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::create('digest_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // The due time in UTC
            $table->timestamp('period_start');
            $table->string('status', 20);
            $table->unsignedInteger('item_count')->default(0);
            $table->boolean('summary_included')->default(false);
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'period_start']);
            $table->index(['user_id', 'status', 'period_start']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('digest_deliveries');
    }
};
