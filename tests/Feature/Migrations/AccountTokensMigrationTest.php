<?php

namespace Tests\Feature\Migrations;

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class AccountTokensMigrationTest extends TestCase
{
    use RefreshDatabase;

    protected function migration(string $name): Migration
    {
        return require database_path("migrations/{$name}.php");
    }

    public function test_email_verification_and_tokens_round_trip_with_existing_users(): void
    {
        $user = User::factory()->create();
        $verified = $this->migration('2026_11_09_000002_add_email_verified_at_to_users_table');
        $tokens = $this->migration('2026_11_09_000003_create_account_tokens_table');

        $tokens->down();
        $verified->down();
        $this->assertFalse(Schema::hasColumn('users', 'email_verified_at'));
        $this->assertFalse(Schema::hasTable('account_tokens'));

        $verified->up();
        $tokens->up();
        $this->assertTrue(Schema::hasColumn('users', 'email_verified_at'));
        $this->assertTrue(Schema::hasIndex('account_tokens', ['token_hash'], 'unique'));
        $this->assertNull($user->fresh()->email_verified_at);
    }
}
