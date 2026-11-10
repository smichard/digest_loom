<?php

namespace Tests\Feature\Newsletter;

use App\Models\NewsletterTemplate;
use App\Models\User;
use App\Newsletter\Newsletter;
use App\Newsletter\NewsletterRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class NewsletterRenderingTest extends TestCase
{
    use NewsletterHelpers;
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableNewsletters();
        Storage::fake('public');
        $this->user = $this->actingAsUser();
    }

    protected function addPost(string $url, array $values = []): void
    {
        $this->sharePost($this->user, $url, $values);
        $this->postJson('/newsletter/items', ['url' => $url])->assertNoContent();
    }

    /**
     * @return array{html: string, text: string}
     */
    protected function render(): array
    {
        $edition = Newsletter::current($this->user);
        return app(NewsletterRenderer::class)->render($edition, NewsletterRenderer::snapshot($edition));
    }

    protected function assertMailSafe(string $html): void
    {
        $this->assertDoesNotMatchRegularExpression('/<style|<script|<link|<iframe|<object|@import|url\(/i', $html);
        preg_match_all('/\bsrc="([^"]*)"/', $html, $sources);
        foreach ($sources[1] as $source) {
            $this->assertStringStartsWith('https://news.example/storage/newsletter/', $source);
        }
    }

    public function test_list_layout(): void
    {
        $this->template($this->user, ['layout' => NewsletterTemplate::LIST, 'accent_color' => '#123456']);
        Storage::disk('public')->put('shared/' . $this->user->id . '-x.jpg', 'img');
        $this->addPost('https://example.com/a', ['title' => 'Post A', 'thumbnail' => 'shared/' . $this->user->id . '-x.jpg']);
        $this->addPost('https://example.com/b', ['title' => 'Post B']);

        ['html' => $html] = $this->render();

        $this->assertStringContainsString('The Weekly', $html);
        $this->assertStringContainsString('Hello readers', $html);
        $this->assertStringContainsString('Imprint: Example GmbH', $html);
        $this->assertStringContainsString('#123456', $html);
        $this->assertStringContainsString('href="https://example.com/a"', $html);
        $this->assertLessThan(strpos($html, 'Post B'), strpos($html, 'Post A'));
        // The list layout has no pictures
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringContainsString(NewsletterRenderer::UNSUBSCRIBE, $html);
        $this->assertMailSafe($html);
    }

    public function test_cards_layout_with_pictures(): void
    {
        $this->template($this->user, ['layout' => NewsletterTemplate::CARDS]);
        Storage::disk('public')->put('shared/' . $this->user->id . '-x.jpg', 'img');
        $this->addPost('https://example.com/a', ['thumbnail' => 'shared/' . $this->user->id . '-x.jpg']);

        ['html' => $html] = $this->render();

        $this->assertStringContainsString('<img src="https://news.example/storage/newsletter/' . $this->user->id . '-' . sha1('https://example.com/a') . '.jpg"', $html);
        $this->assertStringContainsString('Read more', $html);
        $this->assertMailSafe($html);
    }

    public function test_empty_text(): void
    {
        $this->template($this->user, ['header' => 'HEADER-TEXT']);
        $this->addPost('https://example.com/a', ['title' => 'Post A']);

        ['html' => $html] = $this->render();

        // No free text block: the header is directly above the links
        $between = substr($html, strpos($html, 'HEADER-TEXT'), strpos($html, 'Post A') - strpos($html, 'HEADER-TEXT'));
        $this->assertStringNotContainsString('margin: 0 0 12px', $between);
    }

    public function test_free_text_paragraphs(): void
    {
        Newsletter::current($this->user)->update(['free_text' => "Hi all\nline two\n\nSecond paragraph"]);

        ['html' => $html] = $this->render();

        $this->assertStringContainsString('Hi all<br />' . "\n" . 'line two</p>', $html);
        $this->assertStringContainsString('<p style="margin: 0 0 12px;">Second paragraph</p>', $html);
    }

    public function test_unsafe_input(): void
    {
        $this->template($this->user, [
            'title' => '<b>T</b>',
            'header' => '<script>alert(1)</script><img src=x onerror=alert(2)>',
            'footer' => '<a href="javascript:x">f</a>',
        ]);
        Newsletter::current($this->user)->update(['free_text' => '<style>body{}</style>"quoted"']);
        $this->addPost('javascript:alert(3)', ['title' => '<i>title</i>', 'description' => '<iframe>', 'feed' => '<u>feed</u>']);

        ['html' => $html, 'text' => $text] = $this->render();

        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringContainsString('&lt;b&gt;T&lt;/b&gt;', $html);
        $this->assertStringContainsString('&lt;i&gt;title&lt;/i&gt;', $html);
        $this->assertDoesNotMatchRegularExpression('/(href|src)="javascript:/i', $html);
        $this->assertStringContainsString('&lt;a href=&quot;javascript:x&quot;&gt;f&lt;/a&gt;', $html);
        $this->assertMailSafe($html);
        // The text part shows the input as it was typed
        $this->assertStringContainsString('<script>alert(1)</script>', $text);
    }

    public function test_plain_text_part(): void
    {
        $this->template($this->user, ['footer' => 'Imprint line']);
        Newsletter::current($this->user)->update(['free_text' => 'My words']);
        $this->addPost('https://example.com/a', ['title' => 'Post A']);

        ['text' => $text] = $this->render();

        $this->assertStringContainsString('My words', $text);
        $this->assertStringContainsString("Post A\nExample Feed\nhttps://example.com/a", $text);
        $this->assertStringContainsString('Imprint line', $text);
        $this->assertStringContainsString('Unsubscribe: ' . NewsletterRenderer::UNSUBSCRIBE, $text);
        $this->assertStringNotContainsString('&', $text);
    }

    public function test_personalize(): void
    {
        $documents = NewsletterRenderer::personalize('<a href="' . NewsletterRenderer::UNSUBSCRIBE . '">', 'U: ' . NewsletterRenderer::UNSUBSCRIBE, 'https://x/u?a=1&b=2');

        $this->assertSame('<a href="https://x/u?a=1&amp;b=2">', $documents['html']);
        $this->assertSame('U: https://x/u?a=1&b=2', $documents['text']);
    }

    public function test_preview(): void
    {
        $this->template($this->user, ['name' => 'Weekly', 'layout' => NewsletterTemplate::LIST]);
        $deepDive = $this->template($this->user, ['name' => 'Deep dive', 'title' => 'Deep Dive', 'layout' => NewsletterTemplate::CARDS, 'accent_color' => '#00aa00', 'header' => 'Deep header', 'footer' => 'Deep footer']);
        Storage::disk('public')->put('shared/' . $this->user->id . '-x.jpg', 'img');
        $this->addPost('https://example.com/a', ['title' => 'Post A', 'thumbnail' => 'shared/' . $this->user->id . '-x.jpg']);
        $this->addPost('https://example.com/b', ['title' => 'Post B']);
        $this->putJson('/newsletter', ['number' => 1, 'subject' => 'S', 'free_text' => 'Free words', 'template_id' => $deepDive->id])->assertNoContent();

        $response = $this->get('/newsletter/preview')->assertOk()->assertHeader('Content-Type', 'text/html; charset=UTF-8');
        $html = $response->getContent();
        foreach (['Deep Dive', 'Deep header', 'Free words', 'Post A', 'Post B', 'Deep footer', '#00aa00', '<img'] as $expected) {
            $this->assertStringContainsString($expected, $html);
        }
        $this->assertStringContainsString('<a href="#" style="color: #6b7280;">Unsubscribe (placeholder)</a>', $html);
        $this->assertStringNotContainsString(NewsletterRenderer::UNSUBSCRIBE, $html);

        $text = $this->get('/newsletter/preview?format=text')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8')->getContent();
        $this->assertStringContainsString('Unsubscribe: (placeholder)', $text);
    }

    public function test_another_user(): void
    {
        $this->addPost('https://example.com/secret', ['title' => 'Secret post']);
        Newsletter::current($this->user)->update(['free_text' => 'Secret words']);

        $this->actingAs(User::factory()->create());
        $html = $this->get('/newsletter/preview')->assertOk()->getContent();

        $this->assertStringNotContainsString('Secret', $html);
    }
}
