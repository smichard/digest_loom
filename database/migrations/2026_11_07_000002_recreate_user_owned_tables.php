<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Stars, share list and settings now belong to a user. Upgrades start blank: the old installation-wide
 * rows and the starred thumbnail copies are dropped, not assigned to anyone.
 */
return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::dropIfExists('starred_posts');
        Schema::dropIfExists('shared_posts');
        Schema::dropIfExists('settings');
        Storage::disk('public')->deleteDirectory('starred');
        Storage::disk('public')->deleteDirectory('shared');

        Schema::create('starred_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $this->postColumns($table);
            $table->integer('starred_at')->index();
            $table->timestamps();

            $table->unique(['user_id', 'url']);
        });

        Schema::create('shared_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $this->postColumns($table);
            $table->text('text')->nullable();
            $table->string('status', 20)->default('pending');
            $table->string('error', 500)->nullable();
            $table->integer('shared_at')->index();
            $table->timestamps();

            $table->unique(['user_id', 'url']);
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('key', 100);
            $table->text('value');
            $table->timestamps();

            $table->primary(['user_id', 'key']);
        });
    }

    /**
     * Reverse the migrations: the earlier, installation-wide table shapes, without data.
     */
    public function down(): void
    {
        Schema::dropIfExists('starred_posts');
        Schema::dropIfExists('shared_posts');
        Schema::dropIfExists('settings');

        Schema::create('starred_posts', function (Blueprint $table) {
            $table->id();
            $this->postColumns($table, uniqueUrl: true);
            $table->integer('starred_at')->index();
            $table->timestamps();
        });

        Schema::create('shared_posts', function (Blueprint $table) {
            $table->id();
            $this->postColumns($table, uniqueUrl: true);
            $table->text('text')->nullable();
            $table->string('status', 20)->default('pending');
            $table->string('error', 500)->nullable();
            $table->integer('shared_at')->index();
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 100)->primary();
            $table->text('value');
            $table->timestamps();
        });
    }

    /**
     * The copy of a post kept by a star or share entry.
     */
    protected function postColumns(Blueprint $table, bool $uniqueUrl = false): void
    {
        $url = $table->string('url', 2048);
        if ($uniqueUrl) {
            $url->unique();
        }
        $table->string('title', 1000);
        $table->text('description');
        $table->integer('published_at')->default(0);
        $table->string('thumbnail')->default('');
        $table->string('source', 250)->default('');
        $table->json('feed');
        $table->json('feeds');
    }
};
