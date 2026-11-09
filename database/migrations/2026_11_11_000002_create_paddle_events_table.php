<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The Paddle webhook events already processed, so a redelivery changes nothing. No payload is kept, to keep personal
 * and payment data out of the database.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::create('paddle_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_id', 100)->unique();
            $table->string('event_type', 100);
            $table->timestamp('occurred_at', 6);
            $table->timestamp('processed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paddle_events');
    }
};
