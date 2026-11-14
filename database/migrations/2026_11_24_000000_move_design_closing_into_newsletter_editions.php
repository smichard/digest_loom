<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The closing text of the mail becomes the secondary text of an edition: each newsletter's design closing text moves
 * into its current draft edition (the draft with the highest number). A newsletter without a draft has nothing to hold
 * it, so the text is dropped and the next draft starts empty. Sent editions are untouched: their snapshot holds the
 * text they were sent with.
 *
 * down() re-adds the column and copies the current draft's secondary text back.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('newsletter_editions', function (Blueprint $table) {
            $table->text('secondary_text')->nullable();
        });

        foreach (DB::table('newsletters')->whereNotNull('design_closing')->where('design_closing', '!=', '')->get() as $newsletter) {
            $draft = $this->draft($newsletter->user_id);
            if ($draft !== null) {
                DB::table('newsletter_editions')->where('id', $draft->id)->update(['secondary_text' => $newsletter->design_closing]);
            }
        }

        Schema::table('newsletters', fn (Blueprint $table) => $table->dropColumn('design_closing'));
    }

    public function down(): void
    {
        Schema::table('newsletters', function (Blueprint $table) {
            $table->text('design_closing')->nullable();
        });

        foreach (DB::table('newsletter_editions')->where('status', 'draft')->whereNotNull('secondary_text')->get() as $draft) {
            DB::table('newsletters')->where('user_id', $draft->user_id)->update(['design_closing' => $draft->secondary_text]);
        }

        Schema::table('newsletter_editions', fn (Blueprint $table) => $table->dropColumn('secondary_text'));
    }

    private function draft(int $userId): ?object
    {
        return DB::table('newsletter_editions')->where('user_id', $userId)->where('status', 'draft')->orderByDesc('number')->first();
    }
};
