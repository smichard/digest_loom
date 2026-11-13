<?php

namespace Tests\Feature\Mail;

use App\Mail\DigestMail;
use Tests\TestCase;

final class DigestMailTest extends TestCase
{
    protected const string UNSUBSCRIBE = 'https://digest.example/rss/digest/unsubscribe/5?signature=abc';

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.name' => 'DigestLoom', 'app.url' => 'https://digest.example/rss']);
    }

    protected function item(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Kernel 7.0 & friends',
            'url' => 'https://example.com/kernel?a=1&b=2',
            'feed' => 'Tech News',
            'date' => 'Mon 9 Nov, 06:30',
            'description' => 'What changed in the new kernel.',
        ], $overrides);
    }

    public function test_items_link_to_their_posts_with_feed_date_and_description(): void
    {
        $mail = new DigestMail('Morning Briefing', 'daily', [$this->item(), $this->item(['title' => 'No link', 'url' => null, 'description' => ''])], self::UNSUBSCRIBE);

        $mail->assertHasSubject('DigestLoom — Morning Briefing: 2 new posts')
            ->assertSeeInHtml('<a href="https://example.com/kernel?a=1&amp;b=2" style="color: #111827;">Kernel 7.0 &amp; friends</a>', false)
            ->assertSeeInHtml('Tech News · Mon 9 Nov, 06:30', false)
            ->assertSeeInHtml('What changed in the new kernel.')
            ->assertSeeInText("Kernel 7.0 & friends\nTech News · Mon 9 Nov, 06:30\nhttps://example.com/kernel?a=1&b=2\nWhat changed in the new kernel.", false)
            ->assertSeeInText("No link\nTech News · Mon 9 Nov, 06:30\n\n", false)
            ->assertDontSeeInHtml('and 0 more');
        $this->assertStringNotContainsString('<a href="" ', $mail->render());
    }

    public function test_links_to_the_app_and_the_digest_menu_on_app_url(): void
    {
        $mail = new DigestMail('Weekend & Reads', 'weekly', [$this->item()], self::UNSUBSCRIBE, 15);

        $mail->assertHasSubject('DigestLoom — Weekend & Reads: 16 new posts')
            ->assertSeeInHtml('href="https://digest.example/rss/" style="color: #374151;">and 15 more</a>', false)
            ->assertSeeInHtml('href="https://digest.example/rss/" style="display: inline-block;', false)
            ->assertSeeInHtml('Open DigestLoom')
            ->assertSeeInHtml('<a href="https://digest.example/rss/settings/digest" style="color: #6b7280;">Change it in the Digest menu</a>', false)
            ->assertSeeInHtml('<h1 style="margin: 0 0 20px; font-size: 20px;">Weekend &amp; Reads</h1>', false)
            ->assertSeeInHtml("because you turned on the weekly digest “Weekend &amp; Reads”", false)
            ->assertSeeInText("Weekend & Reads\n\n", false)
            ->assertSeeInText('and 15 more: https://digest.example/rss/')
            ->assertSeeInText('Change it in the Digest menu: https://digest.example/rss/settings/digest')
            ->assertSeeInHtml('<a href="' . self::UNSUBSCRIBE . '" style="color: #6b7280;">unsubscribe</a>', false)
            ->assertSeeInText('Unsubscribe: ' . self::UNSUBSCRIBE);
    }

    public function test_single_post_subject(): void
    {
        (new DigestMail('Morning Briefing', 'daily', [$this->item()], self::UNSUBSCRIBE))->assertHasSubject('DigestLoom — Morning Briefing: 1 new post');
    }

    public function test_loads_no_remote_resources(): void
    {
        $html = (new DigestMail('Morning Briefing', 'daily', [$this->item()], self::UNSUBSCRIBE, 3, 'A short overview.'))->render();

        // The brand logos are embedded in the message, which assertions see inlined as data URIs
        $this->assertSame(2, substr_count($html, '<img src="data:image/png;base64,'));
        $this->assertStringNotContainsString('src="http', $html);
        $this->assertStringNotContainsString('<link', $html);
        $this->assertStringNotContainsString('url(', $html);
    }
}
