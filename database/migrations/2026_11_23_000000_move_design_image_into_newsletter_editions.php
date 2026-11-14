<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The header image of the mail belongs to an edition instead of the design: each newsletter's design image moves into
 * its current draft edition (the draft with the highest number). A newsletter without a draft has nothing to hold it,
 * so the image values are dropped and the next draft starts empty. Sent editions are untouched: their snapshot holds
 * the image they were sent with.
 *
 * down() re-adds the columns and copies the current draft's image back.
 */
return new class () extends Migration {
    private const array COLUMNS = ['image', 'image_ext', 'image_width', 'image_height'];

    public function up(): void
    {
        Schema::table('newsletter_editions', function (Blueprint $table) {
            $table->string('header_image')->nullable();
            $table->string('header_image_ext', 5)->nullable();
            $table->unsignedInteger('header_image_width')->nullable();
            $table->unsignedInteger('header_image_height')->nullable();
        });

        $this->copy('newsletters', 'design_', 'header_');

        // One at a time: SQLite can't drop several columns in one statement
        foreach (self::COLUMNS as $column) {
            Schema::table('newsletters', fn (Blueprint $table) => $table->dropColumn('design_' . $column));
        }
    }

    public function down(): void
    {
        Schema::table('newsletters', function (Blueprint $table) {
            $table->string('design_image')->nullable();
            $table->string('design_image_ext', 5)->nullable();
            $table->unsignedInteger('design_image_width')->nullable();
            $table->unsignedInteger('design_image_height')->nullable();
        });

        $this->copy('newsletter_editions', 'header_', 'design_');

        foreach (self::COLUMNS as $column) {
            Schema::table('newsletter_editions', fn (Blueprint $table) => $table->dropColumn('header_' . $column));
        }
    }

    /**
     * Copy the image between a newsletter and its current draft edition, from the table named.
     */
    private function copy(string $from, string $fromPrefix, string $toPrefix): void
    {
        $drafts = DB::table('newsletter_editions')->where('status', 'draft')->orderBy('number')->get()->keyBy('user_id');

        if ($from === 'newsletters') {
            foreach (DB::table('newsletters')->whereNotNull('design_image')->get() as $newsletter) {
                $draft = $drafts->get($newsletter->user_id);
                if ($draft !== null) {
                    DB::table('newsletter_editions')->where('id', $draft->id)->update($this->values($newsletter, $fromPrefix, $toPrefix));
                }
            }

            return;
        }

        foreach ($drafts->filter(fn ($draft) => $draft->header_image !== null) as $draft) {
            DB::table('newsletters')->where('user_id', $draft->user_id)->update($this->values($draft, $fromPrefix, $toPrefix));
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function values(object $row, string $fromPrefix, string $toPrefix): array
    {
        $values = [];
        foreach (self::COLUMNS as $column) {
            $values[$toPrefix . $column] = $row->{$fromPrefix . $column};
        }

        return $values;
    }
};
