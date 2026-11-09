<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One share text per share list entry and network. The existing texts become the entries' LinkedIn texts.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::create('share_texts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shared_post_id')->constrained()->cascadeOnDelete();
            $table->string('network', 20);
            $table->text('text')->nullable();
            $table->string('status', 20)->default('pending');
            $table->string('error', 500)->nullable();
            $table->timestamps();

            $table->unique(['shared_post_id', 'network']);
        });

        DB::transaction(function (): void {
            DB::table('share_texts')->insertUsing(
                ['shared_post_id', 'network', 'text', 'status', 'error', 'created_at', 'updated_at'],
                DB::table('shared_posts')->select('id', DB::raw("'linkedin'"), 'text', 'status', 'error', 'created_at', 'updated_at'),
            );

            Schema::table('shared_posts', function (Blueprint $table) {
                $table->dropColumn(['text', 'status', 'error']);
            });
        });
    }

    /**
     * Back to one text per entry: the LinkedIn texts are restored, the other networks' texts are lost.
     */
    public function down(): void
    {
        Schema::table('shared_posts', function (Blueprint $table) {
            $table->text('text')->nullable();
            $table->string('status', 20)->default('pending');
            $table->string('error', 500)->nullable();
        });

        DB::table('share_texts')->where('network', 'linkedin')->orderBy('id')->each(function (object $row): void {
            DB::table('shared_posts')->where('id', $row->shared_post_id)->update([
                'text' => $row->text,
                'status' => $row->status,
                'error' => $row->error,
            ]);
        });

        Schema::dropIfExists('share_texts');
    }
};
