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
        $this->assertTrue(Schema::hasColumn('newsletters', 'public_id'));
        $this->assertTrue(Schema::hasColumn('newsletter_editions', 'published'));

        // This migration and every later one
        Artisan::call('migrate:rollback', ['--step' => 1 + count(array_filter(glob(database_path('migrations/*.php')), fn (string $file) => basename($file) > '2026_11_14_000000_create_newsletter_publishing_tables.php'))]);
        $this->assertFalse(Schema::hasTable('newsletters'));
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

    public function test_a_newsletter_has_a_unique_not_null_public_id_and_the_handles_are_gone(): void
    {
        $this->assertTrue(Schema::hasColumn('newsletters', 'public_id'));
        $this->assertFalse(Schema::hasTable('newsletter_handles'));
        $first = $this->newsletter(User::factory()->create());
        $second = $this->newsletter(User::factory()->create());

        $this->assertNotSame($first->public_id, $second->public_id);
        $this->expectException(QueryException::class);
        DB::table('newsletters')->where('id', $second->id)->update(['public_id' => $first->public_id]);
    }

    public function test_a_newsletter_without_an_id_is_refused(): void
    {
        $user = User::factory()->create();

        $this->expectException(QueryException::class);
        DB::table('newsletters')->insert(['user_id' => $user->id, 'name' => 'Running On Clouds', 'introduction' => '', 'archive_public' => false]);
    }

    public function test_the_migration_gives_existing_newsletters_ids_and_drops_the_handles(): void
    {
        $first = $this->newsletter(User::factory()->create());
        $second = $this->newsletter(User::factory()->create());
        $file = database_path('migrations/2026_11_17_000000_add_public_id_to_newsletters_and_drop_handles.php');

        // Back to the state before it: handles, no IDs
        $steps = 1 + count(array_filter(glob(database_path('migrations/*.php')), fn (string $path) => basename($path) > basename($file)));
        Artisan::call('migrate:rollback', ['--step' => $steps]);
        $this->assertTrue(Schema::hasTable('newsletter_handles'));
        $this->assertFalse(Schema::hasColumn('newsletters', 'public_id'));
        $this->assertSame(2, DB::table('newsletter_handles')->count());

        // Forward again: every row is given a fresh ID and the table is dropped
        Artisan::call('migrate');
        $ids = DB::table('newsletters')->orderBy('id')->pluck('public_id')->all();
        $this->assertCount(2, $ids);
        foreach ($ids as $id) {
            $this->assertMatchesRegularExpression('/^[a-z0-9]{12}$/', $id);
        }
        $this->assertCount(2, array_unique($ids));
        $this->assertFalse(Schema::hasTable('newsletter_handles'));
        $this->assertSame([$first->id, $second->id], DB::table('newsletters')->orderBy('id')->pluck('id')->map(fn ($id) => (int) $id)->all());
    }

    public function test_deleting_the_user_removes_the_newsletter(): void
    {
        $user = User::factory()->create();
        $this->newsletter($user);

        $user->delete();

        $this->assertSame(0, DB::table('newsletters')->count());
    }
}
