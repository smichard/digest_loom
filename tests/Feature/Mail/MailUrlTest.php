<?php

namespace Tests\Feature\Mail;

use App\Mail\MailUrl;
use Illuminate\Support\Facades\Route;
use LogicException;
use Tests\TestCase;

final class MailUrlTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Route::get('/_test/mail-url', fn () => ['url' => MailUrl::to('auth/email/abc'), 'page' => url('login')]);
    }

    public function test_links_use_app_url_despite_forged_host_headers(): void
    {
        config(['app.url' => 'https://digest.example']);

        // From a private address the forwarded headers are trusted, so the request itself believes them
        $this->withServerVariables(['REMOTE_ADDR' => '172.18.0.2'])
            ->withHeaders(['Host' => 'evil.example', 'X-Forwarded-Host' => 'evil.example', 'X-Forwarded-Proto' => 'http'])
            ->get('/_test/mail-url')
            ->assertExactJson(['url' => 'https://digest.example/auth/email/abc', 'page' => 'http://evil.example/login']);
    }

    public function test_links_keep_the_sub_path_of_app_url(): void
    {
        config(['app.url' => 'https://example.com/rss/']);

        $this->assertEquals('https://example.com/rss/auth/email/abc', MailUrl::to('/auth/email/abc'));
    }

    public function test_no_link_without_app_url(): void
    {
        config(['app.url' => '']);

        $this->expectException(LogicException::class);
        MailUrl::to('auth/email/abc');
    }
}
