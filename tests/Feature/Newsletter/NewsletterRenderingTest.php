<?php

namespace Tests\Feature\Newsletter;

use App\Models\NewsletterTemplate;
use App\Models\User;
use App\Newsletter\Newsletter;
use App\Newsletter\NewsletterProfile;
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
        NewsletterProfile::save($this->user, 'The Weekly', '', false);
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

    public function test_pictures_link_the_bucket(): void
    {
        // A local fake with the bucket's address stands in for the S3 disk
        config(['filesystems.disks.public.driver' => 's3']);
        Storage::fake('public', ['url' => 'https://storage.googleapis.com/rss-images']);
        $this->template($this->user, ['layout' => NewsletterTemplate::CARDS]);
        Storage::disk('public')->put('shared/' . $this->user->id . '-x.jpg', 'img');
        $this->addPost('https://example.com/a', ['thumbnail' => 'shared/' . $this->user->id . '-x.jpg']);

        ['html' => $html] = $this->render();

        $this->assertStringContainsString('<img src="https://storage.googleapis.com/rss-images/newsletter/' . $this->user->id . '-' . sha1('https://example.com/a') . '.jpg"', $html);
        $this->assertStringNotContainsString('news.example/storage', $html);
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
        NewsletterProfile::save($this->user, '<b>T</b>', '', false);
        $this->template($this->user, [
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
        $deepDive = $this->template($this->user, ['name' => 'Deep dive', 'layout' => NewsletterTemplate::CARDS, 'accent_color' => '#00aa00', 'header' => 'Deep header', 'footer' => 'Deep footer']);
        Storage::disk('public')->put('shared/' . $this->user->id . '-x.jpg', 'img');
        $this->addPost('https://example.com/a', ['title' => 'Post A', 'thumbnail' => 'shared/' . $this->user->id . '-x.jpg']);
        $this->addPost('https://example.com/b', ['title' => 'Post B']);
        $this->putJson('/newsletter', ['number' => 1, 'subject' => 'S', 'free_text' => 'Free words', 'template_id' => $deepDive->id])->assertNoContent();
        NewsletterProfile::save($this->user, 'Running On Clouds', '', false);

        $html = $this->get('/newsletter/preview')->assertOk()->assertHeader('Content-Type', 'text/html; charset=UTF-8')->getContent();
        $this->assertStringContainsString('>Running On Clouds</h1>', $html);
        $this->assertStringNotContainsString('Deep dive', $html);
        foreach (['Deep header', 'Free words', 'Post A', 'Post B', 'Deep footer', '#00aa00', '<img'] as $expected) {
            $this->assertStringContainsString($expected, $html);
        }
        $this->assertStringContainsString('<a href="#" style="color: #6b7280;">Unsubscribe (placeholder)</a>', $html);
        $this->assertStringNotContainsString(NewsletterRenderer::UNSUBSCRIBE, $html);

        // No plain-text variant any more: the query is ignored
        $this->get('/newsletter/preview?format=text')->assertOk()->assertHeader('Content-Type', 'text/html; charset=UTF-8');
    }

    public function test_another_user(): void
    {
        $this->addPost('https://example.com/secret', ['title' => 'Secret post']);
        Newsletter::current($this->user)->update(['free_text' => 'Secret words']);

        $this->actingAs(User::factory()->create());
        $html = $this->get('/newsletter/preview')->assertOk()->getContent();

        $this->assertStringNotContainsString('Secret', $html);
    }

    public function test_public_edition(): void
    {
        $this->addPost('https://example.com/a', ['title' => 'Post A']);
        $html = $this->render()['html'];
        $this->assertStringContainsString(NewsletterRenderer::ARCHIVE_NAV, $html);
        $this->assertStringContainsString(NewsletterRenderer::UNSUBSCRIBE_START, $html);

        $public = NewsletterRenderer::public($html, 'https://news.example/n/running_on_clouds');

        $this->assertStringNotContainsString('Unsubscribe', $public);
        $this->assertStringNotContainsString(NewsletterRenderer::UNSUBSCRIBE, $public);
        $this->assertStringNotContainsString('<!--', $public);
        $this->assertStringContainsString('Post A', $public);
        $this->assertMatchesRegularExpression('#<body[^>]*>\n<div[^>]*><a href="https://news\.example/n/running_on_clouds"[^>]*>&larr; All editions</a></div>#', $public);
        $this->assertMailSafe($public);
    }

    public function test_public_edition_sent_before_the_markers(): void
    {
        $this->addPost('https://example.com/a', ['title' => 'Post A']);
        $html = str_replace([NewsletterRenderer::ARCHIVE_NAV, NewsletterRenderer::UNSUBSCRIBE_START, NewsletterRenderer::UNSUBSCRIBE_END], '', $this->render()['html']);

        $public = NewsletterRenderer::public($html, 'https://news.example/n/running_on_clouds');

        $this->assertStringNotContainsString(NewsletterRenderer::UNSUBSCRIBE, $public);
        $this->assertStringContainsString('<a href="#" style="color: #6b7280;">Unsubscribe</a>', $public);
        $this->assertMatchesRegularExpression('#<body[^>]*><div[^>]*><a href="https://news\.example/n/running_on_clouds"#', $public);
        $this->assertSame(1, substr_count($public, 'All editions'));
    }

    public function test_mail_keeps_the_unsubscribe_link(): void
    {
        $this->addPost('https://example.com/a');
        $documents = $this->render();

        $mail = NewsletterRenderer::personalize($documents['html'], $documents['text'], 'https://news.example/newsletter/unsubscribe/1?signature=x');

        $this->assertStringContainsString('<a href="https://news.example/newsletter/unsubscribe/1?signature=x" style="color: #6b7280;">Unsubscribe</a>', $mail['html']);
        $this->assertStringNotContainsString('All editions', $mail['html']);
    }

    public function test_unnamed_preview_heading(): void
    {
        $this->addPost('https://example.com/a');

        $this->assertStringContainsString('>Newsletter</h1>', $this->render()['html']);
    }

    public function test_sent_edition_keeps_its_heading_after_a_rename(): void
    {
        NewsletterProfile::save($this->user, 'Running On Clouds', '', false);
        $this->addPost('https://example.com/a');
        $edition = Newsletter::current($this->user);
        $snapshot = NewsletterRenderer::snapshot($edition);
        $this->assertSame('Running On Clouds', $snapshot['template']['title']);

        NewsletterProfile::save($this->user, 'Cloud Notes', '', false);

        $html = app(NewsletterRenderer::class)->render($edition, $snapshot)['html'];
        $this->assertStringContainsString('>Running On Clouds</h1>', $html);
        $this->assertStringNotContainsString('Cloud Notes', $html);
    }

    public function test_custom_links_in_the_list_layout(): void
    {
        $this->template($this->user, ['layout' => NewsletterTemplate::LIST, 'accent_color' => '#123456']);
        $this->addPost('https://example.com/a', ['title' => 'Post A']);
        $this->addCustomLink('https://example.com/a', 'https://web.archive.org/web/2026/https://example.com/a', 'Archive');
        $this->addCustomLink('https://example.com/a', 'https://www.example.org/read/2');

        ['html' => $html, 'text' => $text] = $this->render();

        $this->assertStringContainsString('Links:', $html);
        $this->assertStringContainsString('<a href="https://web.archive.org/web/2026/https://example.com/a" style="color: #123456;">Archive</a>', $html);
        $this->assertStringContainsString('<a href="https://www.example.org/read/2" style="color: #123456;">example.org</a>', $html);
        $this->assertLessThan(strpos($html, 'Links:'), strpos($html, 'Post A'));
        $this->assertStringContainsString("Links:\n- Archive: https://web.archive.org/web/2026/https://example.com/a\n- example.org: https://www.example.org/read/2", $text);
        $this->assertMailSafe($html);
    }

    public function test_custom_links_in_the_cards_layout(): void
    {
        $this->template($this->user, ['layout' => NewsletterTemplate::CARDS]);
        $this->addPost('https://example.com/a', ['title' => 'Post A']);
        $this->addCustomLink('https://example.com/a', 'https://example.com/archive', 'Archive');

        ['html' => $html] = $this->render();

        $this->assertStringContainsString('Links:', $html);
        $this->assertStringContainsString('>Archive</a>', $html);
        // Below the description and above "Read more"
        $this->assertLessThan(strpos($html, 'Read more'), strpos($html, 'Links:'));
        $this->assertMailSafe($html);
    }

    public function test_a_label_with_markup_is_escaped(): void
    {
        $this->addPost('https://example.com/a', ['title' => 'Post A']);
        $this->addCustomLink('https://example.com/a', 'https://example.com/archive', '<b>x</b>');

        ['html' => $html, 'text' => $text] = $this->render();

        $this->assertStringContainsString('&lt;b&gt;x&lt;/b&gt;', $html);
        $this->assertStringNotContainsString('<b>x</b>', $html);
        // The text part shows the input as it was typed
        $this->assertStringContainsString('- <b>x</b>: https://example.com/archive', $text);
    }

    public function test_an_item_without_links_has_no_links_heading(): void
    {
        $this->addPost('https://example.com/a', ['title' => 'Post A']);

        ['html' => $html, 'text' => $text] = $this->render();

        $this->assertStringNotContainsString('Links:', $html);
        $this->assertStringNotContainsString('Links:', $text);
    }

    public function test_preview_shows_the_links(): void
    {
        $this->addPost('https://example.com/a', ['title' => 'Post A']);
        $this->addCustomLink('https://example.com/a', 'https://example.com/archive', 'Archive');

        $html = $this->get('/newsletter/preview')->assertOk()->getContent();

        $this->assertStringContainsString('Links:', $html);
        $this->assertStringContainsString('>Archive</a>', $html);
    }

    protected function addCustomLink(string $postUrl, string $url, ?string $label = null): void
    {
        $this->user->customLinks()->create([
            'post_url' => $postUrl,
            'post_hash' => sha1($postUrl),
            'url' => $url,
            'label' => $label,
            'position' => (int) $this->user->customLinks()->where('post_hash', sha1($postUrl))->max('position') + 1,
        ]);
    }
}
