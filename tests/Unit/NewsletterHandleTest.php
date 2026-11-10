<?php

namespace Tests\Unit;

use App\Models\NewsletterHandle;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class NewsletterHandleTest extends TestCase
{
    /**
     * The cases tests/js/newsletter.test.js checks too, so the menu's live preview shows the handle that is saved.
     * @return array<string, array{string, string}>
     */
    public static function sharedCases(): array
    {
        $cases = json_decode((string) file_get_contents(__DIR__ . '/../Fixtures/newsletter-handles.json'), true);

        return array_combine(array_column($cases, 0), $cases);
    }

    #[DataProvider('sharedCases')]
    public function test_handle_from_the_name(string $name, string $handle): void
    {
        $this->assertSame($handle, NewsletterHandle::from($name));
    }

    public function test_examples_from_the_spec(): void
    {
        $this->assertSame('running_on_clouds', NewsletterHandle::from('Running On Clouds'));
        $this->assertSame('cafe_bar_co', NewsletterHandle::from('Café, Bar & Co.'));
    }

    public function test_short_handles_are_refused(): void
    {
        $this->assertSame(NewsletterHandle::TOO_SHORT, NewsletterHandle::refusal(''));
        $this->assertSame(NewsletterHandle::TOO_SHORT, NewsletterHandle::refusal('ab'));
        $this->assertNull(NewsletterHandle::refusal('abc'));
    }

    public function test_reserved_handles_are_refused(): void
    {
        config(['mail.from.address' => 'Rss-Mail@example.org']);

        foreach (['postmaster', 'abuse', 'admin', 'mailer_daemon', 'no_reply', 'rss_mail'] as $handle) {
            $this->assertSame(NewsletterHandle::UNUSABLE, NewsletterHandle::refusal($handle), $handle);
        }
        $this->assertNull(NewsletterHandle::refusal('running_on_clouds'));
    }

    public function test_without_a_sender_address_only_the_list_is_reserved(): void
    {
        config(['mail.from.address' => null]);

        $this->assertNull(NewsletterHandle::refusal('rss_mail'));
    }
}
