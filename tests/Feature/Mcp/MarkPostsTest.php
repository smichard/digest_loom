<?php

namespace Tests\Feature\Mcp;

use App\Mcp\Tools\MarkPosts;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class MarkPostsTest extends TestCase
{
    use InteractsWithReader;
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_a_batch_gets_a_result_for_each_id(): void
    {
        $feed = $this->feedFor($this->user, 'News');
        $first = $this->postIn($feed);
        $second = $this->postIn($feed);

        $this->callTool($this->user, MarkPosts::class, ['ids' => [$first->id, 999999, $second->id], 'action' => 'star'])->assertOk()
            ->assertStructuredContentPath('results', [
                ['id' => $first->id, 'status' => 'starred'],
                ['id' => 999999, 'status' => 'NOT_FOUND'],
                ['id' => $second->id, 'status' => 'starred'],
            ]);
        $this->assertSame(2, $this->user->starredPosts()->count());
    }

    public function test_starring_twice_changes_nothing(): void
    {
        $post = $this->postIn($this->feedFor($this->user, 'News'));

        $this->callTool($this->user, MarkPosts::class, ['ids' => [$post->id], 'action' => 'star']);
        $starredAt = $this->user->starredPosts()->sole()->starred_at;
        $this->travel(5)->minutes();
        $this->callTool($this->user, MarkPosts::class, ['ids' => [$post->id, $post->id], 'action' => 'star'])
            ->assertStructuredContentPath('results', [['id' => $post->id, 'status' => 'already_starred']]);

        $this->assertSame(1, $this->user->starredPosts()->count());
        $this->assertSame($starredAt, $this->user->starredPosts()->sole()->starred_at);
    }

    public function test_unstar_is_idempotent(): void
    {
        $post = $this->postIn($this->feedFor($this->user, 'News'));
        $this->star($this->user, $post);

        $this->callTool($this->user, MarkPosts::class, ['ids' => [$post->id], 'action' => 'unstar'])
            ->assertStructuredContentPath('results', [['id' => $post->id, 'status' => 'unstarred']]);
        $this->callTool($this->user, MarkPosts::class, ['ids' => [$post->id], 'action' => 'unstar'])
            ->assertStructuredContentPath('results', [['id' => $post->id, 'status' => 'not_starred']]);

        $this->assertSame(0, $this->user->starredPosts()->count());
    }

    public function test_the_star_limit_is_enforced_per_id(): void
    {
        config(['limits.starred' => 1]);
        $feed = $this->feedFor($this->user, 'News');
        $first = $this->postIn($feed);
        $second = $this->postIn($feed);

        $response = $this->callTool($this->user, MarkPosts::class, ['ids' => [$first->id, $second->id], 'action' => 'star']);

        $response->assertStructuredContentPath('results.0', ['id' => $first->id, 'status' => 'starred'])
            ->assertStructuredContentPath('results.1.status', 'LIMIT_REACHED')
            ->assertStructuredContentPath('results.1.message', 'You can star at most 1 posts. Unstar some to add more.');
        $this->assertSame(1, $this->user->starredPosts()->count());
    }

    public function test_a_star_made_here_is_the_same_as_one_made_in_the_app(): void
    {
        $feed = $this->feedFor($this->user, 'News', ['world']);
        $post = $this->postIn($feed, ['description' => '<p>Body</p>', 'source' => 'Reporter']);
        $configured = $this->callTool($this->user, MarkPosts::class, ['ids' => [$post->id], 'action' => 'star']);
        $configured->assertOk();
        $fromTool = $this->user->starredPosts()->sole()->toArray();
        $this->user->starredPosts()->delete();

        // What the web page sends for the same post
        $feedJson = ['name' => 'News', 'color' => '', 'url' => $feed->url, 'tags' => ['#world'], 'favicon' => ''];
        $this->actingAs($this->user)->postJson('/starred', [
            'url' => $post->url, 'title' => $post->title, 'description' => $post->description, 'published_at' => (int) $post->published_at,
            'thumbnail' => '', 'source' => 'Reporter', 'feed' => $feedJson, 'feeds' => [['name' => 'News', 'color' => '', 'url' => $feed->url]],
        ])->assertNoContent();
        $fromApp = $this->user->starredPosts()->sole()->toArray();

        unset($fromTool['starred_at'], $fromApp['starred_at']);
        $this->assertSame($fromApp, $fromTool);
    }

    public function test_another_users_post_is_not_found_and_nothing_changes(): void
    {
        $other = User::factory()->create();
        $theirs = $this->postIn($this->feedFor($other, 'Theirs'));
        $this->star($other, $theirs);

        $this->callTool($this->user, MarkPosts::class, ['ids' => [$theirs->id], 'action' => 'star'])
            ->assertStructuredContentPath('results', [['id' => $theirs->id, 'status' => 'NOT_FOUND']]);
        $this->callTool($this->user, MarkPosts::class, ['ids' => [$theirs->id], 'action' => 'unstar'])
            ->assertStructuredContentPath('results', [['id' => $theirs->id, 'status' => 'NOT_FOUND']]);

        $this->assertSame(0, $this->user->starredPosts()->count());
        $this->assertSame(1, $other->starredPosts()->count());
    }

    public function test_the_input_is_validated(): void
    {
        $this->callTool($this->user, MarkPosts::class, ['ids' => [1], 'action' => 'flag'])->assertHasErrors();
        $this->callTool($this->user, MarkPosts::class, ['ids' => [], 'action' => 'star'])->assertHasErrors();
        $this->callTool($this->user, MarkPosts::class, ['ids' => range(1, 51), 'action' => 'star'])->assertHasErrors();
    }
}
