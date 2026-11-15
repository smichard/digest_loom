<?php

namespace Tests\Feature\Newsletter;

use App\Mail\AccountMail;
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
            // The footer logo is embedded when the message is sent
            if ($source === '[[brand-symbol]]') {
                continue;
            }
            $this->assertStringStartsWith('https://news.example/storage/newsletter/', $source);
        }
    }

    public function test_no_account_mail_header_but_the_brand_footer(): void
    {
        $this->addPost('https://example.com/a', ['title' => 'Post A']);

        ['html' => $html, 'text' => $text] = $this->render();

        $this->assertStringNotContainsString('Get started', $html);
        $this->assertStringContainsString('<!--brand-footer-->', $html);
        $this->assertStringContainsString('src="[[brand-symbol]]" width="32" height="32" alt="Digest Loom"', $html);
        $this->assertStringContainsString(AccountMail::FOOTER_ADDRESS, $html);
        $this->assertStringContainsString('&copy; ' . date('Y') . ' <a href="https://digestloom.app"', $html);
        $this->assertStringEndsWith("--\n" . AccountMail::FOOTER_ADDRESS . "\n© " . date('Y') . " Digest Loom\nhttps://digestloom.app\n", $text);
        // The unsubscribe link comes before the brand footer
        $this->assertLessThan(strpos($html, '<!--brand-footer-->'), strpos($html, '<!--unsubscribe-->'));
        $this->assertLessThan(strpos($text, "--\n" . AccountMail::FOOTER_ADDRESS), strpos($text, 'Unsubscribe:'));
    }

    public function test_the_date_line_links_to_the_online_version_only_with_a_public_page(): void
    {
        $this->travelTo('2026-11-13 10:00:00');
        $this->addPost('https://example.com/a', ['title' => 'Post A']);
        NewsletterProfile::save($this->user, 'Running On Clouds', '', false);

        // Page off: the date only
        ['html' => $html, 'text' => $text] = $this->render();
        $this->assertStringContainsString('<!--meta-->', $html);
        $this->assertStringContainsString('>November 13, 2026</td>', $html);
        $this->assertStringNotContainsString('View online', $html);
        $this->assertStringStartsWith("November 13, 2026\n\n", $text);

        // Page on: the date, a bar and the link to the edition
        NewsletterProfile::save($this->user, 'Running On Clouds', '', true);
        $this->user->unsetRelation('newsletter');
        $number = Newsletter::current($this->user)->number;
        $url = 'https://news.example/newsletter/' . $this->user->newsletter()->value('public_id') . '/running-on-clouds/edition_' . $number;
        ['html' => $html, 'text' => $text] = $this->render();
        $this->assertStringContainsString('November 13, 2026 | <a href="' . $url . '" style="color: #6b7280;">View online</a>', $html);
        $this->assertStringStartsWith("November 13, 2026\nView online: " . $url . "\n", $text);

        // Hidden edition: no link
        Newsletter::current($this->user)->update(['published' => false]);
        ['html' => $html] = $this->render();
        $this->assertStringNotContainsString('View online', $html);
    }

    public function test_list_layout(): void
    {
        $this->design($this->user, ['design_template' => 'list', 'design_accent' => '#123456']);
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
        // The list layout has no pictures; the footer logo is the one image
        $this->assertSame(1, substr_count($html, '<img'));
        $this->assertStringContainsString('src="' . NewsletterRenderer::BRAND_SYMBOL . '"', $html);
        $this->assertStringContainsString(NewsletterRenderer::UNSUBSCRIBE, $html);
        $this->assertMailSafe($html);
    }

    public function test_cards_layout_with_pictures(): void
    {
        $this->design($this->user, ['design_template' => 'cards']);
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
        $this->design($this->user, ['design_template' => 'cards']);
        Storage::disk('public')->put('shared/' . $this->user->id . '-x.jpg', 'img');
        $this->addPost('https://example.com/a', ['thumbnail' => 'shared/' . $this->user->id . '-x.jpg']);

        ['html' => $html] = $this->render();

        $this->assertStringContainsString('<img src="https://storage.googleapis.com/rss-images/newsletter/' . $this->user->id . '-' . sha1('https://example.com/a') . '.jpg"', $html);
        $this->assertStringNotContainsString('news.example/storage', $html);
    }

    public function test_empty_text(): void
    {
        $this->design($this->user, ['design_tagline' => 'HEADER-TEXT']);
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

        $this->assertStringContainsString('Hi all<br>' . "\n" . 'line two</p>', $html);
        $this->assertStringContainsString('<p style="margin: 0 0 12px;">Second paragraph</p>', $html);
    }

    public function test_unsafe_input(): void
    {
        NewsletterProfile::save($this->user, '<b>T</b>', '', false);
        $this->design($this->user, [
            'design_tagline' => '<script>alert(1)</script><img src=x onerror=alert(2)>',
            'design_footer' => '<a href="javascript:x">f</a>',
        ]);
        Newsletter::current($this->user)->update(['free_text' => '<style>body{}</style>"quoted"']);
        $this->addPost('javascript:alert(3)', ['title' => '<i>title</i>', 'description' => '<iframe>', 'feed' => '<u>feed</u>']);

        ['html' => $html, 'text' => $text] = $this->render();

        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringContainsString('&lt;b&gt;T&lt;/b&gt;', $html);
        $this->assertStringContainsString('&lt;i&gt;title&lt;/i&gt;', $html);
        // Raw HTML is escaped, so the quotes of its attributes stay literal text
        $this->assertDoesNotMatchRegularExpression('/<(?:a|img)\b[^>]*(?:href|src)="javascript:/i', $html);
        $this->assertStringContainsString('&lt;a href="javascript:x"&gt;f&lt;/a&gt;', $html);
        $this->assertMailSafe($html);
        // The text part shows the input as it was typed
        $this->assertStringContainsString('<script>alert(1)</script>', $text);
    }

    public function test_markdown_in_the_prose_fields(): void
    {
        $this->design($this->user, ['design_footer' => 'A **bold** footer']);
        Newsletter::current($this->user)->update(['free_text' => "A **bold** word and a [link](https://example.com/a)\n\n- one\n- two"]);

        ['html' => $html, 'text' => $text] = $this->render();

        $this->assertStringContainsString('<strong style="font-weight: bold;">bold</strong>', $html);
        $this->assertStringContainsString('<a style="color: #ff0000; text-decoration: underline;" href="https://example.com/a" target="_blank" rel="noopener noreferrer">link</a>', $html);
        $this->assertStringContainsString('<ul style="margin: 0 0 12px; padding-left: 20px;">', $html);
        $this->assertStringContainsString('<li style="margin: 0 0 4px;">one</li>', $html);
        $this->assertStringContainsString('<strong style="font-weight: bold;">bold</strong> footer', $html);
        // The text part keeps the source
        $this->assertStringContainsString('A **bold** word and a [link](https://example.com/a)', $text);
        $this->assertStringContainsString('A **bold** footer', $text);
    }

    public function test_plain_text_part(): void
    {
        $this->design($this->user, ['design_footer' => 'Imprint line']);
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
        $this->design($this->user, ['design_template' => 'cards', 'design_accent' => '#00aa00', 'design_tagline' => 'Deep header', 'design_footer' => 'Deep footer']);
        Storage::disk('public')->put('shared/' . $this->user->id . '-x.jpg', 'img');
        $this->addPost('https://example.com/a', ['title' => 'Post A', 'thumbnail' => 'shared/' . $this->user->id . '-x.jpg']);
        $this->addPost('https://example.com/b', ['title' => 'Post B']);
        $this->putJson('/newsletter', ['number' => 1, 'subject' => 'S', 'free_text' => 'Free words'])->assertNoContent();
        NewsletterProfile::save($this->user, 'Running On Clouds', '', false);

        $html = $this->get('/newsletter/preview')->assertOk()->assertHeader('Content-Type', 'text/html; charset=UTF-8')->getContent();
        $this->assertStringContainsString('>Running On Clouds</h1>', $html);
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
        $html = (string) preg_replace('/<!--\/?(meta|content|brand-footer)-->/', '', $html);

        $public = NewsletterRenderer::public($html, 'https://news.example/n/running_on_clouds');

        $this->assertStringNotContainsString(NewsletterRenderer::UNSUBSCRIBE, $public);
        $this->assertStringContainsString('<a href="#" style="color: #6b7280;">Unsubscribe</a>', $public);
        $this->assertMatchesRegularExpression('#<body[^>]*><div[^>]*><a href="https://news\.example/n/running_on_clouds"#', $public);
        $this->assertSame(1, substr_count($public, 'All editions'));
    }

    public function test_preview_inlines_the_footer_logo(): void
    {
        $this->addPost('https://example.com/a', ['title' => 'Post A']);

        $html = $this->get('/newsletter/preview')->assertOk()->getContent();

        $this->assertStringContainsString('src="data:image/png;base64,', $html);
        $this->assertStringNotContainsString(NewsletterRenderer::BRAND_SYMBOL, $html);
    }

    public function test_public_edition_has_neither_date_line_nor_brand_footer(): void
    {
        $this->addPost('https://example.com/a', ['title' => 'Post A']);
        NewsletterProfile::save($this->user, 'Running On Clouds', '', true);
        $html = $this->render()['html'];
        $this->assertStringContainsString('View online', $html);

        $public = NewsletterRenderer::public($html, 'https://news.example/n/x');

        $this->assertStringNotContainsString('View online', $public);
        $this->assertStringNotContainsString(date('F j, Y'), $public);
        $this->assertStringNotContainsString('digestloom.app', $public);
        $this->assertStringNotContainsString(AccountMail::FOOTER_ADDRESS, $public);
        $this->assertStringContainsString('Post A', $public);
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
        $this->assertSame('Running On Clouds', $snapshot['design']['title']);

        NewsletterProfile::save($this->user, 'Cloud Notes', '', false);

        $html = app(NewsletterRenderer::class)->render($edition, $snapshot)['html'];
        $this->assertStringContainsString('>Running On Clouds</h1>', $html);
        $this->assertStringNotContainsString('Cloud Notes', $html);
    }

    public function test_the_author_byline_is_shown_when_set_and_left_out_otherwise(): void
    {
        $this->addPost('https://example.com/a', ['title' => 'Post A']);
        ['html' => $html, 'text' => $text] = $this->render();
        $this->assertStringNotContainsString('By ', $html);
        $this->assertStringNotContainsString('LinkedIn', $text);

        NewsletterProfile::save($this->user, 'Running On Clouds', '', true);
        $this->user->update(['author_name' => 'Jane <Doe>', 'author_linkedin' => 'https://www.linkedin.com/in/jane-doe']);
        ['html' => $html, 'text' => $text] = $this->render();
        $this->assertStringContainsString('By <a href="https://www.linkedin.com/in/jane-doe"', $html);
        $this->assertStringContainsString('Jane &lt;Doe&gt;</a>', $html);
        $this->assertStringContainsString('By Jane <Doe>', $text);
        $this->assertStringContainsString('LinkedIn: https://www.linkedin.com/in/jane-doe', $text);
    }

    public function test_the_byline_with_a_name_only_has_no_link_or_picture(): void
    {
        $this->addPost('https://example.com/a', ['title' => 'Post A']);
        NewsletterProfile::save($this->user, 'Running On Clouds', '', true);
        $this->user->update(['author_name' => 'Jane Doe']);

        ['html' => $html] = $this->render();

        $this->assertStringContainsString('By <strong>Jane Doe</strong>', $html);
        $this->assertStringNotContainsString('linkedin.com', $html);
        $this->assertSame(1, substr_count($html, '<img'));
    }

    public function test_the_byline_picture_is_an_absolute_address(): void
    {
        $this->addPost('https://example.com/a', ['title' => 'Post A']);
        NewsletterProfile::save($this->user, 'Running On Clouds', '', true);
        $this->user->update(['author_name' => 'Jane Doe']);
        $this->user->update(['author_picture' => 'newsletter-authors/abc/0123', 'author_picture_ext' => 'jpg']);

        ['html' => $html] = $this->render();

        $this->assertStringContainsString('<img src="https://news.example/storage/newsletter-authors/abc/0123-256.jpg"', $html);
    }
}
