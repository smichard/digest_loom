<?php

namespace Tests\Feature\Posts;

use App\Models\Feed;
use App\Models\Post;
use App\Models\SharedPost;
use App\Models\StarredPost;
use App\Models\User;
use App\Models\UserFeed;
use App\Posts\CustomLinks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class PostLinkControllerTest extends TestCase
{
    use RefreshDatabase;

    private const string POST_URL = 'https://example.com/read/1';

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->actingAsUser();
    }

    public function test_a_link_is_added_and_the_post_links_come_back(): void
    {
        $this->feedPost($this->user);

        $response = $this->postJson('/posts/links', [
            'post_url' => self::POST_URL,
            'url' => '  https://web.archive.org/web/2026/https://example.com/a  ',
            'label' => '  Archive  ',
        ]);

        $response->assertOk()
            ->assertJsonPath('post_url', self::POST_URL)
            ->assertJsonCount(1, 'links')
            ->assertJsonPath('links.0.url', 'https://web.archive.org/web/2026/https://example.com/a')
            ->assertJsonPath('links.0.label', 'Archive')
            ->assertJsonPath('links.0.position', 1);
        $this->assertIsInt($response->json('links.0.id'));

        $this->assertSame(1, $this->user->customLinks()->count());
    }

    public function test_a_link_can_be_added_to_a_starred_post_whose_post_row_is_gone(): void
    {
        $this->star($this->user);

        $this->postJson('/posts/links', [
            'post_url' => self::POST_URL,
            'url' => 'https://example.com/a',
        ])->assertOk()->assertJsonCount(1, 'links');
    }

    public function test_a_link_can_be_added_to_a_share_list_entry(): void
    {
        $this->share($this->user);

        $this->postJson('/posts/links', [
            'post_url' => self::POST_URL,
            'url' => 'https://example.com/a',
        ])->assertOk()->assertJsonCount(1, 'links');
    }

    public function test_a_link_cannot_be_added_to_a_post_the_user_cannot_see(): void
    {
        $other = User::factory()->create();
        $this->feedPost($other);
        $unknown = 'https://example.com/never-seen';

        $this->postJson('/posts/links', ['post_url' => $unknown, 'url' => 'https://example.com/a'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('post_url');

        $this->postJson('/posts/links', ['post_url' => self::POST_URL, 'url' => 'https://example.com/a'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('post_url');

        $this->assertSame(0, $this->user->customLinks()->count());
    }

    public function test_the_link_url_and_label_are_validated_server_side(): void
    {
        $this->feedPost($this->user);
        $this->postJson('/posts/links', ['post_url' => self::POST_URL, 'url' => 'javascript:alert(1)'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('url');

        $this->postJson('/posts/links', ['post_url' => self::POST_URL, 'url' => 'https://example.com/a', 'label' => str_repeat('a', 51)])
            ->assertStatus(422)
            ->assertJsonValidationErrors('label');

        $this->assertSame(0, $this->user->customLinks()->count());
    }

    public function test_a_post_accepts_ten_links_and_refuses_the_eleventh(): void
    {
        $this->feedPost($this->user);

        foreach (range(1, 10) as $number) {
            $this->postJson('/posts/links', ['post_url' => self::POST_URL, 'url' => 'https://example.com/' . $number])
                ->assertOk();
        }

        $this->postJson('/posts/links', ['post_url' => self::POST_URL, 'url' => 'https://example.com/eleventh'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('url');

        $this->assertSame(10, $this->user->customLinks()->count());
    }

    public function test_a_link_is_edited_and_keeps_its_place(): void
    {
        $this->feedPost($this->user);
        $first = $this->addLink('https://example.com/a', 'First');
        $second = $this->addLink('https://example.com/b', 'Second');

        $this->putJson('/posts/links/' . $first['id'], ['url' => 'https://example.com/a2', 'label' => 'Archive'])
            ->assertOk()
            ->assertJsonCount(2, 'links')
            ->assertJsonPath('links.0.id', $first['id'])
            ->assertJsonPath('links.0.url', 'https://example.com/a2')
            ->assertJsonPath('links.0.label', 'Archive')
            ->assertJsonPath('links.1.id', $second['id']);

        $this->putJson('/posts/links/' . $first['id'], ['url' => 'ftp://example.com/a'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('url');
    }

    public function test_a_link_is_deleted_and_the_post_star_and_share_entry_stay(): void
    {
        $this->feedPost($this->user);
        $star = $this->star($this->user);
        $share = $this->share($this->user);
        $link = $this->addLink('https://example.com/a', 'First');
        $other = $this->addLink('https://example.com/b');

        $this->deleteJson('/posts/links/' . $link['id'])
            ->assertOk()
            ->assertJsonCount(1, 'links')
            ->assertJsonPath('links.0.id', $other['id']);

        $this->assertSame(1, $this->user->customLinks()->count());
        $this->assertTrue($this->user->starredPosts()->whereKey($star->id)->exists());
        $this->assertTrue($this->user->sharedPosts()->whereKey($share->id)->exists());
    }

    public function test_another_users_link_is_not_found(): void
    {
        $other = User::factory()->create();
        $link = $other->customLinks()->create([
            'post_url' => self::POST_URL,
            'post_hash' => CustomLinks::hash(self::POST_URL),
            'url' => 'https://example.com/a',
            'position' => 1,
        ]);

        $this->putJson('/posts/links/' . $link->id, ['url' => 'https://example.com/b'])->assertNotFound();
        $this->deleteJson('/posts/links/' . $link->id)->assertNotFound();

        $this->assertSame('https://example.com/a', $link->fresh()?->url);
    }

    public function test_an_unknown_link_is_not_found(): void
    {
        $this->putJson('/posts/links/999999', ['url' => 'https://example.com/b'])->assertNotFound();
        $this->deleteJson('/posts/links/999999')->assertNotFound();
    }

    public function test_signing_in_is_required(): void
    {
        auth()->logout();

        $this->postJson('/posts/links', ['post_url' => self::POST_URL, 'url' => 'https://example.com/a'])
            ->assertUnauthorized();
    }

    private function addLink(string $url, ?string $label = null): array
    {
        $response = $this->postJson('/posts/links', ['post_url' => self::POST_URL, 'url' => $url, 'label' => $label]);
        $response->assertOk();

        return $response->json('links.' . (count($response->json('links')) - 1));
    }

    private function feedPost(User $user): Post
    {
        $feed = Feed::factory()->create();
        UserFeed::factory()->create(['user_id' => $user->id, 'feed_id' => $feed->id]);

        return Post::factory()->create(['feed_id' => $feed->id, 'url' => self::POST_URL]);
    }

    private function star(User $user): StarredPost
    {
        return $user->starredPosts()->create([
            'url' => self::POST_URL,
            'title' => 'Title',
            'description' => '',
            'published_at' => 0,
            'feed' => ['name' => 'Feed', 'color' => '#000', 'url' => 'https://example.com/feed.xml', 'tags' => [], 'favicon' => ''],
            'feeds' => [],
            'starred_at' => time(),
        ]);
    }

    private function share(User $user): SharedPost
    {
        return $user->sharedPosts()->create([
            'url' => self::POST_URL,
            'title' => 'Title',
            'description' => '',
            'published_at' => 0,
            'feed' => ['name' => 'Feed', 'color' => '#000', 'url' => 'https://example.com/feed.xml', 'tags' => [], 'favicon' => ''],
            'feeds' => [],
            'shared_at' => time(),
        ]);
    }
}
