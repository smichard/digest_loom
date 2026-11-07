<?php

namespace Tests\Feature\Security;

use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Cookie;
use Tests\TestCase;

final class SecureRequestDefaultsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Route::middleware('web')->get('/_test/session', fn () => 'ok');
    }

    private function sessionCookie(TestResponse $resp): Cookie
    {
        $cookie = $resp->getCookie(config('session.cookie'), false);
        $this->assertNotNull($cookie);

        return $cookie;
    }

    public function test_https_through_trusted_proxy_gets_hsts_and_secure_cookies(): void
    {
        $resp = $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->withHeader('X-Forwarded-Proto', 'https')
            ->get('/_test/session');

        $resp->assertOk();
        $resp->assertHeader('Strict-Transport-Security', 'max-age=31536000');
        $this->assertTrue($this->sessionCookie($resp)->isSecure());
        $this->assertTrue($resp->getCookie('XSRF-TOKEN', false)?->isSecure());
    }

    public function test_plain_http_gets_neither_hsts_nor_secure_cookies(): void
    {
        $resp = $this->get('/_test/session');

        $resp->assertOk();
        $resp->assertHeaderMissing('Strict-Transport-Security');
        $this->assertFalse($this->sessionCookie($resp)->isSecure());
        $this->assertFalse($resp->getCookie('XSRF-TOKEN', false)?->isSecure());
    }

    public function test_hsts_max_age_zero_sends_no_hsts(): void
    {
        config(['security.hsts_max_age' => 0]);

        $resp = $this->withHeader('X-Forwarded-Proto', 'https')->get('/_test/session');

        $resp->assertOk();
        $resp->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_session_secure_cookie_false_wins_over_https(): void
    {
        config(['session.secure' => false]);

        $resp = $this->withHeader('X-Forwarded-Proto', 'https')->get('/_test/session');

        $resp->assertOk();
        $this->assertFalse($this->sessionCookie($resp)->isSecure());
    }

    public function test_session_secure_cookie_true_wins_over_plain_http(): void
    {
        config(['session.secure' => true]);

        $resp = $this->get('/_test/session');

        $resp->assertOk();
        $this->assertTrue($this->sessionCookie($resp)->isSecure());
    }
}
