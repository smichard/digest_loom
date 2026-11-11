<?php

namespace Tests\Feature\Migrations;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

final class FeedsSeededMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_existing_users_are_marked_seeded_and_new_ones_are_not(): void
    {
        $migration = require database_path('migrations/2026_11_15_000000_add_feeds_seeded_at_to_users_table.php');
        $users = User::factory()->count(2)->create();
        $migration->down();

        Queue::fake();
        $migration->up();

        foreach ($users as $user) {
            $this->assertNotNull($user->fresh()->feeds_seeded_at);
        }
        Queue::assertNothingPushed();
        $this->assertNull(User::factory()->create()->fresh()->feeds_seeded_at);
    }
}
