<?php

namespace Tests\Feature\Security;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

final class TrustProxiesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Route::get('/_test/client', fn (Request $request) => [
            'ip' => $request->ip(),
            'secure' => $request->isSecure(),
        ]);
    }

    private function getFrom(string $remoteAddr): TestResponse
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $remoteAddr])
            ->withHeaders([
                'X-Forwarded-For' => '203.0.113.7',
                'X-Forwarded-Proto' => 'https',
            ])
            ->get('/_test/client');
    }

    public function test_forwarded_headers_from_public_address_are_ignored(): void
    {
        $this->getFrom('8.8.8.8')->assertExactJson(['ip' => '8.8.8.8', 'secure' => false]);
    }

    public function test_forwarded_headers_from_private_proxy_are_honoured(): void
    {
        $this->getFrom('172.18.0.2')->assertExactJson(['ip' => '203.0.113.7', 'secure' => true]);
    }

    public function test_wildcard_trusts_every_address(): void
    {
        config(['trustedproxy.proxies' => '*']);

        $this->getFrom('8.8.8.8')->assertExactJson(['ip' => '203.0.113.7', 'secure' => true]);
    }

    public function test_explicit_list_is_trusted(): void
    {
        config(['trustedproxy.proxies' => '8.8.8.0/24, 1.1.1.1']);

        $this->getFrom('8.8.8.8')->assertExactJson(['ip' => '203.0.113.7', 'secure' => true]);
    }

    public function test_explicit_list_replaces_the_private_ranges(): void
    {
        config(['trustedproxy.proxies' => '8.8.8.0/24, 1.1.1.1']);

        $this->getFrom('172.18.0.2')->assertExactJson(['ip' => '172.18.0.2', 'secure' => false]);
    }
}
