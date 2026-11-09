<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class UserTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_fingerprint_follows_the_configured_username_and_password(): void
    {
        $user = User::factory()->create();

        config(['rss_auth.username' => 'admin', 'rss_auth.password' => 'secret', 'rss_auth.password_hash' => '']);
        $first = $user->getAuthPassword();
        $this->assertEquals(hash('sha256', "admin\0secret"), $first);
        $this->assertStringNotContainsString('secret', $first);

        config(['rss_auth.password' => 'changed']);
        $this->assertNotEquals($first, $user->getAuthPassword());

        config(['rss_auth.username' => 'barry', 'rss_auth.password' => 'secret']);
        $this->assertNotEquals($first, $user->getAuthPassword());

        $hash = Hash::make('new');
        config(['rss_auth.username' => 'admin', 'rss_auth.password_hash' => $hash]);
        $this->assertEquals(hash('sha256', "admin\0" . $hash), $user->getAuthPassword());
    }

    public function test_oidc_users_have_no_password_fingerprint(): void
    {
        config(['rss_auth.password' => 'secret']);
        $this->assertSame('', User::factory()->oidc()->create()->getAuthPassword());
    }

    public function test_email_accounts_have_no_password_fingerprint(): void
    {
        config(['rss_auth.password' => 'secret']);
        $user = User::factory()->email()->create();

        $this->assertSame('', $user->getAuthPassword());
        $this->assertEquals([User::EMAIL, $user->email], [$user->auth_provider, $user->auth_subject]);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_feed_token_is_set_on_create_and_unique(): void
    {
        $users = User::factory()->count(20)->create();

        $tokens = $users->pluck('feed_token');
        $this->assertTrue($tokens->every(fn ($token) => strlen($token) === 40));
        $this->assertCount(20, $tokens->unique());
        $this->assertArrayNotHasKey('feed_token', $users->first()->toArray());
    }
}
