<?php

namespace Tests\Feature\Auth;

use App\Auth\EmailSignInPolicy;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/**
 * The allowlist reads the config and logs, so it runs with the application although it needs no database.
 */
final class EmailSignInPolicyTest extends TestCase
{
    protected function allow(string $allowed, bool $allowAll = false): void
    {
        config(['rss_auth.email.allowed' => $allowed, 'rss_auth.email.allow_all' => $allowAll]);
    }

    public function test_exact_address(): void
    {
        $this->allow('alice@example.com,bob@example.org');

        $this->assertTrue(EmailSignInPolicy::admits('alice@example.com'));
        $this->assertTrue(EmailSignInPolicy::admits('bob@example.org'));
        $this->assertFalse(EmailSignInPolicy::admits('carol@example.com'));
    }

    public function test_domain_entry_admits_its_addresses_but_not_subdomains(): void
    {
        $this->allow('@example.com');

        $this->assertTrue(EmailSignInPolicy::admits('bob@example.com'));
        $this->assertFalse(EmailSignInPolicy::admits('bob@sub.example.com'));
        $this->assertFalse(EmailSignInPolicy::admits('bob@example.com.evil.example'));
        $this->assertFalse(EmailSignInPolicy::admits('example.com@other.example'));
    }

    public function test_case_and_whitespace_are_ignored_on_both_sides(): void
    {
        $this->allow(' Alice@Example.COM , @Example.Org ,');

        $this->assertTrue(EmailSignInPolicy::admits(' alice@EXAMPLE.com '));
        $this->assertTrue(EmailSignInPolicy::admits('Dana@example.ORG'));
    }

    public function test_allow_all_admits_everyone(): void
    {
        $this->allow('', allowAll: true);

        $this->assertTrue(EmailSignInPolicy::admits('anyone@anywhere.example'));
    }

    public function test_closed_by_default_with_a_logged_warning(): void
    {
        Log::spy();
        $this->allow(' , ');

        $this->assertFalse(EmailSignInPolicy::admits('alice@example.com'));
        Log::shouldHaveReceived('warning')->once()->with('Email sign-in admits nobody yet. Set AUTH_EMAIL_ALLOWED or AUTH_EMAIL_ALLOW_ALL=true.');
    }
}
