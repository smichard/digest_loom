<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The account's Paddle customer, created on the first checkout. Not unique: account emails aren't unique, and Paddle
 * keeps one customer per email, so two accounts with the same address share it.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('paddle_customer_id', 50)->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['paddle_customer_id']);
            $table->dropColumn('paddle_customer_id');
        });
    }
};
