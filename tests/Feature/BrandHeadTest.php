<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\GeneratesTestData;
use Tests\TestCase;

final class BrandHeadTest extends TestCase
{
    use RefreshDatabase;
    use GeneratesTestData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsUser();
        Queue::fake();
        $this->generateStableTestData();
    }

    public function test_head_links_the_digest_loom_icons_and_no_rss_icons(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        foreach (['icons/favicon.svg', 'icons/favicon.ico', 'icons/apple-touch-icon.png', 'icons/site.webmanifest'] as $href) {
            $this->assertStringContainsString('href="' . $href . '"', $html);
            $this->assertFileExists(public_path($href));
        }
        $this->assertStringNotContainsString('rss-32', $html);
        $this->assertStringNotContainsString('rss-128', $html);
        $this->assertFileDoesNotExist(public_path('icons/rss-32.png'));
        $this->assertFileDoesNotExist(public_path('icons/rss-128.png'));
    }

    public function test_head_has_title_description_and_link_preview_tags(): void
    {
        config(['app.name' => 'Digest Loom']);
        $image = asset('icons/digest-loom-og-light.png');

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('<title>Digest Loom</title>', $html);
        $this->assertStringContainsString('<meta name="description" content="Curate what matters.">', $html);
        $this->assertStringContainsString('<meta property="og:title" content="Digest Loom">', $html);
        $this->assertStringContainsString('<meta property="og:description" content="Curate what matters.">', $html);
        $this->assertStringContainsString('<meta property="og:image" content="' . $image . '">', $html);
        $this->assertStringContainsString('<meta name="twitter:card" content="summary_large_image">', $html);
        $this->assertStringContainsString('<meta name="twitter:image" content="' . $image . '">', $html);
        $this->assertFileExists(public_path('icons/digest-loom-og-light.png'));
    }

    public function test_operator_name_replaces_the_title_but_not_the_icons(): void
    {
        config(['app.name' => 'Acme News']);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('<title>Acme News</title>', $html);
        $this->assertStringContainsString('<meta property="og:site_name" content="Acme News">', $html);
        $this->assertStringContainsString('href="icons/favicon.svg"', $html);
    }

    public function test_default_application_name_is_digest_loom(): void
    {
        $this->assertStringContainsString('APP_NAME="Digest Loom"', file_get_contents(base_path('.env.example')));
        $this->assertStringContainsString("env('APP_NAME', 'Digest Loom')", file_get_contents(config_path('app.php')));
    }
}
