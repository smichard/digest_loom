<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The Paddle subscription of an account, as last reported by Paddle's webhooks. One row per user: a new subscription
 * replaces the row. The plan is derived from it on every request.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('paddle_subscription_id', 50)->unique();
            $table->string('status', 20);
            $table->string('price_id', 50)->nullable();
            $table->timestamp('current_period_ends_at')->nullable();
            $table->timestamp('scheduled_cancel_at')->nullable();
            // Paddle's occurred_at of the last applied event, with microseconds, so a late older event can't override it
            $table->timestamp('last_event_at', 6);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
