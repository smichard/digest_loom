<?php

namespace Tests\Feature\Newsletter;

use App\Models\User;
use App\Newsletter\Newsletter;
use App\Newsletter\NewsletterProfile;
use App\Newsletter\NewsletterRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class NewsletterDesignRenderingTest extends TestCase
{
    use NewsletterHelpers;
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableNewsletters();
        Storage::fake('public');
        $this->user = $this->actingAsUser(User::factory()->create(['email_verified_at' => now()]));
        NewsletterProfile::save($this->user, 'Running On Clouds', '', false);
    }

    protected function addPost(string $url, array $values = []): void
    {
        $this->sharePost($this->user, $url, $values);
        $this->postJson('/newsletter/items', ['url' => $url])->assertNoContent();
    }

    protected function addPosts(int $count): void
    {
        for ($i = 1; $i <= $count; $i++) {
            Storage::disk('public')->put('shared/' . $this->user->id . "-{$i}.jpg", 'img');
            $this->addPost("https://example.com/{$i}", ['title' => "Post {$i}", 'thumbnail' => 'shared/' . $this->user->id . "-{$i}.jpg"]);
        }
    }

    /**
     * @return array{html: string, text: string}
     */
    protected function render(?array $snapshot = null): array
    {
        $edition = Newsletter::current($this->user);

        return app(NewsletterRenderer::class)->render($edition, $snapshot ?? NewsletterRenderer::snapshot($edition));
    }

    /**
     * Assert the needles appear in this order.
     * @param list<string> $needles
     */
    protected function assertInOrder(array $needles, string $haystack): void
    {
        $last = -1;
        foreach ($needles as $needle) {
            $position = strpos($haystack, $needle);
            $this->assertNotFalse($position, $needle);
            $this->assertGreaterThan($last, $position, $needle);
            $last = $position;
        }
    }

    protected function uploadImage(): string
    {
        $edition = Newsletter::current($this->user);
        $this->post('/newsletter/image', ['number' => $edition->number, 'image' => UploadedFile::fake()->image('d.jpg', 1200, 400)], ['Accept' => 'application/json'])->assertOk();

        return (string) $edition->fresh()->header_image;
    }

    public function test_default_blocks_in_order(): void
    {
        $this->design($this->user, ['design_tagline' => 'TAGLINE', 'design_footer' => 'FOOTER']);
        Newsletter::current($this->user)->update(['free_text' => 'BODY', 'secondary_text' => 'CLOSING']);
        $this->addPost('https://example.com/a', ['title' => 'LINK']);

        ['html' => $html, 'text' => $text] = $this->render();

        $this->assertInOrder(['>Running On Clouds</h1>', 'TAGLINE', 'BODY', 'LINK', 'FOOTER', '<!--unsubscribe-->', '<!--brand-footer-->'], $html);
        // Secondary text and header image are off by default
        $this->assertStringNotContainsString('CLOSING', $html);
        $this->assertStringNotContainsString('newsletter-designs', $html);
        $this->assertInOrder(['Running On Clouds', 'TAGLINE', 'BODY', 'LINK', 'FOOTER', 'Unsubscribe:', 'https://digestloom.app'], $text);
        // One separator before the unsubscribe line, one before the brand footer
        $this->assertSame(2, substr_count($text, "--\n"));
    }

    public function test_custom_order_in_html_and_text(): void
    {
        $image = $this->uploadImage();
        $this->design($this->user, ['design_blocks' => ['links', 'closing', 'header_image', 'footer', 'body', 'title'], 'design_footer' => 'FOOTER']);
        Newsletter::current($this->user)->update(['free_text' => 'BODY', 'secondary_text' => 'CLOSING']);
        $this->addPost('https://example.com/a', ['title' => 'LINK']);

        ['html' => $html, 'text' => $text] = $this->render();

        $this->assertInOrder(['LINK', 'CLOSING', $image . '-1200.jpg', 'FOOTER', 'BODY', '>Running On Clouds</h1>', '<!--unsubscribe-->'], $html);
        $this->assertInOrder(['LINK', 'CLOSING', 'FOOTER', 'BODY', 'Running On Clouds', 'Unsubscribe:'], $text);
        $this->assertStringNotContainsString($image, $text);

        $this->design($this->user, ['design_blocks' => ['body', 'closing', 'links']]);
        ['text' => $text] = $this->render();
        $this->assertInOrder(['BODY', 'CLOSING', 'LINK', 'Unsubscribe:'], $text);
        $this->assertStringNotContainsString('Running On Clouds', $text);
        $this->assertStringNotContainsString('FOOTER', $text);
    }

    public function test_blocks_off_and_empty(): void
    {
        $this->design($this->user, ['design_blocks' => ['links'], 'design_tagline' => 'TAGLINE', 'design_footer' => 'FOOTER']);
        Newsletter::current($this->user)->update(['free_text' => 'BODY']);
        $this->addPost('https://example.com/a', ['title' => 'LINK']);

        ['html' => $html] = $this->render();
        foreach (['<h1', 'TAGLINE', 'BODY', 'FOOTER'] as $absent) {
            $this->assertStringNotContainsString($absent, $html);
        }
        $this->assertStringContainsString('LINK', $html);
        $this->assertStringContainsString('<!--unsubscribe-->', $html);

        // On, but nothing to show: no rows for them
        $this->design($this->user, ['design_blocks' => ['header_image', 'title', 'body', 'links', 'closing', 'footer'], 'design_tagline' => '', 'design_footer' => '']);
        Newsletter::current($this->user)->update(['free_text' => '', 'secondary_text' => '']);
        ['html' => $html] = $this->render();
        $this->assertStringNotContainsString('border-top: 1px solid #e5e7eb', $html);
        $this->assertStringNotContainsString('margin: 0 0 12px', $html);
        $this->assertSame(1, substr_count($html, '<img'));
    }

    public function test_list_cards_and_two_column_cards(): void
    {
        $this->addPosts(3);

        $this->design($this->user, ['design_template' => 'list']);
        ['html' => $html] = $this->render();
        $this->assertSame(1, substr_count($html, '<img'));
        $this->assertStringNotContainsString('width="50%"', $html);

        $this->design($this->user, ['design_template' => 'cards']);
        ['html' => $html] = $this->render();
        $this->assertSame(3, substr_count($html, 'width="550"'));
        $this->assertStringNotContainsString('width="50%"', $html);

        $this->design($this->user, ['design_template' => 'grid']);
        ['html' => $html] = $this->render();
        $this->assertSame(3, substr_count($html, 'width="268"'));
        // Two rows of two cells: the third card alone on the left, the right cell empty
        $this->assertSame(4, substr_count($html, 'width="50%"'));
        $this->assertMatchesRegularExpression('#Post 3.*?</table>\s*</td>\s*<td width="50%"[^>]*>\s*</td>#s', $html);
        $this->assertInOrder(['Post 1', 'Post 2', 'Post 3'], $html);
    }

    public function test_four_cards_make_two_full_rows(): void
    {
        $this->addPosts(4);
        $this->design($this->user, ['design_template' => 'grid']);

        ['html' => $html] = $this->render();

        $this->assertSame(4, substr_count($html, 'width="268"'));
        $this->assertSame(2, substr_count($html, 'table-layout: fixed'));
        $this->assertDoesNotMatchRegularExpression('#<td width="50%"[^>]*>\s*</td>#', $html);
    }

    public function test_texts_are_escaped(): void
    {
        $this->design($this->user, [
            'design_blocks' => ['title', 'links', 'closing', 'footer'],
            'design_tagline' => "<script>alert(1)</script>\nline two",
            'design_footer' => '<a href="javascript:x">f</a>',
        ]);
        Newsletter::current($this->user)->update(['secondary_text' => '<b>bye</b><!--unsubscribe-->']);

        ['html' => $html] = $this->render();

        // The raw HTML is an escaped block, and the line after it a paragraph
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringContainsString('<p style="margin: 0 0 12px;">line two</p>', $html);
        $this->assertStringContainsString('&lt;b&gt;bye&lt;/b&gt;&lt;!--unsubscribe--&gt;', $html);
        $this->assertStringContainsString('&lt;a href="javascript:x"&gt;f&lt;/a&gt;', $html);
        $this->assertSame(1, substr_count($html, '<!--unsubscribe-->'));
        $this->assertStringNotContainsString('<script', $html);
    }

    public function test_accent_colour(): void
    {
        $this->design($this->user, ['design_accent' => '#cc3300']);
        $this->addPost('https://example.com/a');

        ['html' => $html] = $this->render();

        $this->assertStringContainsString('color: #cc3300;">Running On Clouds</h1>', $html);
        $this->assertStringContainsString('border-left: 3px solid #cc3300', $html);
    }

    public function test_snapshot_carries_the_design(): void
    {
        $image = $this->uploadImage();
        $this->design($this->user, ['design_template' => 'grid', 'design_blocks' => ['header_image', 'links']]);
        Newsletter::current($this->user)->update(['secondary_text' => 'Bye']);

        $design = NewsletterRenderer::snapshot(Newsletter::current($this->user))['design'];

        $this->assertSame('grid', $design['template']);
        $this->assertSame(['header_image', 'links'], $design['blocks']);
        $this->assertSame('Bye', $design['closing']);
        $this->assertSame('Running On Clouds', $design['title']);
        $this->assertSame(['src' => 'https://news.example/storage/' . $image . '-1200.jpg', 'width' => 1200, 'height' => 400], $design['image']);
    }

    public function test_an_old_snapshot_renders_as_before(): void
    {
        Newsletter::current($this->user)->update(['free_text' => 'BODY']);
        $snapshot = [
            'template' => ['name' => 'Weekly', 'title' => 'Old Name', 'header' => 'OLD-HEADER', 'footer' => 'OLD-FOOTER', 'accent_color' => '#00aa00', 'layout' => 'cards'],
            'author' => null,
            'items' => [['url' => 'https://example.com/a', 'title' => 'LINK', 'description' => '', 'feed_name' => 'Feed', 'picture' => 'https://news.example/storage/newsletter/x.jpg']],
        ];

        ['html' => $html, 'text' => $text] = $this->render($snapshot);

        $this->assertInOrder(['color: #00aa00;">Old Name</h1>', 'OLD-HEADER', 'BODY', 'LINK', 'OLD-FOOTER', '<!--unsubscribe-->'], $html);
        $this->assertStringContainsString('width="550"', $html);
        $this->assertInOrder(['Old Name', 'OLD-HEADER', 'BODY', 'LINK', 'OLD-FOOTER', 'Unsubscribe:'], $text);
    }

    public function test_preview_follows_the_design_and_sent_editions_do_not(): void
    {
        Queue::fake();
        $this->recipient($this->user, 'a@example.com');
        $this->addPost('https://example.com/a', ['title' => 'Post A']);
        $this->design($this->user, ['design_accent' => '#111111', 'design_footer' => 'First footer']);
        $this->postJson('/newsletter/send', ['edition_number' => 1])->assertOk();
        $sent = $this->user->newsletterEditions()->where('number', 1)->sole()->html;

        $this->addPost('https://example.com/b', ['title' => 'Post B']);
        $this->design($this->user, ['design_accent' => '#222222', 'design_footer' => 'Second footer', 'design_template' => 'cards']);

        $preview = $this->get('/newsletter/preview')->assertOk()->getContent();
        $this->assertStringContainsString('#222222', $preview);
        $this->assertStringContainsString('Second footer', $preview);

        $this->assertSame($sent, $this->user->newsletterEditions()->where('number', 1)->sole()->html);
        $this->assertStringContainsString('#111111', $sent);
        $this->assertStringContainsString('First footer', $sent);
        $this->get('/newsletter/editions/1')->assertOk();
    }

    public function test_each_edition_shows_its_own_image(): void
    {
        Queue::fake();
        $this->recipient($this->user, 'a@example.com');
        $this->addPost('https://example.com/a', ['title' => 'Post A']);
        $this->design($this->user, ['design_blocks' => ['header_image', 'links']]);
        $first = $this->uploadImage();

        $this->get('/newsletter')->assertInertia(fn ($page) => $page->where('image_shown', true)->where('edition.image', fn ($src) => str_contains($src, $first)));
        $this->assertStringContainsString($first, $this->get('/newsletter/preview')->assertOk()->getContent());

        $this->postJson('/newsletter/send', ['edition_number' => 1])->assertOk();
        $sent = $this->user->newsletterEditions()->where('number', 1)->sole();
        $this->assertStringContainsString($first, $sent->html);

        // The next draft starts empty, and its own image leaves the sent edition as it was
        $this->get('/newsletter')->assertInertia(fn ($page) => $page->where('edition.number', 2)->where('edition.image', null));
        $second = $this->uploadImage();
        $this->assertNotSame($first, $second);
        $this->assertSame($sent->html, $sent->fresh()->html);
        $this->assertStringContainsString($first, $sent->fresh()->html);
        $this->assertStringContainsString($second, $this->get('/newsletter/preview')->getContent());
        $this->assertStringNotContainsString($first, $this->get('/newsletter/preview')->getContent());
    }

    public function test_archive_pages_of_old_and_new_editions(): void
    {
        Queue::fake();
        NewsletterProfile::save($this->user, 'Running On Clouds', '', true);
        $this->recipient($this->user, 'a@example.com');
        // An edition sent before designs: stored HTML with the old snapshot
        $old = $this->markSent($this->user);
        $old->update(['published' => true, 'snapshot' => ['template' => ['title' => 'Old', 'layout' => 'list'], 'items' => []], 'html' => '<html><body><p>OLD-EDITION</p></body></html>']);

        $image = $this->uploadImage();
        $this->design($this->user, ['design_blocks' => ['header_image', 'title', 'links']]);
        $this->addPost('https://example.com/a', ['title' => 'Post A']);
        $this->postJson('/newsletter/send', ['edition_number' => 2])->assertOk();

        $this->get($this->archive($this->user, 1))->assertOk()->assertSee('OLD-EDITION', false);
        $this->get($this->archive($this->user, 2))->assertOk()->assertSee('Post A')->assertSee($image . '-1200.jpg', false);
    }
}
