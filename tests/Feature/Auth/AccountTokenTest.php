<?php

namespace Tests\Feature\Auth;

use App\Models\AccountToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class AccountTokenTest extends TestCase
{
    use RefreshDatabase;

    public function test_issue_stores_only_the_hash_of_a_random_url_safe_token(): void
    {
        $user = User::factory()->create();

        $token = AccountToken::issue(AccountToken::EMAIL_CHANGE, 'new@example.org', $user);
        $other = AccountToken::issue(AccountToken::SIGN_IN, 'dana@example.org');

        $this->assertMatchesRegularExpression('/^[A-Za-z0-9_-]{43}$/', $token);
        $this->assertNotEquals($token, $other);
        $row = AccountToken::query()->where('email', 'new@example.org')->sole();
        $this->assertEquals(hash('sha256', $token), $row->token_hash);
        $this->assertEquals([AccountToken::EMAIL_CHANGE, $user->id], [$row->purpose, $row->user_id]);
        $this->assertNull(AccountToken::query()->where('email', 'dana@example.org')->sole()->user_id);
        $this->assertStringNotContainsString($token, json_encode(DB::table('account_tokens')->get()));
    }

    public function test_sign_in_links_last_15_minutes_and_email_changes_a_day(): void
    {
        $signIn = AccountToken::issue(AccountToken::SIGN_IN, 'dana@example.org');
        $change = AccountToken::issue(AccountToken::EMAIL_CHANGE, 'new@example.org', User::factory()->create());

        $this->travel(14)->minutes();
        $this->assertNotNull(AccountToken::findUsable(AccountToken::SIGN_IN, $signIn));
        $this->travel(2)->minutes();
        $this->assertNull(AccountToken::findUsable(AccountToken::SIGN_IN, $signIn));
        $this->assertNull(AccountToken::consume(AccountToken::SIGN_IN, $signIn));

        $this->travel(23)->hours();
        $this->assertNotNull(AccountToken::findUsable(AccountToken::EMAIL_CHANGE, $change));
        $this->travel(1)->hours();
        $this->assertNull(AccountToken::consume(AccountToken::EMAIL_CHANGE, $change));
    }

    public function test_consume_works_once_and_find_usable_does_not_use_it_up(): void
    {
        $token = AccountToken::issue(AccountToken::SIGN_IN, 'dana@example.org');

        $this->assertEquals('dana@example.org', AccountToken::findUsable(AccountToken::SIGN_IN, $token)?->email);
        $this->assertEquals('dana@example.org', AccountToken::findUsable(AccountToken::SIGN_IN, $token)?->email);

        $consumed = AccountToken::consume(AccountToken::SIGN_IN, $token);
        $this->assertEquals('dana@example.org', $consumed?->email);
        $this->assertNotNull($consumed->used_at);

        $this->assertNull(AccountToken::consume(AccountToken::SIGN_IN, $token));
        $this->assertNull(AccountToken::findUsable(AccountToken::SIGN_IN, $token));
    }

    public function test_token_only_works_for_its_purpose(): void
    {
        $token = AccountToken::issue(AccountToken::EMAIL_CHANGE, 'new@example.org', User::factory()->create());

        $this->assertNull(AccountToken::consume(AccountToken::SIGN_IN, $token));
        $this->assertNull(AccountToken::consume(AccountToken::SIGN_IN, 'unknown'));
        $this->assertNotNull(AccountToken::consume(AccountToken::EMAIL_CHANGE, $token));
    }

    public function test_of_two_concurrent_consumes_only_one_succeeds(): void
    {
        $token = AccountToken::issue(AccountToken::SIGN_IN, 'dana@example.org');
        $other = null;

        // Right before this request marks the token, a second request (another tab, a mail scanner) consumes it.
        // An implementation that checks first and updates afterwards would let both succeed.
        DB::connection()->beforeExecuting(function (string $query) use ($token, &$other) {
            if ($other === null && str_starts_with(strtolower($query), 'update')) {
                $other = false;
                $other = AccountToken::consume(AccountToken::SIGN_IN, $token);
            }
        });

        $this->assertNull(AccountToken::consume(AccountToken::SIGN_IN, $token));
        $this->assertInstanceOf(AccountToken::class, $other);
        $this->assertEquals(1, AccountToken::query()->whereNotNull('used_at')->count());
    }

    public function test_tokens_go_with_their_user(): void
    {
        $user = User::factory()->create();
        AccountToken::issue(AccountToken::EMAIL_CHANGE, 'new@example.org', $user);
        AccountToken::issue(AccountToken::SIGN_IN, 'dana@example.org');

        $user->delete();

        $this->assertEquals(['dana@example.org'], AccountToken::query()->pluck('email')->all());
    }
}
