<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The author's name, LinkedIn profile and picture belong to the account, not to the newsletter: the Account menu edits
 * them without a saved newsletter. Each newsletter's values are copied to its owner, then dropped from the newsletter.
 * The picture's stored base path is copied as it is, so the files stay where they are (newsletter-authors/<id>/...) and
 * the addresses frozen into sent editions keep working.
 *
 * down() copies the values back to each user's newsletter; a user without a newsletter loses theirs.
 */
return new class () extends Migration {
    private const array COLUMNS = ['author_name', 'author_linkedin', 'author_picture', 'author_picture_ext'];

    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('author_name', 60)->nullable();
            $table->string('author_linkedin', 200)->nullable();
            $table->string('author_picture', 200)->nullable();
            $table->string('author_picture_ext', 4)->nullable();
        });

        $this->copy('newsletters', 'users', 'user_id', 'id');

        // One at a time: SQLite can't drop several columns in one statement
        foreach (self::COLUMNS as $column) {
            Schema::table('newsletters', fn (Blueprint $table) => $table->dropColumn($column));
        }
    }

    public function down(): void
    {
        Schema::table('newsletters', function (Blueprint $table) {
            $table->string('author_name', 60)->nullable();
            $table->string('author_linkedin', 200)->nullable();
            $table->string('author_picture', 200)->nullable();
            $table->string('author_picture_ext', 4)->nullable();
        });

        $this->copy('users', 'newsletters', 'id', 'user_id');

        foreach (self::COLUMNS as $column) {
            Schema::table('users', fn (Blueprint $table) => $table->dropColumn($column));
        }
    }

    /**
     * Copy the author values of every row of $from that has any to the row of $to it belongs to.
     */
    private function copy(string $from, string $to, string $fromKey, string $toKey): void
    {
        foreach (DB::table($from)->where(function ($query) {
            foreach (self::COLUMNS as $column) {
                $query->orWhereNotNull($column);
            }
        })->get() as $row) {
            DB::table($to)->where($toKey, $row->{$fromKey})->update(array_intersect_key((array) $row, array_flip(self::COLUMNS)));
        }
    }
};
