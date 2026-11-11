<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Each user's personal MCP token, stored as a SHA-256 hash with the last four characters as a hint. `enabled` is the
 * user's own on/off switch for MCP access; the token is kept while it is off.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::create('mcp_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->string('hint', 4);
            $table->boolean('enabled')->default(true);
            $table->timestamp('issued_at');
            $table->timestamp('last_used_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mcp_tokens');
    }
};
