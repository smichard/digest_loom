<?php

namespace Tests\Feature\Migrations;

use App\Models\User;
use App\Newsletter\NewsletterAuthorPicture;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class AuthorDetailsMigrationTest extends TestCase
{
    use RefreshDatabase;

    protected function migration(): Migration
    {
        return require database_path('migrations/2026_11_25_000000_move_author_details_into_users.php');
    }

    protected function newsletterOf(User $user, array $author = []): void
    {
        $user->newsletter()->create(['name' => 'Running On Clouds', 'introduction' => '']);
        if ($author !== []) {
            DB::table('newsletters')->where('user_id', $user->id)->update($author);
        }
    }

    public function test_a_fresh_database_has_the_details_on_the_user(): void
    {
        $this->assertTrue(Schema::hasColumns('users', ['author_name', 'author_linkedin', 'author_picture', 'author_picture_ext']));
        $this->assertFalse(Schema::hasColumn('newsletters', 'author_name'));
        $this->assertFalse(Schema::hasColumn('newsletters', 'author_picture_ext'));
    }

    public function test_values_and_picture_paths_move_to_the_owner(): void
    {
        $migration = $this->migration();
        $migration->down();

        $with = User::factory()->create();
        $this->newsletterOf($with, [
            'author_name' => 'Jane Doe', 'author_linkedin' => 'https://www.linkedin.com/in/jane-doe',
            'author_picture' => 'newsletter-authors/abc123def456/0123456789abcdef', 'author_picture_ext' => 'jpg',
        ]);
        $nameOnly = User::factory()->create();
        $this->newsletterOf($nameOnly, ['author_name' => 'Only Name']);
        $none = User::factory()->create();
        $this->newsletterOf($none);
        $noNewsletter = User::factory()->create();

        $migration->up();

        $moved = $with->fresh();
        $this->assertSame('Jane Doe', $moved->author_name);
        $this->assertSame('https://www.linkedin.com/in/jane-doe', $moved->author_linkedin);
        $this->assertSame('newsletter-authors/abc123def456/0123456789abcdef', $moved->author_picture);
        $this->assertSame('jpg', $moved->author_picture_ext);
        // The stored base path still names the same files
        $this->assertSame(['newsletter-authors/abc123def456/0123456789abcdef-96.jpg', 'newsletter-authors/abc123def456/0123456789abcdef-256.jpg'], NewsletterAuthorPicture::paths($moved->author_picture, $moved->author_picture_ext));
        $this->assertSame('Only Name', $nameOnly->fresh()->author_name);
        $this->assertNull($nameOnly->fresh()->author_picture);
        $this->assertNull($none->fresh()->author_name);
        $this->assertNull($noNewsletter->fresh()->author_name);
        $this->assertFalse(Schema::hasColumn('newsletters', 'author_name'));
    }

    public function test_rollback_copies_the_values_back_to_the_newsletter(): void
    {
        $with = User::factory()->create(['author_name' => 'Jane Doe', 'author_picture' => 'author-pictures/1/abc', 'author_picture_ext' => 'png']);
        $this->newsletterOf($with);
        $withoutNewsletter = User::factory()->create(['author_name' => 'Lost']);

        $this->migration()->down();

        $row = DB::table('newsletters')->where('user_id', $with->id)->first();
        $this->assertSame('Jane Doe', $row->author_name);
        $this->assertSame('author-pictures/1/abc', $row->author_picture);
        $this->assertSame('png', $row->author_picture_ext);
        $this->assertFalse(Schema::hasColumn('users', 'author_name'));
        $this->assertSame(0, DB::table('newsletters')->where('user_id', $withoutNewsletter->id)->count());
    }
}
