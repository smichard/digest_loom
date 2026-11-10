<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Each user's newsletter: templates, numbered editions with their links, recipients, suppressed addresses and one
 * delivery per edition and recipient. The unique indexes carry the rules: one draft per user, each link in at most
 * one edition of a user, and at most one delivery per edition and recipient.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::create('newsletter_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->string('name', 100);
            $table->string('title', 150);
            $table->text('header');
            $table->text('footer');
            $table->string('accent_color', 7);
            $table->string('layout', 10);
            $table->timestamps();

            $table->index(['user_id', 'position']);
        });

        Schema::create('newsletter_editions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->string('status', 10);
            $table->string('subject', 200);
            $table->text('free_text');
            $table->foreignId('template_id')->nullable()->constrained('newsletter_templates')->nullOnDelete();
            // The template values and items as sent, and the documents rendered from them
            $table->json('snapshot')->nullable();
            $table->longText('html')->nullable();
            $table->longText('text')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'number']);
        });
        // Exactly one current edition per user
        DB::statement("CREATE UNIQUE INDEX newsletter_editions_one_draft ON newsletter_editions (user_id) WHERE status = 'draft'");

        Schema::create('newsletter_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('edition_id')->constrained('newsletter_editions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('url', 2048);
            $table->text('title');
            $table->text('description');
            $table->string('feed_name')->default('');
            $table->string('thumbnail')->default('');
            $table->unsignedInteger('position');
            $table->timestamps();

            // Each link in at most one of the user's editions, current or sent
            $table->unique(['user_id', 'url']);
            $table->index(['edition_id', 'position']);
        });

        Schema::create('newsletter_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Trimmed and lower-cased
            $table->string('email', 254);
            $table->string('status', 15);
            $table->string('token_hash', 64)->nullable()->index();
            $table->timestamp('token_expires_at')->nullable();
            $table->timestamp('last_invited_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('unsubscribed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'email']);
        });

        Schema::create('newsletter_suppressions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // HMAC-SHA256 of the normalized address with APP_KEY
            $table->string('email_hash', 64);
            $table->timestamp('created_at')->nullable();

            $table->unique(['user_id', 'email_hash']);
        });

        Schema::create('newsletter_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('edition_id')->constrained('newsletter_editions')->cascadeOnDelete();
            $table->foreignId('recipient_id')->nullable()->constrained('newsletter_recipients')->nullOnDelete();
            // The address at send time, for the job only; cleared once sent
            $table->string('email', 254)->nullable();
            $table->string('status', 10);
            $table->string('error', 500)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->unique(['edition_id', 'recipient_id']);
            $table->index(['edition_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('newsletter_deliveries');
        Schema::dropIfExists('newsletter_suppressions');
        Schema::dropIfExists('newsletter_recipients');
        Schema::dropIfExists('newsletter_items');
        Schema::dropIfExists('newsletter_editions');
        Schema::dropIfExists('newsletter_templates');
    }
};
