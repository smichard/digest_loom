<?php

namespace Tests\Feature\Migrations;

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class NewsletterDesignMigrationTest extends TestCase
{
    use RefreshDatabase;

    protected function migration(): Migration
    {
        return require database_path('migrations/2026_11_22_000000_move_newsletter_templates_into_newsletter_design.php');
    }

    protected function userWithNewsletter(): User
    {
        $user = User::factory()->create();
        $user->newsletter()->create(['name' => 'Running On Clouds', 'introduction' => '']);

        return $user;
    }

    protected function template(User $user, int $position, array $values = []): int
    {
        return DB::table('newsletter_templates')->insertGetId([
            'user_id' => $user->id,
            'position' => $position,
            'name' => "T{$position}",
            'header' => '',
            'footer' => '',
            'accent_color' => '#2563eb',
            'layout' => 'list',
            'created_at' => now(),
            'updated_at' => now(),
            ...$values,
        ]);
    }

    /**
     * @return object{design_template: string, design_blocks: string|null, design_tagline: string|null, design_footer: string|null, design_accent: string}
     */
    protected function design(User $user): object
    {
        return DB::table('newsletters')->where('user_id', $user->id)->first();
    }

    public function test_a_fresh_database_has_the_design_and_no_templates(): void
    {
        $this->assertFalse(Schema::hasTable('newsletter_templates'));
        $this->assertFalse(Schema::hasColumn('newsletter_editions', 'template_id'));
        $this->assertTrue(Schema::hasColumns('newsletters', ['design_template', 'design_blocks', 'design_tagline', 'design_closing', 'design_footer', 'design_accent', 'design_image', 'design_image_ext', 'design_image_width', 'design_image_height']));
    }

    public function test_the_first_template_becomes_the_design(): void
    {
        $migration = $this->migration();
        $migration->down();

        $cards = $this->userWithNewsletter();
        // The second template by position is the first one
        $this->template($cards, 2, ['layout' => 'list', 'accent_color' => '#000000', 'header' => 'Later']);
        $first = $this->template($cards, 1, ['layout' => 'cards', 'accent_color' => '#CC3300', 'header' => 'Hello', 'footer' => 'Imprint']);
        DB::table('newsletter_editions')->insert([
            'user_id' => $cards->id, 'number' => 1, 'status' => 'draft', 'subject' => 'S', 'free_text' => '', 'template_id' => $first,
        ]);
        $none = $this->userWithNewsletter();
        // A template without a newsletter row has nowhere to go
        $orphan = User::factory()->create();
        $this->template($orphan, 1, ['layout' => 'cards']);

        $migration->up();

        $design = $this->design($cards);
        $this->assertSame('cards', $design->design_template);
        $this->assertSame('#cc3300', $design->design_accent);
        $this->assertSame('Hello', $design->design_tagline);
        $this->assertSame('Imprint', $design->design_footer);
        $this->assertNull($design->design_blocks);

        $design = $this->design($none);
        $this->assertSame('list', $design->design_template);
        $this->assertSame('#2563eb', $design->design_accent);
        $this->assertNull($design->design_tagline);
        $this->assertNull($design->design_footer);

        $this->assertNull(DB::table('newsletters')->where('user_id', $orphan->id)->first());
        $this->assertFalse(Schema::hasTable('newsletter_templates'));
        $this->assertFalse(Schema::hasColumn('newsletter_editions', 'template_id'));
        $this->assertSame(1, DB::table('newsletter_editions')->where('user_id', $cards->id)->count());
    }

    public function test_a_layout_other_than_cards_becomes_list(): void
    {
        $migration = $this->migration();
        $migration->down();
        $user = $this->userWithNewsletter();
        $this->template($user, 1, ['layout' => 'other']);

        $migration->up();

        $this->assertSame('list', $this->design($user)->design_template);
    }

    public function test_a_user_keeps_one_draft_and_many_sent_editions(): void
    {
        $migration = $this->migration();
        $migration->down();
        $migration->up();
        $user = User::factory()->create();
        $edition = fn (int $number, string $status) => DB::table('newsletter_editions')->insert(['user_id' => $user->id, 'number' => $number, 'status' => $status, 'subject' => 'S', 'free_text' => '']);

        $edition(1, 'sent');
        $edition(2, 'sent');
        $edition(3, 'draft');

        $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);
        $edition(4, 'draft');
    }

    public function test_down_restores_the_empty_schema(): void
    {
        $this->migration()->down();

        $this->assertTrue(Schema::hasColumns('newsletter_templates', ['user_id', 'position', 'name', 'header', 'footer', 'accent_color', 'layout']));
        $this->assertTrue(Schema::hasColumn('newsletter_editions', 'template_id'));
        $this->assertFalse(Schema::hasColumn('newsletters', 'design_template'));
        $this->assertSame(0, DB::table('newsletter_templates')->count());
    }
}
