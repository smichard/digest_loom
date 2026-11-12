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
        Schema::dropIfExists('custom_links');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::create('custom_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('post_url', 2048);
            $table->string('post_hash', 40);
            $table->string('url', 2048);
            $table->string('label', 50)->nullable();
            $table->integer('position')->default(0);
            $table->timestamps();

            $table->index(['user_id', 'post_hash']);
        });
    }
};
