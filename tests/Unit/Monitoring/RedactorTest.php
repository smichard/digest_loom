<?php

namespace Tests\Unit\Monitoring;

use App\Monitoring\Redactor;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sentry\Breadcrumb;

final class RedactorTest extends TestCase
{
    public static function urls(): array
    {
        return [
            'feed token' => ['https://rss.example.com/favorites?token=abc123', 'https://rss.example.com/favorites?token=[redacted]'],
            'sign-in link' => ['https://rss.example.com/auth/email/AbC123xyz', 'https://rss.example.com/auth/email/[redacted]'],
            'email confirmation' => ['/settings/account/email/AbC123xyz?x=1', '/settings/account/email/[redacted]?x=1'],
            'signed unsubscribe link' => ['/digest/unsubscribe/7?expires=1700000000&signature=f00ba4', '/digest/unsubscribe/7?expires=1700000000&signature=[redacted]'],
            'paddle transaction' => ['/settings/plan?_ptxn=txn_01abc', '/settings/plan?_ptxn=[redacted]'],
            'oidc code' => ['/auth/oidc/callback?state=s&code=secret-code', '/auth/oidc/callback?state=s&code=[redacted]'],
            'in a message' => ['GET /favorites?token=abc123 failed', 'GET /favorites?token=[redacted] failed'],
            'mcp token' => ['Bad tool call with mcp_dl_AbC-123_xyz in it', 'Bad tool call with [redacted] in it'],
            'email address' => ['No account for alice@example.com', 'No account for [redacted]'],
            'other parameters kept' => ['/t/news?autoplay=30', '/t/news?autoplay=30'],
        ];
    }

    #[DataProvider('urls')]
    public function test_scrub(string $text, string $expected): void
    {
        $this->assertSame($expected, Redactor::scrub($text));
    }

    public function test_secret_headers_are_replaced(): void
    {
        $headers = Redactor::scrubHeaders([
            'Authorization' => ['Bearer abc'],
            'cookie' => ['rss_session=abc'],
            'Set-Cookie' => 'rss_session=abc',
            'x-api-key' => ['sk-abc'],
            'Paddle-Signature' => ['ts=1;h1=abc'],
            'referer' => ['https://rss.example.com/favorites?token=abc'],
            'accept' => ['text/html'],
        ]);

        $this->assertSame([
            'Authorization' => '[redacted]',
            'cookie' => '[redacted]',
            'Set-Cookie' => '[redacted]',
            'x-api-key' => '[redacted]',
            'Paddle-Signature' => '[redacted]',
            'referer' => ['https://rss.example.com/favorites?token=[redacted]'],
            'accept' => ['text/html'],
        ], $headers);
    }

    public function test_breadcrumbs_are_scrubbed(): void
    {
        $breadcrumb = Redactor::beforeBreadcrumb(new Breadcrumb(
            Breadcrumb::LEVEL_WARNING,
            Breadcrumb::TYPE_DEFAULT,
            'log.warning',
            'Account email could not be sent',
            ['to' => ['alice@example.com'], 'url' => '/auth/email/AbC123'],
        ));

        $this->assertSame(['to' => ['[redacted]'], 'url' => '/auth/email/[redacted]'], $breadcrumb->getMetadata());
    }
}
