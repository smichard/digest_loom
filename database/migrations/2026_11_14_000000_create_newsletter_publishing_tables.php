<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A newsletter's name, introduction and public archive toggle, its current and retired handles, and whether each
 * edition is in the public archive. Templates lose their title: every edition is headed with the newsletter name.
 * The unique index on handle covers current and retired handles alike, so it is
 * the whole uniqueness rule, including the reservation after a rename.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::create('newsletters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->text('introduction');
            $table->boolean('archive_public')->default(false);
            $table->timestamps();
        });

        Schema::create('newsletter_handles', function (Blueprint $table) {
            $table->id();
            $table->string('handle', 40)->unique();
            $table->foreignId('newsletter_id')->constrained()->cascadeOnDelete();
            // Null for the current handle; a retired handle stays reserved for 90 days
            $table->timestamp('retired_at')->nullable();
            $table->timestamps();
        });
        // Exactly one current handle per newsletter
        DB::statement('CREATE UNIQUE INDEX newsletter_handles_one_current ON newsletter_handles (newsletter_id) WHERE retired_at IS NULL');

        Schema::table('newsletter_editions', function (Blueprint $table) {
            $table->boolean('published')->default(true);
        });

        Schema::table('newsletter_templates', function (Blueprint $table) {
            $table->dropColumn('title');
        });
    }

    public function down(): void
    {
        Schema::table('newsletter_templates', function (Blueprint $table) {
            $table->string('title', 150)->default('Newsletter');
        });
        Schema::table('newsletter_editions', function (Blueprint $table) {
            $table->dropColumn('published');
        });
        Schema::dropIfExists('newsletter_handles');
        Schema::dropIfExists('newsletters');
    }
};
