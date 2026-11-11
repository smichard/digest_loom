<?php

namespace Tests\Feature\Auth;

use App\Models\AccountToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class SignInTokenMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_unused_sign_in_tokens_are_deleted_and_other_tokens_stay(): void
    {
        $row = ['email' => 'alice@example.com', 'expires_at' => now()->addMinutes(10), 'created_at' => now(), 'updated_at' => now()];
        DB::table('account_tokens')->insert([
            $row + ['purpose' => 'sign_in', 'token_hash' => hash('sha256', 'old-link')],
            $row + ['purpose' => AccountToken::EMAIL_CHANGE, 'token_hash' => hash('sha256', 'change-link')],
        ]);

        (require database_path('migrations/2026_11_12_000007_delete_sign_in_tokens.php'))->up();

        $this->assertSame([AccountToken::EMAIL_CHANGE], DB::table('account_tokens')->pluck('purpose')->all());
    }
}
