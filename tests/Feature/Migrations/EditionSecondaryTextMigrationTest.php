<?php

namespace Tests\Feature\Migrations;

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class EditionSecondaryTextMigrationTest extends TestCase
{
    use RefreshDatabase;

    protected function migration(): Migration
    {
        return require database_path('migrations/2026_11_24_000000_move_design_closing_into_newsletter_editions.php');
    }

    protected function user(?string $closing): User
    {
        $user = User::factory()->create();
        $user->newsletter()->create(['name' => 'Running On Clouds', 'introduction' => '']);
        if ($closing !== null) {
            DB::table('newsletters')->where('user_id', $user->id)->update(['design_closing' => $closing]);
        }

        return $user;
    }

    protected function edition(User $user, int $number, string $status): int
    {
        return DB::table('newsletter_editions')->insertGetId([
            'user_id' => $user->id, 'number' => $number, 'status' => $status, 'subject' => 'S', 'free_text' => '',
            'snapshot' => $status === 'sent' ? json_encode(['design' => ['closing' => 'Old'], 'items' => []]) : null,
        ]);
    }

    public function test_a_fresh_database_has_the_text_on_the_edition(): void
    {
        $this->assertTrue(Schema::hasColumn('newsletter_editions', 'secondary_text'));
        $this->assertFalse(Schema::hasColumn('newsletters', 'design_closing'));
    }

    public function test_the_closing_text_moves_into_the_draft(): void
    {
        $migration = $this->migration();
        $migration->down();

        $with = $this->user('Thanks for reading');
        $sent = $this->edition($with, 1, 'sent');
        $draft = $this->edition($with, 2, 'draft');
        $without = $this->user('');
        $withoutText = $this->edition($without, 1, 'draft');
        $noDraft = $this->user('Lost');
        $onlySent = $this->edition($noDraft, 1, 'sent');
        $snapshot = DB::table('newsletter_editions')->where('id', $sent)->value('snapshot');

        $migration->up();

        $this->assertSame('Thanks for reading', DB::table('newsletter_editions')->find($draft)->secondary_text);
        $this->assertNull(DB::table('newsletter_editions')->find($sent)->secondary_text);
        $this->assertSame($snapshot, DB::table('newsletter_editions')->where('id', $sent)->value('snapshot'));
        $this->assertNull(DB::table('newsletter_editions')->find($withoutText)->secondary_text);
        // No draft to hold it: dropped
        $this->assertNull(DB::table('newsletter_editions')->find($onlySent)->secondary_text);
    }

    public function test_rollback_restores_the_drafts_text(): void
    {
        $user = $this->user(null);
        $this->edition($user, 1, 'sent');
        $draft = $this->edition($user, 2, 'draft');
        DB::table('newsletter_editions')->where('id', $draft)->update(['secondary_text' => 'See you']);

        $this->migration()->down();

        $this->assertSame('See you', DB::table('newsletters')->where('user_id', $user->id)->value('design_closing'));
        $this->assertFalse(Schema::hasColumn('newsletter_editions', 'secondary_text'));
    }
}
