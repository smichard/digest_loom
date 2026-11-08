<?php

namespace Tests\Feature\Commands;

use App\Config\AppSettings;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ReencryptSecretsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_keys_survive_a_rotation(): void
    {
        $keyA = self::newAppKey();
        $keyB = self::newAppKey();
        $alice = User::factory()->create();
        $bob = User::factory()->create();

        $this->useAppKey($keyA);
        (new AppSettings($alice))->save(['ai_api_key' => 'sk-alice']);
        (new AppSettings($bob))->save(['ai_api_key' => 'sk-bob']);

        $this->useAppKey($keyB, [$keyA]);
        $this->artisan('rss:reencrypt-secrets')
            ->expectsOutput('Re-encrypted 2 saved secret(s).')
            ->assertExitCode(0);

        $this->useAppKey($keyB);
        $this->assertEquals('sk-alice', (new AppSettings($alice))->aiApiKey());
        $this->assertEquals('sk-bob', (new AppSettings($bob))->aiApiKey());
    }

    public function test_unreadable_secret_is_reported_by_user_id_only(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        (new AppSettings($alice))->save(['ai_api_key' => 'sk-alice']);

        $this->useAppKey(self::newAppKey());
        (new AppSettings($bob))->save(['ai_api_key' => 'sk-bob']);

        $this->artisan('rss:reencrypt-secrets')
            ->expectsOutput('Re-encrypted 1 saved secret(s).')
            ->expectsOutputToContain("for user IDs: {$alice->id}.")
            ->doesntExpectOutputToContain('sk-alice')
            ->assertExitCode(1);

        $this->assertEquals('sk-bob', (new AppSettings($bob))->aiApiKey());
    }
}
