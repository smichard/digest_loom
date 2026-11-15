<?php

namespace Tests\Feature\Newsletter;

use App\Models\User;
use App\Newsletter\NewsletterHeaderImage;
use App\Newsletter\NewsletterProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class NewsletterPublicPageTest extends TestCase
{
    use NewsletterHelpers;
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableNewsletters();
        Storage::fake('public');
        $this->user = User::factory()->create(['email_verified_at' => now()]);
        NewsletterProfile::save($this->user, 'Running On Clouds', 'Notes on the cloud.', true);
    }

    /**
     * Sent editions 1..$count without going through the send, newest sent last.
     * @param list<int> $hidden
     */
    protected function editions(int $count, array $hidden = []): void
    {
        $rows = [];
        for ($number = 1; $number <= $count; $number++) {
            $rows[] = [
                'user_id' => $this->user->id, 'number' => $number, 'status' => 'sent', 'subject' => "Subject {$number}",
                'free_text' => "Words of edition {$number}", 'html' => "<html><body><!--archive-nav--><p>Body {$number}</p><!--unsubscribe--><a href=\"[[newsletter-unsubscribe]]\">Unsubscribe</a><!--/unsubscribe--></body></html>",
                'text' => '', 'sent_at' => Carbon::parse('2026-01-01')->addDays($number), 'published' => !in_array($number, $hidden, true),
                'created_at' => now(), 'updated_at' => now(),
            ];
        }
        foreach (array_chunk($rows, 100) as $chunk) {
            DB::table('newsletter_editions')->insert($chunk);
        }
    }

    protected function image(): void
    {
        $this->actingAs($this->user)->post('/settings/newsletter/header-image', ['image' => UploadedFile::fake()->image('h.jpg', 2400, 800)], ['Accept' => 'application/json'])->assertOk();
        auth()->logout();
        $this->user->unsetRelation('newsletter');
    }

    public function test_overview_metadata_and_header_image(): void
    {
        $this->image();
        $sources = NewsletterHeaderImage::sources($this->user->newsletter()->sole());

        $response = $this->get($this->archive($this->user))->assertOk();

        $response->assertSee('<title>Running On Clouds</title>', false);
        $response->assertSee('<meta name="description" content="Notes on the cloud.">', false);
        $response->assertSee('<link rel="canonical" href="https://news.example' . $this->archive($this->user) . '">', false);
        $response->assertSee('<meta property="og:image" content="' . $sources['src'] . '">', false);
        $response->assertSee('<meta name="twitter:card" content="summary_large_image">', false);
        $response->assertSee('srcset="', false);
        $response->assertSee(' 400w, ', false);
        $response->assertSee(' 1200w"', false);
        $response->assertSee('width="1200" height="400" alt="Running On Clouds" loading="lazy"', false);
        $this->assertStringEndsWith('-1200.jpg', $sources['src']);
    }

    public function test_the_description_is_cut_for_the_meta_tag(): void
    {
        NewsletterProfile::save($this->user, 'Running On Clouds', str_repeat('word ', 80), true);

        $content = $this->get($this->archive($this->user))->assertOk()->getContent();

        preg_match('/<meta name="description" content="([^"]*)"/', $content, $match);
        $this->assertLessThanOrEqual(161, mb_strlen($match[1]));
        $this->assertStringEndsWith('…', $match[1]);
    }

    public function test_the_description_is_rendered_as_markdown(): void
    {
        NewsletterProfile::save($this->user, 'Running On Clouds', "Notes on **the cloud**\n\n- one\n- two", true);

        $response = $this->get($this->archive($this->user))->assertOk();

        $response->assertSee('<strong class="font-bold">the cloud</strong>', false);
        $response->assertSee('<ul class="mt-3 list-disc pl-5">', false);
        // The meta description is the text without the syntax
        $response->assertSee('<meta name="description" content="Notes on the cloud one two">', false);
    }

    public function test_without_an_image_the_overview_has_the_brand_header(): void
    {
        $response = $this->get($this->archive($this->user))->assertOk();

        $response->assertSee('aria-label="Digest Loom"', false);
        $response->assertSee('class="ui-button-primary whitespace-nowrap px-3 text-sm sm:px-4 sm:text-base">Get started', false);
        $response->assertDontSee('<img', false);
        $response->assertDontSee('background-color: #', false);
        $response->assertSee('<h1', false);
        $response->assertSee('<meta name="twitter:card" content="summary">', false);
        $response->assertDontSee('og:image');
    }

    public function test_with_an_image_the_overview_has_no_brand_header(): void
    {
        $this->image();

        $response = $this->get($this->archive($this->user))->assertOk();

        $response->assertSee('alt="Running On Clouds" loading="lazy"', false);
        $response->assertDontSee('Get started');
    }

    public function test_an_edition_page_has_the_brand_header_even_with_an_image(): void
    {
        $this->image();
        $this->editions(1);

        $response = $this->get($this->archive($this->user, 1))->assertOk();

        $response->assertSee('Get started');
        $response->assertDontSee('alt="Running On Clouds" loading="lazy"', false);
        $response->assertSee('og:image', false);
    }

    public function test_every_public_page_has_the_brand_icons_with_absolute_paths(): void
    {
        $this->editions(1);

        foreach ([$this->archive($this->user), $this->archive($this->user, 1)] as $path) {
            $html = (string) $this->get($path)->assertOk()->getContent();

            foreach (['icon" type="image/svg+xml' => 'favicon.svg', 'icon" type="image/x-icon' => 'favicon.ico', 'apple-touch-icon' => 'apple-touch-icon.png', 'manifest' => 'site.webmanifest'] as $rel => $file) {
                $this->assertMatchesRegularExpression('#<link rel="' . preg_quote($rel, '#') . '" href="https?://[^"/]+/icons/' . preg_quote($file, '#') . '">#', $html, $path . ' ' . $file);
            }
        }
    }

    public function test_the_overview_and_editions_keep_the_narrow_chrome(): void
    {
        $this->editions(1);

        foreach ([$this->archive($this->user), $this->archive($this->user, 1)] as $path) {
            $html = (string) $this->get($path)->assertOk()->getContent();
            $this->assertStringContainsString('mx-auto flex max-w-5xl items-center justify-between', $html, $path);
            $this->assertStringContainsString('mx-auto max-w-5xl px-4 py-10', $html, $path);
            $this->assertStringNotContainsString('max-w-none', $html, $path);
        }
    }

    public function test_every_page_ends_with_the_footer(): void
    {
        $this->editions(1);

        foreach ([$this->archive($this->user), $this->archive($this->user, 1)] as $path) {
            $response = $this->get($path)->assertOk();
            $response->assertSee('Curate what matters.');
            $response->assertSee('&copy; ' . date('Y') . ' Digest Loom. All rights reserved.', false);
        }
    }

    public function test_editions_are_a_list_by_default(): void
    {
        $this->editions(2);

        $response = $this->get($this->archive($this->user))->assertOk();

        $response->assertSee('divide-y', false);
        $response->assertDontSee('sm:grid-cols-2', false);
    }

    public function test_the_gallery_shows_cards_with_the_first_link_picture_or_the_placeholder(): void
    {
        $this->editions(3, [3]);
        NewsletterProfile::save($this->user, 'Running On Clouds', 'Hi', true, 'gallery');
        DB::table('newsletter_editions')->where('number', 2)->update(['snapshot' => json_encode(['items' => [
            ['title' => 'No picture', 'picture' => null],
            ['title' => 'With picture', 'picture' => 'https://news.example/storage/newsletter/p.jpg'],
        ]])]);

        $response = $this->get($this->archive($this->user))->assertOk();

        $response->assertSee('sm:grid-cols-2', false);
        $response->assertDontSee('divide-y', false);
        $response->assertSee('<img src="https://news.example/storage/newsletter/p.jpg" alt="" loading="lazy"', false);
        // Edition 1 has no snapshot: the placeholder, no broken image; hidden edition 3 is not a card
        $this->assertSame(1, substr_count((string) $response->getContent(), '<img'));
        $this->assertSame(1, substr_count((string) $response->getContent(), 'bg-accent-soft'));
        $response->assertSeeInOrder(['Subject 2', 'Subject 1'], false);
        $response->assertDontSee('Subject 3');
        $response->assertSee('href="https://news.example' . $this->archive($this->user, 2) . '"', false);
    }

    public function test_a_hostile_name_is_escaped_everywhere(): void
    {
        NewsletterProfile::save($this->user, 'A "quoted" <b>name</b>', "<script>alert(1)</script>", true);
        $this->editions(1);

        foreach ([$this->archive($this->user), $this->archive($this->user, 1)] as $path) {
            $response = $this->get($path)->assertOk();
            $response->assertDontSee('<b>name</b>', false);
            $response->assertDontSee('<script>alert', false);
            $response->assertSee('A &quot;quoted&quot; &lt;b&gt;name&lt;/b&gt;', false);
        }
    }

    public function test_pages_work_without_scripts(): void
    {
        $this->editions(2);

        foreach ([$this->archive($this->user), $this->archive($this->user, 2)] as $path) {
            $html = (string) $this->get($path)->assertOk()->getContent();
            // The toggle is hidden until the script shows it, and the operator's theme is set on the page
            $this->assertStringContainsString('<button type="button" hidden data-theme-toggle', $html);
            $this->assertMatchesRegularExpression('#<html lang="en" data-theme="(light|dark|system)"#', $html);
        }
        $this->get($this->archive($this->user))->assertSee('name="email"', false);
    }

    public function test_a_large_archive_is_paged_newest_first(): void
    {
        $this->editions(120);
        $base = $this->archive($this->user);

        $first = $this->get($base)->assertOk();
        $first->assertSeeInOrder(['Subject 120', 'Subject 71'])->assertDontSee('Subject 70<')->assertSee('Older')->assertDontSee('Newer');
        $first->assertSee('href="https://news.example' . $base . '?page=2"', false);

        $this->get($base . '?page=2')->assertOk()->assertSee('Subject 70<', false)->assertSee('Newer')->assertSee('Older')
            ->assertSee('href="https://news.example' . $base . '"', false)->assertSee('?page=3', false);
        $this->get($base . '?page=3')->assertOk()->assertSee('Subject 20<', false)->assertSee('Subject 1<', false)->assertSee('Newer')->assertDontSee('Older')
            ->assertSee('href="https://news.example' . $base . '?page=2"', false);
        $this->get($base . '?page=4')->assertNotFound();
        $this->get($base . '?page=99')->assertNotFound();
    }

    public function test_the_empty_state(): void
    {
        $this->get($this->archive($this->user))->assertOk()->assertSee('No issues published yet — be there for the first one!')->assertDontSee('Newer');
    }

    public function test_hidden_editions_are_not_listed(): void
    {
        $this->editions(3, [2]);

        $this->get($this->archive($this->user))->assertOk()->assertSee('Subject 3<', false)->assertSee('Subject 1<', false)->assertDontSee('Subject 2<', false);
    }

    public function test_the_overview_stays_cheap_with_many_editions(): void
    {
        $this->editions(600);
        DB::enableQueryLog();

        $response = $this->get($this->archive($this->user))->assertOk();

        $this->assertLessThanOrEqual(8, count(DB::getQueryLog()));
        $this->assertSame(50, substr_count($response->getContent(), '<li class="py-3">'));
        $this->assertStringNotContainsString('Body 600', $response->getContent());
    }

    public function test_an_edition_page(): void
    {
        $this->editions(4, [2]);

        $response = $this->get($this->archive($this->user, 3))->assertOk();

        $response->assertSee('<title>Subject 3</title>', false);
        $response->assertSee('<meta name="description" content="Words of edition 3">', false);
        $response->assertSee('<link rel="canonical" href="https://news.example' . $this->archive($this->user, 3) . '">', false);
        $response->assertSee('<meta property="og:type" content="article">', false);
        $response->assertSee('Body 3');
        $response->assertSee('<p class="px-4 pt-3 text-right text-sm text-black/60 "><time datetime="2026-01-04T', false);
        $response->assertSee('>Jan 4, 2026</time>', false);
        $this->assertSame(1, substr_count((string) $response->getContent(), 'Jan 4, 2026'));
        // The name links to the overview, the neighbours skip the hidden edition, the teaser leads to the form
        $response->assertSee('<a href="https://news.example' . $this->archive($this->user) . '" class="font-bold underline hover:no-underline">Running On Clouds</a>', false);
        $response->assertSee('href="https://news.example' . $this->archive($this->user, 1) . '" rel="prev"', false);
        $response->assertSee('href="https://news.example' . $this->archive($this->user, 4) . '" rel="next"', false);
        $response->assertSee('Enjoyed this issue?');
        $response->assertSee('href="https://news.example' . $this->archive($this->user) . '?from=edition_3#subscribe"', false);
        // As sent, minus the unsubscribe link, and nothing that loads from elsewhere (only the brand's Get started link leaves)
        $response->assertDontSee('Unsubscribe');
        $response->assertDontSee('[[newsletter-unsubscribe]]');
        $page = preg_replace('/<link rel="(?:canonical|icon|apple-touch-icon|manifest)"[^>]*>/', '', $response->getContent());
        $this->assertDoesNotMatchRegularExpression('/<(link|iframe)\b/i', $page);
        $this->assertSame(1, preg_match_all('/<script\b/i', $response->getContent()), 'only the theme switch script');
        $this->assertDoesNotMatchRegularExpression('/\b(?:src|href)="https?:\/\/(?!news\.example|digestloom\.app")/i', $page);
        $this->assertSame([], $response->headers->getCookies());
    }

    public function test_first_and_last_editions_have_one_neighbour_and_a_single_one_has_none(): void
    {
        $this->editions(3);

        $this->get($this->archive($this->user, 1))->assertOk()->assertDontSee('rel="prev"', false)->assertSee('rel="next"', false);
        $this->get($this->archive($this->user, 3))->assertOk()->assertSee('rel="prev"', false)->assertDontSee('rel="next"', false);

        DB::table('newsletter_editions')->whereIn('number', [1, 3])->update(['published' => false]);
        $this->get($this->archive($this->user, 2))->assertOk()->assertDontSee('rel="prev"', false)->assertDontSee('rel="next"', false);
    }

    public function test_the_edition_falls_back_to_the_first_link_and_the_header_image(): void
    {
        $this->image();
        $this->editions(1);
        DB::table('newsletter_editions')->update(['free_text' => '', 'snapshot' => json_encode(['template' => [], 'items' => [['url' => 'https://example.com/a', 'title' => 'First link title', 'description' => '', 'feed_name' => '']]])]);

        $response = $this->get($this->archive($this->user, 1))->assertOk();

        $response->assertSee('<meta name="description" content="First link title">', false);
        $response->assertSee('<meta property="og:image" content="', false);
    }

    public function test_malformed_edition_segments_are_not_found(): void
    {
        $this->editions(3);
        $id = $this->user->newsletter()->sole()->public_id;

        foreach (['edition_abc', 'edition_0', 'edition_03', 'edition_', '3', 'edition_1x', 'Edition_1'] as $segment) {
            $this->get("/newsletter/{$id}/running-on-clouds/{$segment}")->assertNotFound();
        }
        $this->get("/newsletter/{$id}/old-name/edition_abc")->assertNotFound();
    }

    public function test_every_public_route_is_not_found_while_the_page_is_off(): void
    {
        $this->editions(2);
        $paths = [$this->archive($this->user), $this->archive($this->user, 1), $this->archive($this->user, null, 'old-name'), $this->archive($this->user, 1, 'old-name'), $this->archive($this->user) . '?page=2'];

        NewsletterProfile::save($this->user, 'Running On Clouds', 'Notes on the cloud.', false);
        foreach ($paths as $path) {
            $this->get($path)->assertNotFound();
        }

        // Turned on again: the editions' published states were kept
        NewsletterProfile::save($this->user, 'Running On Clouds', 'Notes on the cloud.', true);
        $this->get($this->archive($this->user, 1))->assertOk();
        $this->get($this->archive($this->user, 1, 'old-name'))->assertStatus(301);
    }

    public function test_the_public_layout_loads_the_app_stylesheet_with_the_custom_one(): void
    {
        $layout = (string) file_get_contents(resource_path('views/newsletter/layout.blade.php'));

        $this->assertStringContainsString("@vite(['resources/css/app.css'])", $layout);
        // The only script is the theme switch's
        $this->assertStringNotContainsString('resources/js/app.js', $layout);
        $this->assertStringContainsString('resources/js/public-theme.js', $layout);
        $this->assertStringContainsString("@import './custom.css';", (string) file_get_contents(resource_path('css/app.css')));
    }

    public function test_the_overview_shows_the_author_block(): void
    {
        $id = $this->user->newsletter()->sole()->public_id;
        $this->get("/newsletter/{$id}/running-on-clouds")->assertOk()->assertDontSee('LinkedIn');

        NewsletterProfile::save($this->user, 'Running On Clouds', 'Notes on the cloud.', true);
        $this->user->update(['author_name' => 'Jane Doe', 'author_linkedin' => 'https://www.linkedin.com/in/jane-doe']);
        $this->user->update(['author_picture' => 'newsletter-authors/abc/0123', 'author_picture_ext' => 'jpg']);

        $this->get("/newsletter/{$id}/running-on-clouds")->assertOk()
            ->assertSee('Jane Doe')
            ->assertSee('<a href="https://www.linkedin.com/in/jane-doe" target="_blank" rel="noopener" aria-label="LinkedIn"', false)
            ->assertSee('newsletter-authors/abc/0123-256.jpg', false);
    }

    public function test_the_linkedin_link_is_an_icon_without_visible_text(): void
    {
        $id = $this->user->newsletter()->sole()->public_id;
        NewsletterProfile::save($this->user, 'Running On Clouds', 'Notes on the cloud.', true);
        $this->user->update(['author_name' => 'Jane Doe', 'author_linkedin' => 'https://www.linkedin.com/in/jane-doe']);

        $html = (string) $this->get("/newsletter/{$id}/running-on-clouds")->assertOk()->getContent();

        $this->assertMatchesRegularExpression('#<a href="https://www.linkedin.com/in/jane-doe"[^>]*class="[^"]*size-11[^"]*focus-visible:outline-2[^"]*"[^>]*><svg[^>]*aria-hidden="true"[^>]*><path d="M416 32H31.9[^"]*"/></svg>\s*</a>#', $html);
        $this->assertStringNotContainsString('>LinkedIn<', $html);
    }

    public function test_every_public_page_has_the_theme_toggle_and_one_external_script(): void
    {
        $this->editions(2);
        $id = $this->user->newsletter()->sole()->public_id;

        foreach ([$this->archive($this->user), $this->archive($this->user, 2), "/newsletter/{$id}/running-on-clouds"] as $path) {
            $html = (string) $this->get($path)->assertOk()->getContent();
            $this->assertStringContainsString('data-theme-toggle', $html);
            $this->assertMatchesRegularExpression('#<button type="button" hidden data-theme-toggle aria-pressed="false" aria-label="Switch to dark theme"#', $html);
            $this->assertSame(1, preg_match_all('#<script src="[^"]*public-theme[^"]*"></script>#', $html));
            // No inline script
            $this->assertSame(0, preg_match_all('#<script(?![^>]*\bsrc=)[^>]*>#i', $html));
        }
    }

    public function test_the_toggle_is_over_the_header_image_when_there_is_one(): void
    {
        $this->image();
        $html = (string) $this->get($this->archive($this->user))->assertOk()->getContent();

        $this->assertStringContainsString('<header class="relative">', $html);
        $this->assertStringContainsString('data-theme-toggle', $html);
    }
}
