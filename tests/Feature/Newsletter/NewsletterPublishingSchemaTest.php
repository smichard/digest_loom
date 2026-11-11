<?php

namespace Tests\Feature\Newsletter;

use App\Models\Newsletter;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class NewsletterPublishingSchemaTest extends TestCase
{
    use RefreshDatabase;

    protected function newsletter(User $user): Newsletter
    {
        return $user->newsletter()->create(['name' => 'Running On Clouds', 'introduction' => '']);
    }

    public function test_migrations_round_trip_with_foreign_keys_on(): void
    {
        // PostgreSQL always enforces foreign keys, SQLite only with the pragma on
        $sqlite = DB::getDriverName() === 'sqlite';
        if ($sqlite) {
            $this->assertSame(1, (int) DB::selectOne('PRAGMA foreign_keys')->foreign_keys);
        }
        $this->assertTrue(Schema::hasTable('newsletters'));
        $this->assertTrue(Schema::hasTable('newsletter_handles'));
        $this->assertTrue(Schema::hasColumn('newsletter_editions', 'published'));

        // This migration and every later one
        Artisan::call('migrate:rollback', ['--step' => 1 + count(array_filter(glob(database_path('migrations/*.php')), fn (string $file) => basename($file) > '2026_11_14_000000_create_newsletter_publishing_tables.php'))]);
        $this->assertFalse(Schema::hasTable('newsletters'));
        $this->assertFalse(Schema::hasTable('newsletter_handles'));
        $this->assertFalse(Schema::hasColumn('newsletter_editions', 'published'));
        $this->assertTrue(Schema::hasTable('newsletter_editions'));

        Artisan::call('migrate');
        $this->assertTrue(Schema::hasTable('newsletters'));
        $this->assertTrue(Schema::hasColumn('newsletter_editions', 'published'));
        if ($sqlite) {
            $this->assertSame([], DB::select('PRAGMA foreign_key_check'));
        }
    }

    public function test_editions_are_published_by_default(): void
    {
        $edition = User::factory()->create()->newsletterEditions()->create(['number' => 1, 'status' => 'sent', 'subject' => 's', 'free_text' => '']);

        $this->assertTrue($edition->fresh()->published);
    }

    public function test_a_second_current_handle_per_newsletter_is_refused(): void
    {
        $newsletter = $this->newsletter(User::factory()->create());
        $newsletter->handles()->create(['handle' => 'running_on_clouds']);
        // Retired handles of the same newsletter are fine
        $newsletter->handles()->create(['handle' => 'old_name', 'retired_at' => now()]);

        $this->expectException(QueryException::class);
        $newsletter->handles()->create(['handle' => 'cloud_notes']);
    }

    public function test_the_same_handle_twice_is_refused(): void
    {
        $this->newsletter(User::factory()->create())->handles()->create(['handle' => 'running_on_clouds', 'retired_at' => now()]);

        $this->expectException(QueryException::class);
        $this->newsletter(User::factory()->create())->handles()->create(['handle' => 'running_on_clouds']);
    }

    public function test_deleting_the_user_removes_the_newsletter_and_its_handles(): void
    {
        $user = User::factory()->create();
        $newsletter = $this->newsletter($user);
        $newsletter->handles()->create(['handle' => 'running_on_clouds']);
        $newsletter->handles()->create(['handle' => 'old_name', 'retired_at' => now()]);

        $user->delete();

        $this->assertSame(0, DB::table('newsletters')->count());
        $this->assertSame(0, DB::table('newsletter_handles')->count());
    }
}
