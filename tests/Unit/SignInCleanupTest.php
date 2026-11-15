<?php

namespace Tests\Unit;

use App\Models\SignInCleanup;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class SignInCleanupTest extends TestCase
{
    use RefreshDatabase;

    public function test_provider_user_id_is_the_part_after_the_issuer(): void
    {
        $this->assertSame('1234567890', SignInCleanup::providerUserId('https://idp.example:8443/realms/rss|1234567890'));
        $this->assertSame('dana', SignInCleanup::providerUserId('https://idp.example/realms/rss|dana'));
    }

    public function test_an_entry_is_filled_from_the_account_and_is_unique_per_identity(): void
    {
        $dana = User::factory()->oidc()->create([
            'auth_subject' => 'https://idp.example:8443/realms/rss|1234567890',
            'name' => 'Dana',
            'email' => 'dana@example.org',
            'last_login_at' => '2026-11-10 07:04:00',
        ]);

        $entry = SignInCleanup::forUser($dana, SignInCleanup::BY_ADMIN);

        $this->assertSame($dana->auth_subject, $entry->auth_subject);
        $this->assertSame('1234567890', $entry->provider_user_id);
        $this->assertSame(['Dana', 'dana@example.org', SignInCleanup::BY_ADMIN], [$entry->name, $entry->email, $entry->deleted_by]);
        $this->assertSame('2026-11-10 07:04:00', $entry->last_signed_in_at?->format('Y-m-d H:i:s'));
        $this->assertNotNull($entry->created_at);

        $this->expectException(QueryException::class);
        SignInCleanup::forUser($dana);
    }

    public function test_entries_for_identities_with_an_account_are_excluded(): void
    {
        $dana = User::factory()->oidc()->create();
        SignInCleanup::forUser($dana);
        SignInCleanup::query()->create([
            'auth_subject' => 'https://idp.example/realms/rss|gone',
            'provider_user_id' => 'gone',
        ]);

        $this->assertSame(['gone'], SignInCleanup::withoutAccount()->pluck('provider_user_id')->all());
    }
}
