<?php

namespace Tests\Feature\Mail;

use App\Mail\AccountDeleted;
use App\Mail\AccountMail;
use App\Mail\ConfirmEmailChange;
use App\Mail\DigestMail;
use App\Mail\EmailChanged;
use App\Mail\NewsletterConfirmationMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Mime\Email;
use Tests\Fakes\TestAccountMail;
use Tests\TestCase;

/**
 * The brand header and footer that mail.layout adds to every account email: the Digest Loom logo and a "Get
 * started" button on top, the logo, address and copyright at the bottom, with the logos embedded in the message.
 */
final class BrandLayoutMailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        TestAccountMail::registerViews();
        config([
            'app.name' => 'DigestLoom',
            'app.url' => 'https://digest.example',
            'mail.default' => 'array',
            'mail.from' => ['address' => 'hello@digest.example', 'name' => 'DigestLoom'],
        ]);
    }

    /**
     * Every mail that extends AccountMail, one factory each
     * @return array<string, array{callable(): AccountMail}>
     */
    public static function accountMails(): array
    {
        return [
            'sign-in or other notice' => [fn () => new TestAccountMail('secret-token-0123456789abcdefghijklmnopq')],
            'email change confirmation' => [fn () => new ConfirmEmailChange('secret-token-0123456789abcdefghijklmnopq', 'hal@new.example')],
            'email changed notice' => [fn () => new EmailChanged('hal@new.example')],
            'account deleted notice' => [fn () => new AccountDeleted('dana')],
            'newsletter confirmation' => [fn () => new NewsletterConfirmationMail('Curator', 'Links Weekly', 'https://digest.example/newsletter/confirm/abc', 7, null, 'https://digest.example/newsletter/links')],
            'digest' => [fn () => new DigestMail('Morning Briefing', 'daily', [[
                'title' => 'Kernel 7.0',
                'url' => 'https://example.com/kernel',
                'feed' => 'Tech News',
                'date' => 'Mon 9 Nov, 06:30',
                'description' => 'What changed.',
            ]], 'https://digest.example/rss/digest/unsubscribe/5?signature=abc')],
        ];
    }

    protected function send(AccountMail $mail): Email
    {
        Mail::to('dana@example.org')->send($mail);

        $messages = Mail::mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $email = $messages[0]->getOriginalMessage();
        $this->assertInstanceOf(Email::class, $email);

        return $email;
    }

    #[DataProvider('accountMails')]
    public function test_the_brand_header_and_footer_surround_the_content(callable $make): void
    {
        $email = $this->send($make());
        $html = (string) $email->getHtmlBody();
        $text = (string) $email->getTextBody();

        // Header: the wordmark, then the button to the brand site, above the footer
        $this->assertStringContainsString('>digest</span> <span style="color: #167D80;">loom</span>', $html);
        $this->assertStringContainsString('href="https://digestloom.app"', $html);
        $this->assertLessThan(strpos($html, AccountMail::FOOTER_ADDRESS), strpos($html, 'Get started'));

        // Footer: the address and the copyright year, below the content and the reason
        $this->assertStringContainsString(AccountMail::FOOTER_ADDRESS, $html);
        $this->assertStringContainsString('© ' . date('Y') . ' Digest Loom', $html);
        $this->assertLessThan(strpos($html, '</body>'), strpos($html, '© '));

        // The text part ends with the same address and copyright line, and has no button
        $this->assertStringEndsWith(AccountMail::FOOTER_ADDRESS . "\n© " . date('Y') . ' Digest Loom', trim($text));
        $this->assertStringNotContainsString('digestloom.app', $text);
    }

    #[DataProvider('accountMails')]
    public function test_no_mail_loads_a_resource_from_a_server(callable $make): void
    {
        $html = (string) $this->send($make())->getHtmlBody();

        $this->assertStringContainsString('<img src="cid:', $html);
        $this->assertDoesNotMatchRegularExpression('/\bsrc="(?:https?:)?\/\//i', $html);
        $this->assertStringNotContainsString('<link', $html);
        $this->assertStringNotContainsString('url(', $html);
    }

    public function test_logos_are_embedded_pngs_with_alternative_text(): void
    {
        $email = $this->send(new TestAccountMail('secret-token-0123456789abcdefghijklmnopq'));
        $html = (string) $email->getHtmlBody();

        $attachments = $email->getAttachments();
        $this->assertCount(2, $attachments);
        $this->assertEqualsCanonicalizing(['symbol-teal.png', 'symbol-white.png'], array_map(fn ($part) => $part->getFilename(), $attachments));

        foreach ($attachments as $part) {
            $this->assertSame('inline', $part->getDisposition());
            $this->assertSame('image/png', $part->getContentType());
            $this->assertStringContainsString('<img src="cid:' . $part->getContentId() . '"', $html);
        }

        preg_match_all('/<img\b[^>]*>/', $html, $images);
        $this->assertCount(2, $images[0]);
        foreach ($images[0] as $image) {
            $this->assertStringContainsString('alt="Digest Loom"', $image);
        }
    }
}
