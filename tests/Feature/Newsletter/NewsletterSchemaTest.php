<?php

namespace Tests\Feature\Newsletter;

use App\Models\NewsletterEdition;
use App\Models\NewsletterItem;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class NewsletterSchemaTest extends TestCase
{
    use RefreshDatabase;

    protected const array TABLES = ['newsletter_templates', 'newsletter_editions', 'newsletter_items', 'newsletter_recipients', 'newsletter_suppressions', 'newsletter_deliveries'];

    protected function edition(User $user, int $number, string $status): NewsletterEdition
    {
        return $user->newsletterEditions()->create(['number' => $number, 'status' => $status, 'subject' => "#{$number}", 'free_text' => '']);
    }

    public function test_migrations_round_trip_with_foreign_keys_on(): void
    {
        // PostgreSQL always enforces foreign keys, SQLite only with the pragma on
        $sqlite = DB::getDriverName() === 'sqlite';
        if ($sqlite) {
            $this->assertSame(1, (int) DB::selectOne('PRAGMA foreign_keys')->foreign_keys);
        }
        foreach (self::TABLES as $table) {
            $this->assertTrue(Schema::hasTable($table), $table);
        }

        // This migration and every later one
        Artisan::call('migrate:rollback', ['--step' => 1 + count(array_filter(glob(database_path('migrations/*.php')), fn (string $file) => basename($file) > '2026_11_13_000000_create_newsletter_tables.php'))]);
        foreach (self::TABLES as $table) {
            $this->assertFalse(Schema::hasTable($table), $table);
        }

        Artisan::call('migrate');
        foreach (self::TABLES as $table) {
            $this->assertTrue(Schema::hasTable($table), $table);
        }
        if ($sqlite) {
            $this->assertSame([], DB::select('PRAGMA foreign_key_check'));
        }
    }

    public function test_a_second_draft_per_user_is_refused(): void
    {
        $user = User::factory()->create();
        $this->edition($user, 1, NewsletterEdition::SENT);
        $this->edition($user, 2, NewsletterEdition::DRAFT);
        // Another user's draft is fine
        $this->edition(User::factory()->create(), 1, NewsletterEdition::DRAFT);

        $this->expectException(QueryException::class);
        $this->edition($user, 3, NewsletterEdition::DRAFT);
    }

    public function test_a_second_item_with_the_same_user_and_url_is_refused(): void
    {
        $user = User::factory()->create();
        $sent = $this->edition($user, 1, NewsletterEdition::SENT);
        $draft = $this->edition($user, 2, NewsletterEdition::DRAFT);
        $item = fn (NewsletterEdition $edition, User $owner) => NewsletterItem::query()->create([
            'edition_id' => $edition->id, 'user_id' => $owner->id, 'url' => 'https://example.com/a',
            'title' => 'A', 'description' => '', 'position' => 1,
        ]);
        $item($sent, $user);

        $other = User::factory()->create();
        $item($this->edition($other, 1, NewsletterEdition::DRAFT), $other);

        $this->expectException(QueryException::class);
        $item($draft, $user);
    }

    public function test_deleting_the_user_removes_every_newsletter_row(): void
    {
        $user = User::factory()->create();
        $template = $user->newsletterTemplates()->create(['name' => 'W', 'header' => '', 'footer' => '', 'accent_color' => '#000000', 'layout' => 'list']);
        $edition = $user->newsletterEditions()->create(['number' => 1, 'status' => 'draft', 'subject' => 's', 'free_text' => '', 'template_id' => $template->id]);
        $recipient = $user->newsletterRecipients()->create(['email' => 'a@example.com', 'status' => 'confirmed']);
        $user->newsletterSuppressions()->create(['email_hash' => str_repeat('a', 64)]);
        $edition->deliveries()->create(['recipient_id' => $recipient->id, 'status' => 'pending']);

        $user->delete();

        foreach (self::TABLES as $table) {
            $this->assertSame(0, DB::table($table)->count(), $table);
        }
    }

    public function test_deleting_a_template_keeps_the_edition(): void
    {
        $user = User::factory()->create();
        $template = $user->newsletterTemplates()->create(['name' => 'W', 'header' => '', 'footer' => '', 'accent_color' => '#000000', 'layout' => 'list']);
        $edition = $user->newsletterEditions()->create(['number' => 1, 'status' => 'draft', 'subject' => 's', 'free_text' => '', 'template_id' => $template->id]);

        $template->delete();

        $this->assertNull($edition->fresh()->template_id);
    }
}
