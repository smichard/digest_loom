<?php

namespace Tests\Unit;

use App\Models\Newsletter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class NewsletterUrlNameTest extends TestCase
{
    /**
     * The same cases as tests/js/newsletter.test.js, so the menu's preview shows the address that is used.
     * @return array<string, array{string, string}>
     */
    public static function names(): array
    {
        $cases = [];
        foreach (json_decode((string) file_get_contents(__DIR__ . '/../Fixtures/newsletter-url-names.json'), true) as [$name, $segment]) {
            $cases[$name] = [$name, $segment];
        }

        return $cases;
    }

    #[DataProvider('names')]
    public function test_url_name(string $name, string $segment): void
    {
        $this->assertSame($segment, Newsletter::urlName($name));
    }

    public function test_examples_from_the_spec(): void
    {
        $this->assertSame('cafe-bar-co', Newsletter::urlName('Café, Bar & Co.'));
        $this->assertSame('newsletter', Newsletter::urlName('!!!'));
    }
}
