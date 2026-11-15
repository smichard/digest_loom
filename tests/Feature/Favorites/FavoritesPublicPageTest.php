<?php

namespace Tests\Feature\Favorites;

use App\Billing\Entitlements;
use App\Models\FavoritesPage;
use App\Models\StarredPost;
use App\Models\User;
use App\Rss\RssParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use SimpleXMLElement;
use Tests\InteractsWithBilling;
use Tests\TestCase;

final class FavoritesPublicPageTest extends TestCase
{
    use InteractsWithBilling;
    use RefreshDatabase;

    protected User $user;

    protected FavoritesPage $page;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'https://news.example']);
        Storage::fake('public');
        $this->user = User::factory()->create(['name' => 'jane@corp.example']);
        $this->page = $this->publish();
    }

    protected function publish(array $values = []): FavoritesPage
    {
        $page = FavoritesPage::query()->create(['user_id' => $this->user->id, 'is_public' => true, 'feed_public' => true, 'layout' => 'list', ...$values]);
        $page->ensurePublicId();

        return $page;
    }

    protected function star(string $url, int $starredAt, array $overrides = []): StarredPost
    {
        return $this->user->starredPosts()->create([
            'url' => $url, 'title' => 'Title of ' . $url, 'description' => 'About ' . $url, 'published_at' => 10,
            'feed' => ['name' => 'Tech News', 'color' => '#F00', 'url' => 'https://example.com/feed.xml', 'tags' => [], 'favicon' => ''],
            'feeds' => [], 'starred_at' => $starredAt,
            ...$overrides,
        ]);
    }

    protected function path(string $suffix = ''): string
    {
        return '/' . $this->page->public_id . '/favorites' . $suffix;
    }

    /** The public feed's XML, asserting that it is served and well formed. */
    protected function feed(array $headers = []): SimpleXMLElement
    {
        $response = $this->get($this->path('.xml'), $headers)->assertOk();
        $this->assertStringStartsWith('application/rss+xml', $response->headers->get('Content-Type'));

        $xml = simplexml_load_string((string) $response->getContent());
        $this->assertNotFalse($xml, 'Feed is not well-formed XML');

        return $xml;
    }

    public function test_the_page_shows_the_starred_articles_newest_first(): void
    {
        $this->star('https://example.com/a', strtotime('2026-11-01 10:00:00 UTC'), ['title' => 'Article A']);
        $this->star('https://example.com/b', strtotime('2026-11-02 10:00:00 UTC'), ['title' => 'Article B']);

        $response = $this->get($this->path())->assertOk();

        $response->assertSeeInOrder(['Article B', 'Article A']);
        $response->assertSee('<h1 class="font-heading text-3xl font-semibold">Recommended Reads</h1>', false);
        $response->assertSee('<a href="https://example.com/a" target="_blank" rel="noopener"', false);
        $response->assertSee('Tech News');
        $response->assertSee('2 Nov 2026');
        $response->assertSee('<title>Recommended Reads</title>', false);
        $response->assertDontSee('>Favorites<', false);
        $response->assertSee('data-theme-toggle', false);
        $this->assertStringContainsString('no-cache', (string) $response->headers->get('Cache-Control'));
        $this->assertSame([], $response->headers->getCookies());
    }

    public function test_an_empty_list_shows_the_empty_state(): void
    {
        $this->get($this->path())->assertOk()->assertSee('Nothing starred yet.')->assertDontSee('<ul', false);
    }

    public function test_unstarring_removes_the_article_at_once(): void
    {
        $post = $this->star('https://example.com/a', 100, ['title' => 'Article A']);
        $this->get($this->path())->assertSee('Article A');

        $post->delete();

        $this->get($this->path())->assertOk()->assertDontSee('Article A');
    }

    protected function articleCount(string $html): int
    {
        return substr_count($html, 'rel="noopener"') - substr_count($html, 'aria-label="LinkedIn"') - substr_count($html, 'aria-label="RSS feed"');
    }

    public function test_the_page_size_follows_the_layout(): void
    {
        foreach (range(1, 45) as $i) {
            $this->star("https://example.com/p{$i}", 1000 + $i, ['title' => "Post {$i}"]);
        }

        foreach (['list' => 30, 'cards' => 12, 'two-column' => 12, 'grid' => 24] as $layout => $size) {
            $this->page->update(['layout' => $layout]);
            $first = $this->get($this->path())->assertOk();
            $this->assertSame($size, $this->articleCount((string) $first->getContent()), $layout);
            $first->assertSee('Post 45')->assertDontSee('Post ' . (45 - $size));
        }

        $this->page->update(['layout' => 'list']);
        $this->assertSame(15, $this->articleCount((string) $this->get($this->path('?page=2'))->assertOk()->getContent()));
        $this->get($this->path('?page=3'))->assertNotFound();
    }

    public function test_the_navigator_of_the_first_of_three_pages(): void
    {
        foreach (range(1, 65) as $i) {
            $this->star("https://example.com/p{$i}", 1000 + $i);
        }

        $response = $this->get($this->path())->assertOk();

        $response->assertSee('<span aria-current="page"', false)->assertDontSee('rel="prev"', false)
            ->assertSee('href="https://news.example' . $this->path('?page=2') . '" rel="next"', false)
            ->assertSeeInOrder(['aria-label="Pages"', 'aria-current="page"', '>1</span>', '>2</a>', '>3</a>', 'Next'], false)
            ->assertDontSee('Older')->assertDontSee('Newer');
        $this->assertStringNotContainsString('&hellip;', (string) $response->getContent());
    }

    public function test_the_navigator_has_gaps_around_a_middle_page(): void
    {
        $this->page->update(['layout' => 'cards']);
        foreach (range(1, 204) as $i) {
            $this->star("https://example.com/p{$i}", 1000 + $i);
        }

        $html = (string) $this->get($this->path('?page=8'))->assertOk()->getContent();
        preg_match('/<nav .*?<\/nav>/s', $html, $nav);
        $text = trim((string) preg_replace('/\s+/', ' ', strip_tags(str_replace('&hellip;', '…', $nav[0]))));

        $this->assertSame('Previous 1 … 6 7 8 9 10 … 17 Next', $text);
        $this->assertStringContainsString('rel="prev"', $nav[0]);
        $this->assertSame(1, substr_count($nav[0], 'aria-current="page"'));
        $this->assertStringContainsString('<span aria-current="page" class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-button bg-accent-soft px-2 font-bold">8</span>', $nav[0]);
    }

    public function test_a_single_page_has_no_navigator(): void
    {
        $this->star('https://example.com/a', 100);

        $this->get($this->path())->assertOk()->assertDontSee('aria-label="Pages"', false);
    }

    public function test_it_is_404_when_not_public(): void
    {
        $this->page->update(['is_public' => false, 'feed_public' => false]);
        $this->get($this->path())->assertNotFound();
        $this->get($this->path('.xml'))->assertNotFound();

        $this->page->update(['is_public' => true]);
        $this->get($this->path())->assertOk();
    }

    public function test_unknown_ids_and_other_shapes_are_404(): void
    {
        $this->get('/aaaaaaaaaaaa/favorites')->assertNotFound();
        $this->get('/aaaaaaaaaaaa/favorites.xml')->assertNotFound();
        $this->get('/' . $this->user->id . '/favorites')->assertNotFound();
    }

    public function test_a_suspended_account_is_404(): void
    {
        $this->user->forceFill(['suspended_at' => now()])->save();

        $this->get($this->path())->assertNotFound();
        $this->get($this->path('.xml'))->assertNotFound();
    }

    public function test_a_plan_without_the_page_is_404_and_the_settings_apply_again_after_an_upgrade(): void
    {
        $this->enableBilling();
        $subscription = $this->subscribe($this->user, 'pro');
        $this->get($this->path())->assertOk();

        $subscription->delete();
        app(Entitlements::class)->forget($this->user->id);
        $this->get($this->path())->assertNotFound();
        $this->get($this->path('.xml'))->assertNotFound();

        $this->subscribe($this->user, 'pro');
        app(Entitlements::class)->forget($this->user->id);
        $this->get($this->path())->assertOk();
    }

    public function test_the_account_is_gone_with_the_row(): void
    {
        $this->user->delete();

        $this->get($this->path())->assertNotFound();
        $this->assertSame(0, DB::table('favorites_pages')->count());
    }

    public function test_the_page_shows_the_author_details_and_never_the_sign_in_name(): void
    {
        $this->get($this->path())->assertOk()->assertDontSee('jane@corp.example')->assertDontSee('Jane')->assertDontSee('LinkedIn');

        $this->user->update(['author_name' => 'Jane Doe', 'author_linkedin' => 'https://www.linkedin.com/in/jane-doe', 'author_picture' => 'author-pictures/1/abc', 'author_picture_ext' => 'jpg']);

        $response = $this->get($this->path())->assertOk()->assertSee('Jane Doe')->assertDontSee('jane@corp.example')
            ->assertSee('<a href="https://www.linkedin.com/in/jane-doe" target="_blank" rel="noopener" aria-label="LinkedIn"', false)
            ->assertSee('author-pictures/1/abc-256.jpg', false);
        $response->assertDontSee('>LinkedIn<', false);
    }

    public function test_the_rss_icon_follows_the_feed_switch_and_sits_beside_or_without_linkedin(): void
    {
        $feed = 'https://news.example/' . $this->page->public_id . '/favorites.xml';

        // Feed on, no LinkedIn profile: the RSS icon alone, with no negative margin
        $response = $this->get($this->path())->assertOk()->assertSee('<a href="' . $feed . '" target="_blank" rel="noopener" aria-label="RSS feed"', false);
        $response->assertDontSee('aria-label="LinkedIn"', false);
        $response->assertDontSee('-ml-3', false);

        // Beside LinkedIn the RSS icon moves closer to it
        $this->user->update(['author_name' => 'Jane', 'author_linkedin' => 'https://www.linkedin.com/in/jane']);
        $this->get($this->path())->assertSeeInOrder(['aria-label="LinkedIn"', 'aria-label="RSS feed"'], false)
            ->assertSee('aria-label="RSS feed" class="inline-flex size-11 items-center justify-center rounded-button hover:text-accent-text focus-visible:outline-2 focus-visible:outline-offset-2 -ml-3"', false);

        $this->page->update(['feed_public' => false]);
        $this->get($this->path())->assertOk()->assertDontSee('RSS feed')->assertDontSee('favorites.xml');
    }

    public function test_each_layout_has_its_own_markup(): void
    {
        $this->star('https://example.com/a', 100, ['title' => 'Article A', 'description' => 'The description.', 'thumbnail' => 'shared/pic.jpg']);
        $this->star('https://example.com/b', 200, ['title' => 'Article B', 'thumbnail' => '']);

        $list = (string) $this->get($this->path())->assertOk()->getContent();
        $this->assertStringContainsString('divide-y', $list);
        $this->assertStringNotContainsString('<img src="https://news.example/storage/shared/pic.jpg"', $list);
        $this->assertStringNotContainsString('The description.', $list);

        $this->page->update(['layout' => 'cards']);
        $cards = (string) $this->get($this->path())->assertOk()->getContent();
        $this->assertStringContainsString('<img src="', $cards);
        $this->assertStringContainsString('shared/pic.jpg', $cards);
        $this->assertStringContainsString('The description.', $cards);
        $this->assertStringNotContainsString('sm:grid-cols-2', $cards);
        // The article without a picture has the neutral placeholder
        $this->assertSame(1, substr_count($cards, 'bg-accent-soft'));

        $this->page->update(['layout' => 'two-column']);
        $two = (string) $this->get($this->path())->assertOk()->getContent();
        $this->assertStringContainsString('sm:grid-cols-2', $two);
        $this->assertStringContainsString('The description.', $two);
        $this->assertStringNotContainsString('lg:grid-cols-3', $two);

        $this->page->update(['layout' => 'grid']);
        $grid = (string) $this->get($this->path())->assertOk()->getContent();
        $this->assertStringContainsString('grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4', $grid);
        $this->assertStringContainsString('The description.', $grid);
    }

    public function test_only_the_grid_uses_the_full_page_width(): void
    {
        foreach (['list', 'cards', 'two-column'] as $layout) {
            $this->page->update(['layout' => $layout]);
            $this->get($this->path())->assertOk()
                ->assertSee('<main class="mx-auto w-full max-w-3xl flex-1', false)
                // The chrome stays in the narrow column too
                ->assertSee('mx-auto flex max-w-5xl items-center justify-between', false)
                ->assertSee('mx-auto max-w-5xl px-4 py-10', false);
        }

        $this->page->update(['layout' => 'grid']);
        $this->get($this->path())->assertOk()
            ->assertDontSee('max-w-3xl', false)
            ->assertSee('<main class="mx-auto w-full flex-1 px-4', false)
            // The header and footer span the page, in line with the grid
            ->assertSee('mx-auto flex max-w-none items-center justify-between', false)
            ->assertSee('mx-auto max-w-none px-4 py-10', false);
    }

    public function test_the_public_pages_declare_the_brand_icons_with_absolute_paths(): void
    {
        $html = (string) $this->get($this->path())->assertOk()->getContent();

        foreach (['svg+xml" href' => 'favicon.svg', 'x-icon" href' => 'favicon.ico'] as $type => $file) {
            $this->assertMatchesRegularExpression('#<link rel="icon" type="image/' . preg_quote($type, '#') . '="https?://[^"/]+/icons/' . preg_quote($file, '#') . '">#', $html);
        }
        $this->assertMatchesRegularExpression('#<link rel="apple-touch-icon" href="https?://[^"/]+/icons/apple-touch-icon.png">#', $html);
        $this->assertMatchesRegularExpression('#<link rel="manifest" href="https?://[^"/]+/icons/site.webmanifest">#', $html);
    }

    public function test_the_author_icons_share_a_centred_row_with_the_name(): void
    {
        $this->user->update(['author_name' => 'Jane Doe', 'author_linkedin' => 'https://www.linkedin.com/in/jane-doe']);

        $response = $this->get($this->path())->assertOk();

        $response->assertSee('<p class="flex flex-wrap items-center gap-x-1">', false);
        $response->assertDontSee('align-middle', false);
    }

    public function test_text_is_escaped(): void
    {
        $this->star('https://example.com/a', 100, ['title' => '<script>alert(1)</script>', 'feed' => ['name' => '<b>Feed</b>']]);

        $this->get($this->path())->assertOk()->assertDontSee('<script>alert', false)->assertDontSee('<b>Feed</b>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_the_public_feed_has_the_page_as_its_link_and_no_token(): void
    {
        $this->star('https://example.com/a', 100, ['title' => 'Article A']);

        $response = $this->get($this->path('.xml'))->assertOk();
        $this->assertStringStartsWith('application/rss+xml', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('no-cache', (string) $response->headers->get('Cache-Control'));
        $xml = simplexml_load_string((string) $response->getContent());
        $this->assertNotFalse($xml);
        $this->assertSame('https://news.example' . $this->path(), (string) $xml->channel->link);
        $self = $xml->channel->children('http://www.w3.org/2005/Atom')->link;
        $this->assertSame('https://news.example' . $this->path('.xml'), (string) $self->attributes()['href']);
        $this->assertSame('Article A', (string) $xml->channel->item[0]->title);
        $this->assertStringNotContainsString('token=', (string) $response->getContent());
        $this->assertSame([], $response->headers->getCookies());
    }

    public function test_the_feed_is_404_while_its_switch_is_off(): void
    {
        $this->page->update(['feed_public' => false]);
        $this->get($this->path('.xml'))->assertNotFound();
        $this->get($this->path())->assertOk();
    }

    public function test_the_feed_without_the_page_has_the_site_home_as_its_link_and_the_page_is_404(): void
    {
        $this->star('https://example.com/a', 100, ['title' => 'Article A']);
        $this->page->update(['is_public' => false, 'feed_public' => true]);

        $this->get($this->path())->assertNotFound();
        $response = $this->get($this->path('.xml'))->assertOk();
        $xml = simplexml_load_string((string) $response->getContent());
        $this->assertNotFalse($xml);
        $this->assertSame('https://news.example/', (string) $xml->channel->link);
        $this->assertSame('Article A', (string) $xml->channel->item[0]->title);
    }

    public function test_turning_only_the_page_off_keeps_the_feed(): void
    {
        $this->get($this->path('.xml'))->assertOk();
        $this->page->update(['is_public' => false]);

        $this->get($this->path())->assertNotFound();
        $this->get($this->path('.xml'))->assertOk();
    }

    public function test_the_feed_without_the_page_follows_suspension_and_plan(): void
    {
        $this->page->update(['is_public' => false]);
        $this->get($this->path('.xml'))->assertOk();
        $this->user->forceFill(['suspended_at' => now()])->save();
        $this->get($this->path('.xml'))->assertNotFound();
    }

    public function test_the_feed_follows_starring_and_unstarring(): void
    {
        $this->star('https://example.com/a', 100, ['title' => 'Article A']);
        $this->get($this->path('.xml'))->assertOk()->assertSee('Article A');

        // Starring and unstarring need a session; the feed itself is fetched without one
        $this->actingAs($this->user);
        $this->postJson('/starred', ['url' => 'https://example.com/c', 'title' => 'C'])->assertNoContent();
        // The feed is fetched without a session in production; starring and unstarring need one
        Auth::forgetGuards();
        $this->get($this->path('.xml'))->assertOk()->assertSee('C');

        $this->actingAs($this->user);
        $this->deleteJson('/starred', ['url' => 'https://example.com/a'])->assertNoContent();
        Auth::forgetGuards();
        $this->get($this->path('.xml'))->assertOk()->assertDontSee('Article A');
    }

    public function test_the_feed_items_describe_the_starred_post(): void
    {
        $this->star('https://example.com/old', 100);
        $this->star('https://example.com/rust', strtotime('2026-10-21 08:00:00 UTC'), ['title' => 'Rust 2.0 released']);

        $xml = $this->feed();
        $this->assertSame('2.0', (string) $xml['version']);
        $this->assertCount(2, $xml->channel->item);

        $item = $xml->channel->item[0];
        $this->assertSame('Rust 2.0 released', (string) $item->title);
        $this->assertSame('https://example.com/rust', (string) $item->link);
        $this->assertSame('https://example.com/rust', (string) $item->guid);
        $this->assertSame('true', (string) $item->guid['isPermaLink']);
        $this->assertSame('About https://example.com/rust', (string) $item->description);
        $this->assertSame('Tech News', (string) $item->category);
        $this->assertSame('Wed, 21 Oct 2026 08:00:00 +0000', (string) $item->pubDate);

        $this->assertSame('https://example.com/old', (string) $xml->channel->item[1]->link);
    }

    public function test_the_feed_escapes_special_characters(): void
    {
        $this->star('https://example.com/a?x=1&y=2', 100, ['title' => 'AT&T <beta> "test"', 'description' => 'Fish & <chips>']);

        $item = $this->feed()->channel->item[0];
        $this->assertSame('AT&T <beta> "test"', (string) $item->title);
        $this->assertSame('Fish & <chips>', (string) $item->description);
        $this->assertSame('https://example.com/a?x=1&y=2', (string) $item->link);
    }

    public function test_the_empty_feed_is_valid(): void
    {
        $xml = $this->feed();

        $this->assertSame(config('app.name') . ' – Favorites', (string) $xml->channel->title);
        $this->assertCount(0, $xml->channel->item);
    }

    public function test_the_feed_lists_only_the_owners_stars(): void
    {
        $other = User::factory()->create();
        $other->starredPosts()->create([
            'url' => 'https://example.com/a', 'title' => 'Title of a', 'description' => 'About a', 'published_at' => 10,
            'feed' => ['name' => 'Tech News', 'color' => '#F00', 'url' => 'https://example.com/feed.xml', 'tags' => [], 'favicon' => ''],
            'feeds' => [], 'starred_at' => 100,
        ]);
        $this->star('https://example.com/c', 300);

        $items = $this->feed()->channel->item;
        $this->assertCount(1, $items);
        $this->assertSame('https://example.com/c', (string) $items[0]->link);
        $this->assertSame(date(DATE_RSS, 300), (string) $this->feed()->channel->lastBuildDate);
    }

    public function test_the_feed_items_include_kept_thumbnails(): void
    {
        $storage = Storage::fake('public');
        $storage->put('starred/ab12.jpeg', str_repeat('x', 20480));
        $this->star('https://example.com/with', 300, ['thumbnail' => 'starred/ab12.jpeg']);
        $this->star('https://example.com/missing', 200, ['thumbnail' => 'starred/gone.jpeg']);
        $this->star('https://example.com/without', 100);

        $items = $this->feed([
            'X-Forwarded-Host' => 'news.example.com',
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Port' => '443',
        ])->channel->item;

        $enclosure = $items[0]->enclosure;
        $this->assertSame('https://news.example.com/storage/starred/ab12.jpeg', (string) $enclosure['url']);
        $this->assertSame('image/jpeg', (string) $enclosure['type']);
        $this->assertSame('20480', (string) $enclosure['length']);
        $media = $items[0]->children('http://search.yahoo.com/mrss/')->content;
        $this->assertSame('https://news.example.com/storage/starred/ab12.jpeg', (string) $media->attributes()['url']);
        $this->assertSame('image', (string) $media->attributes()['medium']);

        foreach ([1, 2] as $i) {
            $this->assertCount(0, $items[$i]->enclosure);
            $this->assertCount(0, $items[$i]->children('http://search.yahoo.com/mrss/'));
        }
    }

    public function test_the_feed_thumbnails_link_the_bucket(): void
    {
        // A local fake with the bucket's address stands in for the S3 disk
        config(['filesystems.disks.public.driver' => 's3']);
        $storage = Storage::fake('public', ['url' => 'https://storage.googleapis.com/rss-images']);
        $storage->put('starred/ab12.jpeg', str_repeat('x', 100));
        $this->star('https://example.com/with', 300, ['thumbnail' => 'starred/ab12.jpeg']);

        $item = $this->feed()->channel->item[0];

        $this->assertSame('https://storage.googleapis.com/rss-images/starred/ab12.jpeg', (string) $item->enclosure['url']);
        $this->assertSame('https://storage.googleapis.com/rss-images/starred/ab12.jpeg', (string) $item->children('http://search.yahoo.com/mrss/')->content->attributes()['url']);
    }

    public function test_the_feed_can_be_read_by_the_app_parser(): void
    {
        $this->star('https://example.com/a', 1_790_000_000, ['title' => 'First & best']);
        $this->star('https://example.com/b', 1_790_000_100, ['title' => 'Second']);

        $posts = (new RssParser())->rssDataToPosts((string) $this->get($this->path('.xml'))->getContent());

        $this->assertCount(2, $posts);
        $this->assertSame(['Second', 'First & best'], array_column($posts, 'title'));
        $this->assertSame(['https://example.com/b', 'https://example.com/a'], array_column($posts, 'url'));
    }

    public function test_the_feed_self_link_follows_the_configured_address(): void
    {
        // The public addresses are made on APP_URL, so a sub-path installation gets its prefix into them
        config(['app.url' => 'https://example.org/rss']);

        $self = $this->feed()->channel->children('http://www.w3.org/2005/Atom')->link;

        $this->assertSame('https://example.org/rss' . $this->path('.xml'), (string) $self->attributes()['href']);
    }

    public function test_the_personal_feed_and_its_token_are_gone(): void
    {
        $this->star('https://example.com/a', 100);

        $this->get('/favorites')->assertNotFound();
        $this->get('/favorites?token=')->assertNotFound();
        $this->get('/favorites?token=' . str_repeat('a', 40))->assertNotFound();
        $this->get('/favorites?token[]=a')->assertNotFound();
    }

    public function test_the_export_lists_the_page_settings_and_id(): void
    {
        $this->page->update(['layout' => 'cards']);
        $this->actingAs($this->user);

        $export = $this->get('/settings/account/export')->assertOk()->json('favorites_page');

        $this->assertSame(['id' => $this->page->public_id, 'is_public' => true, 'feed_public' => true, 'layout' => 'cards'], $export);
    }

    public function test_the_export_has_no_page_before_the_first_save(): void
    {
        $this->page->delete();
        $this->actingAs($this->user);

        $this->get('/settings/account/export')->assertOk()->assertJsonPath('favorites_page', null);
    }

    public function test_deleting_the_account_deletes_the_page_and_its_address(): void
    {
        $this->actingAs($this->user);
        $this->star('https://example.com/a', 100);

        app(\App\Auth\AccountDeleter::class)->delete($this->user);

        $this->assertSame(0, FavoritesPage::query()->count());
        $this->get($this->path())->assertNotFound();
        $this->get($this->path('.xml'))->assertNotFound();
    }
}
