<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Single-use tokens of the links in account email (sign-in, email change). Only their SHA-256 is stored.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::create('account_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('purpose', 20);
            $table->string('email');
            // Null for a sign-in link of an address that has no account yet
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();

            $table->index(['purpose', 'email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_tokens');
    }
};
