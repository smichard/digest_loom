<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * A newsletter gets a permanent random ID of 12 characters [a-z0-9], used in its archive address and as the sender's
 * local part, and the handles are dropped: names are free text and need not be unique. Every existing newsletter is
 * given a fresh ID; old /n/<handle> links stop working.
 */
return new class () extends Migration {
    private const string ALPHABET = 'abcdefghijklmnopqrstuvwxyz0123456789';

    public function up(): void
    {
        Schema::table('newsletters', function (Blueprint $table) {
            $table->string('public_id', 12)->nullable();
        });

        $used = [];
        foreach (DB::table('newsletters')->pluck('id') as $id) {
            do {
                $publicId = self::randomId();
            } while (isset($used[$publicId]));
            $used[$publicId] = true;
            DB::table('newsletters')->where('id', $id)->update(['public_id' => $publicId]);
        }

        Schema::table('newsletters', function (Blueprint $table) {
            $table->string('public_id', 12)->nullable(false)->unique()->change();
        });

        Schema::dropIfExists('newsletter_handles');
    }

    public function down(): void
    {
        Schema::create('newsletter_handles', function (Blueprint $table) {
            $table->id();
            $table->string('handle', 40)->unique();
            $table->foreignId('newsletter_id')->constrained()->cascadeOnDelete();
            $table->timestamp('retired_at')->nullable();
            $table->timestamps();
        });
        DB::statement('CREATE UNIQUE INDEX newsletter_handles_one_current ON newsletter_handles (newsletter_id) WHERE retired_at IS NULL');

        // For development rollbacks: a handle from each name, made unique with a number
        $taken = [];
        foreach (DB::table('newsletters')->get(['id', 'name']) as $newsletter) {
            $base = substr(trim((string) preg_replace('/[^a-z0-9]+/', '_', strtolower(Str::ascii($newsletter->name))), '_'), 0, 36);
            $handle = strlen($base) >= 3 ? $base : 'newsletter';
            for ($n = 2; isset($taken[$handle]); $n++) {
                $handle = $base . '_' . $n;
            }
            $taken[$handle] = true;
            DB::table('newsletter_handles')->insert(['handle' => $handle, 'newsletter_id' => $newsletter->id, 'created_at' => now(), 'updated_at' => now()]);
        }

        Schema::table('newsletters', function (Blueprint $table) {
            $table->dropUnique(['public_id']);
            $table->dropColumn('public_id');
        });
    }

    private static function randomId(): string
    {
        $id = '';
        for ($i = 0; $i < 12; $i++) {
            $id .= self::ALPHABET[random_int(0, 35)];
        }

        return $id;
    }
};
