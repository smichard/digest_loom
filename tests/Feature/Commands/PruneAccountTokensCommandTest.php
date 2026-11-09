<?php

namespace Tests\Feature\Commands;

use App\Models\AccountToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

final class PruneAccountTokensCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_deletes_expired_tokens_and_tokens_used_more_than_a_day_ago(): void
    {
        $expired = AccountToken::issue(AccountToken::SIGN_IN, 'expired@example.org');
        $usedLongAgo = AccountToken::issue(AccountToken::SIGN_IN, 'used-long-ago@example.org');
        AccountToken::consume(AccountToken::SIGN_IN, $usedLongAgo);
        $this->travel(25)->hours();
        AccountToken::issue(AccountToken::SIGN_IN, 'unused@example.org');
        $usedRecently = AccountToken::issue(AccountToken::SIGN_IN, 'used-recently@example.org');
        AccountToken::consume(AccountToken::SIGN_IN, $usedRecently);

        $this->artisan('rss:prune-account-tokens')->expectsOutput('Deleted 2 account token(s).')->assertExitCode(0);

        $this->assertEqualsCanonicalizing(['unused@example.org', 'used-recently@example.org'], AccountToken::query()->pluck('email')->all());
        $this->assertNull(AccountToken::findUsable(AccountToken::SIGN_IN, $expired));
    }

    public function test_runs_daily(): void
    {
        Artisan::call('schedule:list');

        $this->assertMatchesRegularExpression('/0\s+0 \* \* \*\s+php artisan rss:prune-account-tokens/', Artisan::output());
    }
}
