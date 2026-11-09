<?php

namespace Tests\Feature\Migrations;

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class CreateShareTextsMigrationTest extends TestCase
{
    use RefreshDatabase;

    protected function migration(): Migration
    {
        return require database_path('migrations/2026_11_09_000000_create_share_texts_table.php');
    }

    protected function insertEntry(User $user, int $n, ?string $text, string $status, ?string $error = null): int
    {
        return DB::table('shared_posts')->insertGetId([
            'user_id' => $user->id,
            'url' => "https://example.com/{$n}",
            'title' => "Post {$n}",
            'description' => 'About it',
            'feed' => '{}',
            'feeds' => '[]',
            'text' => $text,
            'status' => $status,
            'error' => $error,
            'shared_at' => 1000 + $n,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_existing_texts_become_linkedin_texts_and_are_restored_on_rollback(): void
    {
        $user = User::factory()->create();
        $this->migration()->down();
        $ready = $this->insertEntry($user, 1, 'Edited by hand', 'ready');
        $failed = $this->insertEntry($user, 2, null, 'failed', 'No key');

        $this->migration()->up();

        $this->assertFalse(Schema::hasColumn('shared_posts', 'text'));
        $this->assertEquals(
            [
                ['shared_post_id' => $ready, 'network' => 'linkedin', 'text' => 'Edited by hand', 'status' => 'ready', 'error' => null],
                ['shared_post_id' => $failed, 'network' => 'linkedin', 'text' => null, 'status' => 'failed', 'error' => 'No key'],
            ],
            DB::table('share_texts')->orderBy('shared_post_id')->get(['shared_post_id', 'network', 'text', 'status', 'error'])->map(fn ($row) => (array) $row)->all(),
        );

        DB::table('share_texts')->insert(['shared_post_id' => $ready, 'network' => 'threads', 'text' => 'Short', 'status' => 'ready']);
        $this->migration()->down();

        $this->assertFalse(Schema::hasTable('share_texts'));
        $this->assertEquals('Edited by hand', DB::table('shared_posts')->where('id', $ready)->value('text'));
        $this->assertEquals('No key', DB::table('shared_posts')->where('id', $failed)->value('error'));
    }
}
