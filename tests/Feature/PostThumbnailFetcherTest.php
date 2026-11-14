<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Rss\PostThumbnailFetcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class PostThumbnailFetcherTest extends TestCase
{
    use RefreshDatabase;

    public function test_successful_fetch(): void
    {
        $imageData = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAACklEQVR4nGMAAQAABQABDQottAAAAABJRU5ErkJggg==');
        Http::fake([
            'example.com/*' => Http::response(<<<END
<html>
<head>
<meta property="og:image" content="https://exampleb.com/image.png">
</head>
</html>
END),
            'exampleb.com/*' => Http::response($imageData),
        ]);
        $post = Post::factory()->create(['url' => 'http://example.com/cats']);

        $fetcher = app(PostThumbnailFetcher::class);
        $result = $fetcher->fetchAndStoreForPost($post);

        $this->assertTrue($result);
        $expectedPath = storage_path("app/public/thumbs/{$post->feed_id}/{$post->id}.png");
        $this->assertFileExists($expectedPath);

        $content = file_get_contents($expectedPath);
        $this->assertEquals($imageData, $content);
        $this->assertEquals($post->thumbnail, "thumbs/{$post->feed_id}/{$post->id}.png");

        unlink($expectedPath);
    }

    public function test_svg_image_is_not_stored(): void
    {
        Storage::fake('public');
        Http::fake([
            'example.com/*' => Http::response('<meta property="og:image" content="https://exampleb.com/image.svg">'),
            'exampleb.com/*' => Http::response('<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
        ]);
        $post = Post::factory()->create(['url' => 'http://example.com/cats']);

        $result = app(PostThumbnailFetcher::class)->fetchAndStoreForPost($post);

        $this->assertFalse($result);
        $this->assertEquals('', $post->refresh()->thumbnail);
        $this->assertEmpty(Storage::disk('public')->allFiles());
    }

    public function test_post_url_on_private_address_is_not_requested(): void
    {
        Http::fake();
        $post = Post::factory()->create(['url' => 'http://192.168.1.10/cats']);

        $result = app(PostThumbnailFetcher::class)->fetchAndStoreForPost($post);

        $this->assertFalse($result);
        Http::assertNothingSent();
    }

    public function test_opengraph_image_on_private_address_is_not_requested(): void
    {
        Http::fake([
            'example.com/*' => Http::response('<meta property="og:image" content="http://169.254.169.254/latest/meta-data/">'),
        ]);
        $post = Post::factory()->create(['url' => 'http://example.com/cats']);

        $result = app(PostThumbnailFetcher::class)->fetchAndStoreForPost($post);

        $this->assertFalse($result);
        Http::assertSentCount(1);
        Http::assertNotSent(fn ($request) => str_contains($request->url(), '169.254.169.254'));
    }

    public function test_redirect_to_private_address_is_not_followed(): void
    {
        $imageData = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAACklEQVR4nGMAAQAABQABDQottAAAAABJRU5ErkJggg==');
        Http::fake([
            'example.com/*' => Http::response('<meta property="og:image" content="https://exampleb.com/image.png">'),
            'exampleb.com/*' => Http::response('', 302, ['Location' => 'http://10.0.0.5/image.png']),
            '10.0.0.5/*' => Http::response($imageData),
        ]);
        $post = Post::factory()->create(['url' => 'http://example.com/cats']);

        $result = app(PostThumbnailFetcher::class)->fetchAndStoreForPost($post);

        $this->assertFalse($result);
        Http::assertNotSent(fn ($request) => str_contains($request->url(), '10.0.0.5'));
    }

    public function test_redirect_to_public_address_is_followed(): void
    {
        $imageData = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAACklEQVR4nGMAAQAABQABDQottAAAAABJRU5ErkJggg==');
        Http::fake([
            'example.com/*' => Http::response('', 302, ['Location' => 'https://example.org/article']),
            'example.org/*' => Http::response('<meta property="og:image" content="https://exampleb.com/image.png">'),
            'exampleb.com/*' => Http::response($imageData),
        ]);
        $post = Post::factory()->create(['url' => 'http://example.com/cats']);

        $result = app(PostThumbnailFetcher::class)->fetchAndStoreForPost($post);

        $this->assertTrue($result);
        unlink(storage_path("app/public/thumbs/{$post->feed_id}/{$post->id}.png"));
    }

    public function test_metadata_reads_opengraph_title_description_and_image_from_one_page_request(): void
    {
        $imageData = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAACklEQVR4nGMAAQAABQABDQottAAAAABJRU5ErkJggg==');
        Http::fake([
            'example.com/*' => Http::response(<<<END
<html>
<head>
<title>Fallback title</title>
<meta name="description" content="Fallback description">
<meta property="og:title" content="Open Graph title">
<meta property="og:description" content="Open Graph description">
<meta property="og:image" content="https://exampleb.com/image.png">
</head>
</html>
END),
            'exampleb.com/*' => Http::response($imageData),
        ]);

        $metadata = app(PostThumbnailFetcher::class)->fetchMetadataForUrl('https://example.com/article');

        $this->assertEquals('Open Graph title', $metadata['title']);
        $this->assertEquals('Open Graph description', $metadata['description']);
        $this->assertEquals($imageData, $metadata['image']['data']);
        $this->assertEquals('png', $metadata['image']['extension']);
        // The page is read once for all three fields
        Http::assertSentCount(2);
    }

    public function test_metadata_falls_back_to_the_title_tag_and_meta_description(): void
    {
        Http::fake([
            'example.com/*' => Http::response(<<<END
<html>
<head>
<title>Page title</title>
<meta name="description" content="Page description">
</head>
</html>
END),
        ]);

        $metadata = app(PostThumbnailFetcher::class)->fetchMetadataForUrl('https://example.com/article');

        $this->assertEquals('Page title', $metadata['title']);
        $this->assertEquals('Page description', $metadata['description']);
        $this->assertNull($metadata['image']);
        Http::assertSentCount(1);
    }

    public function test_metadata_without_any_metadata_is_empty(): void
    {
        Http::fake(['example.com/*' => Http::response('<html><head></head><body>Nothing</body></html>')]);

        $metadata = app(PostThumbnailFetcher::class)->fetchMetadataForUrl('https://example.com/article');

        $this->assertSame(['title' => '', 'description' => '', 'image' => null], $metadata);
    }

    public function test_metadata_decodes_entities_strips_tags_and_limits_lengths(): void
    {
        $longTitle = str_repeat('T', 1200);
        $longDescription = str_repeat('D', 700);
        Http::fake([
            'example.com/*' => Http::response(<<<END
<html>
<head>
<meta property="og:title" content="Cats &amp; dogs &lt;b&gt;rule&lt;/b&gt;">
<meta property="og:description" content="  {$longDescription}  ">
<meta name="description" content="Ignored">
<title>{$longTitle}</title>
</head>
</html>
END),
        ]);

        $metadata = app(PostThumbnailFetcher::class)->fetchMetadataForUrl('https://example.com/article');

        $this->assertEquals('Cats & dogs rule', $metadata['title']);
        $this->assertEquals(500, mb_strlen($metadata['description']));
    }

    public function test_metadata_of_a_private_address_is_not_requested(): void
    {
        Http::fake();

        $metadata = app(PostThumbnailFetcher::class)->fetchMetadataForUrl('http://192.168.1.10/page');

        $this->assertSame(['title' => '', 'description' => '', 'image' => null], $metadata);
        Http::assertNothingSent();
    }

    public function test_metadata_of_a_failed_fetch_is_empty(): void
    {
        Http::fake(['example.com/*' => Http::response('Nope', 500)]);

        $metadata = app(PostThumbnailFetcher::class)->fetchMetadataForUrl('https://example.com/article');

        $this->assertSame(['title' => '', 'description' => '', 'image' => null], $metadata);
    }

    public function test_metadata_drops_an_svg_image(): void
    {
        Http::fake([
            'example.com/*' => Http::response('<meta property="og:image" content="https://exampleb.com/image.svg">'),
            'exampleb.com/*' => Http::response('<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
        ]);

        $metadata = app(PostThumbnailFetcher::class)->fetchMetadataForUrl('https://example.com/article');

        $this->assertNull($metadata['image']);
    }

    public function test_html_encoding_in_opengraph_url_is_decoded(): void
    {
        $imageData = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAACklEQVR4nGMAAQAABQABDQottAAAAABJRU5ErkJggg==');
        Http::fake([
            'example.com/*' => Http::response(<<<END
<html>
<head>
<meta property="og:image" content="https://exampleb.com/image.png?a=b&amp;c=d">
</head>
</html>
END),
            'https://exampleb.com/image.png?a=b&c=d' => Http::response($imageData),
            'exampleb.com/*' => Http::response('', 404),
        ]);
        $post = Post::factory()->create(['url' => 'http://example.com/cats']);

        $fetcher = app(PostThumbnailFetcher::class);
        $result = $fetcher->fetchAndStoreForPost($post);
        $this->assertTrue($result);

        $expectedPath = storage_path("app/public/thumbs/{$post->feed_id}/{$post->id}.png");
        unlink($expectedPath);
    }
}
