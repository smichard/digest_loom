<?php

namespace Tests\Feature\Migrations;

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class HiddenFavoritesFeedsMigrationTest extends TestCase
{
    use RefreshDatabase;

    protected function migration(): Migration
    {
        return require database_path('migrations/2026_11_27_000000_turn_off_hidden_favorites_feeds.php');
    }

    protected function row(bool $page, bool $feed): int
    {
        return DB::table('favorites_pages')->insertGetId([
            'user_id' => User::factory()->create()->id, 'is_public' => $page, 'feed_public' => $feed, 'layout' => 'list',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    protected function feed(int $id): bool
    {
        return (bool) DB::table('favorites_pages')->where('id', $id)->value('feed_public');
    }

    public function test_only_a_feed_hidden_behind_a_page_that_is_off_is_turned_off(): void
    {
        $hidden = $this->row(page: false, feed: true);
        $both = $this->row(page: true, feed: true);
        $pageOnly = $this->row(page: true, feed: false);
        $neither = $this->row(page: false, feed: false);

        $this->migration()->up();

        $this->assertFalse($this->feed($hidden));
        $this->assertTrue($this->feed($both));
        $this->assertFalse($this->feed($pageOnly));
        $this->assertFalse($this->feed($neither));
        $this->assertTrue((bool) DB::table('favorites_pages')->where('id', $both)->value('is_public'));
    }

    public function test_down_changes_nothing(): void
    {
        $id = $this->row(page: false, feed: false);
        $this->migration()->down();
        $this->assertFalse($this->feed($id));
    }
}
