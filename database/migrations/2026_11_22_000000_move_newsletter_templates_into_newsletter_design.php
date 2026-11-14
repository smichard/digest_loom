<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One design per newsletter instead of up to four named templates: each user's first template becomes the design of
 * their newsletter (Cards stays Cards, anything else is List; the header text becomes the tagline), the other
 * templates and the per-edition choice are dropped. Sent editions keep their stored documents.
 *
 * down() restores the schema only: the templates and each draft's choice are not brought back.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('newsletters', function (Blueprint $table) {
            $table->string('design_template', 10)->default('list');
            $table->json('design_blocks')->nullable();
            $table->text('design_tagline')->nullable();
            $table->text('design_closing')->nullable();
            $table->text('design_footer')->nullable();
            $table->string('design_accent', 7)->default('#2563eb');
            $table->string('design_image')->nullable();
            $table->string('design_image_ext', 5)->nullable();
            $table->unsignedInteger('design_image_width')->nullable();
            $table->unsignedInteger('design_image_height')->nullable();
        });

        $templates = DB::table('newsletter_templates')->orderBy('user_id')->orderBy('position')->orderBy('id')->get()->unique('user_id');
        foreach ($templates as $template) {
            DB::table('newsletters')->where('user_id', $template->user_id)->update([
                'design_template' => $template->layout === 'cards' ? 'cards' : 'list',
                'design_tagline' => $template->header,
                'design_footer' => $template->footer,
                'design_accent' => preg_match('/^#[0-9a-f]{6}$/i', (string) $template->accent_color) ? strtolower($template->accent_color) : '#2563eb',
            ]);
        }

        Schema::table('newsletter_editions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('template_id');
        });
        $this->restoreOneDraftIndex();
        Schema::dropIfExists('newsletter_templates');
    }

    public function down(): void
    {
        Schema::create('newsletter_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->string('name', 100);
            $table->text('header');
            $table->text('footer');
            $table->string('accent_color', 7);
            $table->string('layout', 10);
            $table->timestamps();

            $table->index(['user_id', 'position']);
        });
        Schema::table('newsletter_editions', function (Blueprint $table) {
            $table->foreignId('template_id')->nullable()->constrained('newsletter_templates')->nullOnDelete();
        });
        $this->restoreOneDraftIndex();
        Schema::table('newsletters', function (Blueprint $table) {
            // The image columns are gone once the header image moved into the editions
            $table->dropColumn(array_values(array_filter(
                ['design_template', 'design_blocks', 'design_tagline', 'design_closing', 'design_footer', 'design_accent', 'design_image', 'design_image_ext', 'design_image_width', 'design_image_height'],
                fn (string $column) => Schema::hasColumn('newsletters', $column),
            )));
        });
    }

    /**
     * SQLite changes foreign keys by rebuilding the table, which copies the one-draft index without its WHERE clause:
     * a plain unique user_id would allow one edition per user. Create it again as it was made.
     */
    private function restoreOneDraftIndex(): void
    {
        DB::statement('DROP INDEX IF EXISTS newsletter_editions_one_draft');
        DB::statement("CREATE UNIQUE INDEX newsletter_editions_one_draft ON newsletter_editions (user_id) WHERE status = 'draft'");
    }
};
