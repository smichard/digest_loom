<?php

namespace Tests\Feature\Posts;

use App\Models\CustomLink;
use App\Models\Feed;
use App\Models\Post;
use App\Models\SharedPost;
use App\Models\StarredPost;
use App\Models\User;
use App\Posts\CustomLinks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class CustomLinksTest extends TestCase
{
    use RefreshDatabase;

    private const string POST_URL = 'https://example.com/read/1';

    private CustomLinks $links;

    protected function setUp(): void
    {
        parent::setUp();
        $this->links = new CustomLinks();
    }

    public function test_a_link_is_trimmed_and_stored_as_entered(): void
    {
        $user = User::factory()->create();

        $link = $this->links->add($user, '  ' . self::POST_URL . '  ', '  https://web.archive.org/web/2026/https://example.com/a  ', '  Archive  ');

        $this->assertSame('https://web.archive.org/web/2026/https://example.com/a', $link->url);
        $this->assertSame('Archive', $link->label);
        $this->assertSame(self::POST_URL, $link->post_url);
        $this->assertSame(sha1(self::POST_URL), $link->post_hash);
    }

    public function test_an_empty_label_is_stored_as_null(): void
    {
        $user = User::factory()->create();

        $link = $this->links->add($user, self::POST_URL, 'https://example.com/a', '   ');

        $this->assertNull($link->label);
    }

    #[DataProvider('dangerousUrls')]
    public function test_only_http_and_https_addresses_are_accepted(string $url): void
    {
        $user = User::factory()->create();

        $this->assertRefused(fn () => $this->links->add($user, self::POST_URL, $url), 'url');

        $this->assertSame(0, CustomLink::query()->count());
    }

    public static function dangerousUrls(): array
    {
        return [
            'javascript' => ['javascript:alert(1)'],
            'data' => ['data:text/html,x'],
            'ftp' => ['ftp://example.com/x'],
            'file' => ['file:///etc/passwd'],
            'no scheme' => ['example.com/read/1'],
            'no host' => ['https:///read/1'],
            'empty' => [''],
        ];
    }

    public function test_the_url_and_label_limits_are_enforced(): void
    {
        $user = User::factory()->create();

        $this->assertRefused(fn () => $this->links->add($user, self::POST_URL, 'https://example.com/' . str_repeat('a', 2048)), 'url');
        $this->assertRefused(fn () => $this->links->add($user, self::POST_URL, 'https://example.com/a', str_repeat('a', 51)), 'label');

        $link = $this->links->add($user, self::POST_URL, 'https://example.com/a', str_repeat('a', 50));

        $this->assertSame(50, mb_strlen($link->label));
    }

    public function test_a_post_holds_at_most_ten_links(): void
    {
        $user = User::factory()->create();

        foreach (range(1, CustomLinks::MAX_LINKS_PER_POST) as $number) {
            $this->links->add($user, self::POST_URL, 'https://example.com/' . $number);
        }

        $this->assertRefused(fn () => $this->links->add($user, self::POST_URL, 'https://example.com/eleventh'), 'url');

        $this->assertSame(10, $this->links->forPost($user, self::POST_URL)->count());

        // The cap is per post
        $this->links->add($user, 'https://example.com/other', 'https://example.com/other/1');

        $this->assertSame(1, $this->links->forPost($user, 'https://example.com/other')->count());
    }

    public function test_positions_increase_and_the_links_come_back_in_order(): void
    {
        $user = User::factory()->create();

        $first = $this->links->add($user, self::POST_URL, 'https://example.com/1');
        $second = $this->links->add($user, self::POST_URL, 'https://example.com/2');
        $third = $this->links->add($user, self::POST_URL, 'https://example.com/3');

        $this->assertSame([1, 2, 3], [$first->position, $second->position, $third->position]);
        $this->assertSame([$first->id, $second->id, $third->id], $this->links->forPost($user, self::POST_URL)->pluck('id')->all());
    }

    public function test_links_are_per_user(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->links->add($user, self::POST_URL, 'https://example.com/a');

        $this->assertCount(1, $this->links->forPost($user, self::POST_URL));
        $this->assertCount(0, $this->links->forPost($other, self::POST_URL));
    }

    public function test_a_hash_match_with_another_url_does_not_show(): void
    {
        $user = User::factory()->create();
        $user->customLinks()->create([
            'post_url' => 'https://example.com/another',
            'post_hash' => sha1(self::POST_URL),
            'url' => 'https://example.com/a',
            'position' => 1,
        ]);

        $this->assertCount(0, $this->links->forPost($user, self::POST_URL));
    }

    public function test_links_of_a_page_are_grouped_by_post_url(): void
    {
        $user = User::factory()->create();
        $this->links->add($user, self::POST_URL, 'https://example.com/a');
        $this->links->add($user, self::POST_URL, 'https://example.com/b');
        $this->links->add($user, 'https://example.com/2', 'https://example.com/c');

        $page = $this->links->forPosts($user, [self::POST_URL, 'https://example.com/2', 'https://example.com/3']);

        $this->assertSame([self::POST_URL, 'https://example.com/2'], array_keys($page));
        $this->assertCount(2, $page[self::POST_URL]);
        $this->assertCount(1, $page['https://example.com/2']);
        $this->assertSame([], $this->links->forPosts($user, []));
    }

    #[DataProvider('labels')]
    public function test_a_link_without_a_label_shows_its_domain(string $url, ?string $label, string $expected): void
    {
        $this->assertSame($expected, CustomLinks::displayLabel($url, $label));
    }

    public static function labels(): array
    {
        return [
            'label wins' => ['https://www.example.com/read/1', 'Archive', 'Archive'],
            'domain' => ['https://www.example.com/read/1', null, 'example.com'],
            'subdomain kept' => ['https://news.example.com/read/1', '', 'news.example.com'],
            'no www only at the start' => ['https://wwwx.example.com/a', null, 'wwwx.example.com'],
        ];
    }

    public function test_links_of_posts_that_are_gone_are_pruned(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $feed = Feed::factory()->create();

        $inFeed = Post::factory()->create(['feed_id' => $feed->id, 'url' => 'https://example.com/in-feed']);
        $starred = $this->star($user, 'https://example.com/starred');
        $shared = $this->share($user, 'https://example.com/shared');
        $orphan = $this->links->add($user, 'https://example.com/gone', 'https://example.com/a');

        $this->links->add($user, $inFeed->url, 'https://example.com/b');
        $this->links->add($user, $starred->url, 'https://example.com/c');
        $this->links->add($user, $shared->url, 'https://example.com/d');
        $otherOrphan = $this->links->add($other, 'https://example.com/gone', 'https://example.com/e');

        $this->assertSame(1, $this->links->pruneOrphans($user));

        $this->assertSame(3, $user->customLinks()->count());
        $this->assertFalse($user->customLinks()->whereKey($orphan->id)->exists());
        // Another user's links are untouched when pruning for one user
        $this->assertTrue($other->customLinks()->whereKey($otherOrphan->id)->exists());
    }

    private function assertRefused(callable $call, string $field): void
    {
        try {
            $call();
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey($field, $exception->errors(), 'Expected an error on ' . $field);

            return;
        }

        $this->fail('Expected the link to be refused');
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
