<?php

namespace Tests\Feature\Favorites;

use App\Billing\Entitlements;
use App\Models\FavoritesPage;
use App\Models\StarredPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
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

    public function test_the_page_shows_the_starred_articles_newest_first(): void
    {
        $this->star('https://example.com/a', strtotime('2026-11-01 10:00:00 UTC'), ['title' => 'Article A']);
        $this->star('https://example.com/b', strtotime('2026-11-02 10:00:00 UTC'), ['title' => 'Article B']);

        $response = $this->get($this->path())->assertOk();

        $response->assertSeeInOrder(['Article B', 'Article A']);
        $response->assertSee('<h1 class="font-heading text-3xl font-semibold">Favorites</h1>', false);
        $response->assertSee('<a href="https://example.com/a" target="_blank" rel="noopener"', false);
        $response->assertSee('Tech News');
        $response->assertSee('2 Nov 2026');
        $response->assertSee('<title>Favorites</title>', false);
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

    public function test_it_is_paged_by_thirty_with_older_and_newer_links(): void
    {
        foreach (range(1, 45) as $i) {
            $this->star("https://example.com/p{$i}", 1000 + $i, ['title' => "Post {$i}"]);
        }

        $first = $this->get($this->path())->assertOk();
        $this->assertSame(30, substr_count((string) $first->getContent(), 'rel="noopener" class="font-bold'));
        $first->assertSee('Post 45')->assertDontSee('Post 15')
            ->assertSee('href="https://news.example' . $this->path('?page=2') . '" rel="next"', false)->assertDontSee('rel="prev"', false);

        $second = $this->get($this->path('?page=2'))->assertOk();
        $this->assertSame(15, substr_count((string) $second->getContent(), 'rel="noopener" class="font-bold'));
        $second->assertSee('Post 15')->assertSee('rel="prev"', false)->assertDontSee('rel="next"', false);

        $this->get($this->path('?page=3'))->assertNotFound();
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

        // Feed on, no LinkedIn profile: the RSS icon alone
        $response = $this->get($this->path())->assertOk()->assertSee('<a href="' . $feed . '" aria-label="RSS feed"', false);
        $response->assertDontSee('aria-label="LinkedIn"', false);

        $this->user->update(['author_name' => 'Jane', 'author_linkedin' => 'https://www.linkedin.com/in/jane']);
        $this->get($this->path())->assertSeeInOrder(['aria-label="LinkedIn"', 'aria-label="RSS feed"'], false);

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
        $this->assertStringNotContainsString($this->user->feed_token, (string) $response->getContent());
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

    public function test_a_newly_starred_article_is_in_both_feeds(): void
    {
        $this->star('https://example.com/new', 100, ['title' => 'Brand new']);

        $this->get($this->path('.xml'))->assertOk()->assertSee('Brand new');
        $this->get('/favorites?token=' . $this->user->feed_token)->assertOk()->assertSee('Brand new');
    }

    public function test_the_token_feed_works_without_a_page(): void
    {
        $this->page->update(['is_public' => false, 'feed_public' => false]);
        $this->star('https://example.com/a', 100);

        $this->get('/favorites?token=' . $this->user->feed_token)->assertOk();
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
