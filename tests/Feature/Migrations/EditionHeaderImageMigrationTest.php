<?php

namespace Tests\Feature\Migrations;

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class EditionHeaderImageMigrationTest extends TestCase
{
    use RefreshDatabase;

    protected function migration(): Migration
    {
        return require database_path('migrations/2026_11_23_000000_move_design_image_into_newsletter_editions.php');
    }

    protected function user(?string $image): User
    {
        $user = User::factory()->create();
        $user->newsletter()->create(['name' => 'Running On Clouds', 'introduction' => '']);
        if ($image !== null) {
            DB::table('newsletters')->where('user_id', $user->id)->update([
                'design_image' => $image, 'design_image_ext' => 'png', 'design_image_width' => 800, 'design_image_height' => 400,
            ]);
        }

        return $user;
    }

    protected function edition(User $user, int $number, string $status): int
    {
        return DB::table('newsletter_editions')->insertGetId([
            'user_id' => $user->id, 'number' => $number, 'status' => $status, 'subject' => 'S', 'free_text' => '',
            'snapshot' => $status === 'sent' ? json_encode(['design' => ['image' => ['src' => 'https://x/old-800.png']], 'items' => []]) : null,
        ]);
    }

    public function test_a_fresh_database_has_the_image_on_the_edition(): void
    {
        $this->assertTrue(Schema::hasColumns('newsletter_editions', ['header_image', 'header_image_ext', 'header_image_width', 'header_image_height']));
        $this->assertFalse(Schema::hasColumn('newsletters', 'design_image'));
        $this->assertFalse(Schema::hasColumn('newsletters', 'design_image_height'));
    }

    public function test_the_design_image_moves_into_the_draft_and_a_sent_snapshot_is_unchanged(): void
    {
        $migration = $this->migration();
        $migration->down();

        $with = $this->user('newsletter-designs/a/abc');
        $sent = $this->edition($with, 1, 'sent');
        $draft = $this->edition($with, 2, 'draft');
        $without = $this->user(null);
        $withoutDraft = $this->edition($without, 1, 'draft');
        $noDraft = $this->user('newsletter-designs/b/def');
        $oldSent = $this->edition($noDraft, 1, 'sent');
        $snapshot = DB::table('newsletter_editions')->where('id', $sent)->value('snapshot');

        $migration->up();

        $moved = DB::table('newsletter_editions')->find($draft);
        $this->assertSame('newsletter-designs/a/abc', $moved->header_image);
        $this->assertSame('png', $moved->header_image_ext);
        $this->assertSame(800, (int) $moved->header_image_width);
        $this->assertSame(400, (int) $moved->header_image_height);
        $this->assertNull(DB::table('newsletter_editions')->find($sent)->header_image);
        $this->assertSame($snapshot, DB::table('newsletter_editions')->where('id', $sent)->value('snapshot'));
        $this->assertNull(DB::table('newsletter_editions')->find($withoutDraft)->header_image);
        // No draft to hold it: the value is dropped
        $this->assertNull(DB::table('newsletter_editions')->find($oldSent)->header_image);
    }

    public function test_rollback_restores_the_drafts_image(): void
    {
        $user = $this->user(null);
        $this->edition($user, 1, 'sent');
        $draft = $this->edition($user, 2, 'draft');
        DB::table('newsletter_editions')->where('id', $draft)->update([
            'header_image' => 'newsletter-designs/a/xyz', 'header_image_ext' => 'jpg', 'header_image_width' => 1200, 'header_image_height' => 600,
        ]);

        $this->migration()->down();

        $newsletter = DB::table('newsletters')->where('user_id', $user->id)->first();
        $this->assertSame('newsletter-designs/a/xyz', $newsletter->design_image);
        $this->assertSame('jpg', $newsletter->design_image_ext);
        $this->assertSame(1200, (int) $newsletter->design_image_width);
        $this->assertFalse(Schema::hasColumn('newsletter_editions', 'header_image'));
    }
}
