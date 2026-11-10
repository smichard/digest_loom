<?php

namespace Tests;

use App\Models\User;
use App\Net\DnsResolver;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Crypt;
use Tests\Fakes\FakeDnsResolver;

abstract class TestCase extends BaseTestCase
{
    protected FakeDnsResolver $dns;

    protected function setUp(): void
    {
        parent::setUp();

        // No real DNS in tests: every host resolves to a public test address unless a test maps it
        $this->dns = new FakeDnsResolver();
        $this->app->instance(DnsResolver::class, $this->dns);
    }

    /**
     * Built-in backups need SQLite, so the PostgreSQL run skips the tests of what they do.
     */
    protected function skipUnlessBackupsSupported(): void
    {
        if (config('database.default') !== 'sqlite') {
            $this->markTestSkipped('Built-in backups need SQLite.');
        }
    }

    /**
     * Sign in as the given user, or a new local user, for the following requests.
     */
    protected function actingAsUser(?User $user = null): User
    {
        $user ??= User::factory()->create();
        $this->actingAs($user);

        return $user;
    }

    /**
     * Switch to another APP_KEY, as after replacing app.key, optionally keeping old keys for decryption.
     * @param string[] $previousKeys
     */
    protected function useAppKey(string $key, array $previousKeys = []): void
    {
        config(['app.key' => $key, 'app.previous_keys' => $previousKeys]);
        $this->app->forgetInstance('encrypter');
        Crypt::clearResolvedInstance('encrypter');
    }

    protected static function newAppKey(): string
    {
        return 'base64:' . base64_encode(random_bytes(32));
    }
}
