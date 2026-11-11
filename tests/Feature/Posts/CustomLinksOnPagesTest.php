<?php

namespace Tests\Feature\Posts;

use App\Models\CustomLink;
use App\Models\Feed;
use App\Models\Post;
use App\Models\SharedPost;
use App\Models\StarredPost;
use App\Models\User;
use App\Models\UserFeed;
use App\Posts\CustomLinks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class CustomLinksOnPagesTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private User $other;

    private Feed $feed;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        $this->user = User::factory()->create();
        $this->other = User::factory()->create();
        $this->feed = Feed::factory()->create();

        foreach ([$this->user, $this->other] as $user) {
            UserFeed::factory()->create(['user_id' => $user->id, 'feed_id' => $this->feed->id, 'tags' => ['news']]);
        }
        foreach (range(1, 30) as $number) {
            Post::factory()->create([
                'feed_id' => $this->feed->id,
                'url' => $this->postUrl($number),
                'title' => 'Post ' . $number,
                'description' => 'About post ' . $number,
                'published_at' => time() - $number,
            ]);
        }
    }

    public function test_a_page_of_posts_takes_all_its_links_in_one_query(): void
    {
        foreach (range(1, 30) as $number) {
            $this->addLink($this->user, $this->postUrl($number), 'https://example.com/archive/' . $number, 'Archive ' . $number);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();
        $response = $this->actingAs($this->user)->get('/');
        $queries = array_values(array_filter(
            DB::getQueryLog(),
            fn (array $query) => str_contains($query['query'], 'custom_links'),
        ));
        DB::disableQueryLog();

        $response->assertOk();
        $this->assertCount(1, $queries, 'The page should take its links in one query');

        $props = $this->props($response);
        $this->assertCount(30, $props['customLinks']);
        $this->assertSame(
            [['url' => 'https://example.com/archive/1', 'label' => 'Archive 1', 'position' => 1]],
            array_map(
                fn (array $link) => ['url' => $link['url'], 'label' => $link['label'], 'position' => $link['position']],
                $props['customLinks'][$this->postUrl(1)],
            ),
        );
    }

    public function test_the_tag_feed_starred_and_share_pages_carry_the_links(): void
    {
        $this->addLink($this->user, $this->postUrl(1), 'https://example.com/archive/1');
        $star = $this->star($this->user, $this->postUrl(1));
        $this->addLink($this->user, $star->url, 'https://example.com/archive/star');
        $share = $this->share($this->user, $this->postUrl(2));
        $this->addLink($this->user, $share->url, 'https://example.com/archive/share');

        $tag = $this->actingAs($this->user)->get('/t/news');
        $this->assertArrayHasKey($this->postUrl(1), $this->props($tag)['customLinks']);

        $feed = $this->actingAs($this->user)->get('/f/' . urlencode(urlencode($this->feed->url)));
        $this->assertArrayHasKey($this->postUrl(1), $this->props($feed)['customLinks']);

        $starred = $this->actingAs($this->user)->get('/starred');
        $this->assertArrayHasKey($this->postUrl(1), $this->props($starred)['customLinks']);

        $shared = $this->actingAs($this->user)->get('/share');
        $this->assertArrayHasKey($this->postUrl(2), $this->props($shared)['customLinks']);
    }

    public function test_another_user_does_not_see_the_links(): void
    {
        $this->addLink($this->user, $this->postUrl(1), 'https://example.com/archive/1');

        $props = $this->props($this->actingAs($this->other)->get('/'));

        $this->assertSame([], $props['customLinks']);
    }

    /**
     * @return array<string, mixed>
     */
    private function props(TestResponse $response): array
    {
        $props = [];
        $response->assertInertia(function (Assert $page) use (&$props) {
            $props = $page->toArray()['props'];
        });

        return $props;
    }

    private function addLink(User $user, string $postUrl, string $url, ?string $label = null): CustomLink
    {
        return $user->customLinks()->create([
            'post_url' => $postUrl,
            'post_hash' => CustomLinks::hash($postUrl),
            'url' => $url,
            'label' => $label,
            'position' => (int) $user->customLinks()->where('post_hash', CustomLinks::hash($postUrl))->max('position') + 1,
        ]);
    }

    private function postUrl(int $number): string
    {
        return 'https://example.com/post/' . $number;
    }

    private function star(User $user, string $url): StarredPost
    {
        return $user->starredPosts()->create([
            'url' => $url,
            'title' => 'Title',
            'description' => '',
            'published_at' => 0,
            'feed' => ['name' => 'Feed', 'color' => '#000', 'url' => 'https://example.com/feed.xml', 'tags' => [], 'favicon' => ''],
            'feeds' => [],
            'starred_at' => time(),
        ]);
    }

    private function share(User $user, string $url): SharedPost
    {
        return $user->sharedPosts()->create([
            'url' => $url,
            'title' => 'Title',
            'description' => '',
            'published_at' => 0,
            'feed' => ['name' => 'Feed', 'color' => '#000', 'url' => 'https://example.com/feed.xml', 'tags' => [], 'favicon' => ''],
            'feeds' => [],
            'shared_at' => time(),
        ]);
    }
}
