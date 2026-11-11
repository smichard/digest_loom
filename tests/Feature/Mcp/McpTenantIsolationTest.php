<?php

namespace Tests\Feature\Mcp;

use App\Mcp\Tools\AddToShareList;
use App\Mcp\Tools\CreateDigest;
use App\Mcp\Tools\DeleteDigest;
use App\Mcp\Tools\ListDigests;
use App\Mcp\Tools\GetNewCount;
use App\Mcp\Tools\GetPost;
use App\Mcp\Tools\GetPosts;
use App\Mcp\Tools\ListFeeds;
use App\Mcp\Tools\ListShareList;
use App\Mcp\Tools\ListTags;
use App\Mcp\Tools\MarkPosts;
use App\Mcp\Tools\RemoveFromShareList;
use App\Mcp\Tools\SearchPosts;
use App\Models\Post;
use App\Models\SharedPost;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/**
 * Two users on one installation: whatever one asks every tool for, nothing of the other's feeds, posts, stars or share
 * list comes back, and nothing of the other's changes.
 */
final class McpTenantIsolationTest extends TestCase
{
    use InteractsWithReader;
    use RefreshDatabase;

    protected User $alice;
    protected User $bob;
    protected Post $secret;
    protected SharedPost $secretEntry;
    protected int $secretDigest;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        config(['digest.enabled' => true, 'mail.configured' => true]);
        $this->travelTo(CarbonImmutable::parse('2026-11-12 10:00:00', 'UTC'));
        $this->alice = $this->pro();
        $this->bob = $this->pro(User::factory()->create(['email_verified_at' => now()]));
        $feed = $this->feedFor($this->alice, 'Zebrafeed', ['zebratag']);
        $this->secret = $this->postIn($feed, ['title' => 'Quokka headline', 'description' => 'Quokka body', 'published_at' => now()->getTimestamp() - 60]);
        $this->star($this->alice, $this->secret);
        $this->secretEntry = $this->share($this->alice, $this->secret, ['linkedin' => 'Quokka text']);
        $this->secretDigest = $this->alice->digests()->create(['name' => 'Quokka digest', 'tags' => ['zebratag']])->id;
        $this->postIn($this->feedFor($this->bob, 'Bobfeed', ['bobtag']), ['title' => 'Bob post', 'published_at' => now()->getTimestamp() - 60]);
    }

    /**
     * Every tool called by Bob with everything of Alice's he could name.
     * @return array<string, \Laravel\Mcp\Server\Testing\TestResponse>
     */
    protected function asBob(): array
    {
        $id = $this->secret->id;

        return [
            'get_posts feed name' => $this->callTool($this->bob, GetPosts::class, ['feed' => 'Zebrafeed']),
            'get_posts feed id' => $this->callTool($this->bob, GetPosts::class, ['feed' => (string) $this->secret->feed_id]),
            'get_posts tag' => $this->callTool($this->bob, GetPosts::class, ['tag' => 'zebratag']),
            'get_posts today' => $this->callTool($this->bob, GetPosts::class),
            'get_posts starred' => $this->callTool($this->bob, GetPosts::class, ['starred_only' => true]),
            'search_posts' => $this->callTool($this->bob, SearchPosts::class, ['query' => 'zebrapost']),
            'search_posts feed' => $this->callTool($this->bob, SearchPosts::class, ['query' => 'zebrapost', 'feed' => 'Zebrafeed']),
            'get_post' => $this->callTool($this->bob, GetPost::class, ['id' => $id]),
            'get_new_count' => $this->callTool($this->bob, GetNewCount::class),
            'get_new_count tag' => $this->callTool($this->bob, GetNewCount::class, ['tag' => 'zebratag']),
            'list_feeds' => $this->callTool($this->bob, ListFeeds::class),
            'list_tags' => $this->callTool($this->bob, ListTags::class),
            'mark_posts star' => $this->callTool($this->bob, MarkPosts::class, ['ids' => [$id], 'action' => 'star']),
            'mark_posts unstar' => $this->callTool($this->bob, MarkPosts::class, ['ids' => [$id], 'action' => 'unstar']),
            'add_to_share_list' => $this->callTool($this->bob, AddToShareList::class, ['ids' => [$id]]),
            'list_share_list' => $this->callTool($this->bob, ListShareList::class),
            'list_digests' => $this->callTool($this->bob, ListDigests::class),
            'delete_digest' => $this->callTool($this->bob, DeleteDigest::class, ['id' => $this->secretDigest]),
            'create_digest alice tag' => $this->callTool($this->bob, CreateDigest::class, ['name' => 'Copy', 'hour' => 7, 'tags' => ['zebratag']]),
            'create_digest alice name' => $this->callTool($this->bob, CreateDigest::class, ['name' => 'Quokka digest', 'hour' => 7]),
            'remove_from_share_list' => $this->callTool($this->bob, RemoveFromShareList::class, ['share_ids' => [$this->secretEntry->id]]),
        ];
    }

    public function test_nothing_of_alices_comes_back_to_bob(): void
    {
        foreach ($this->asBob() as $name => $response) {
            // Bob's own new digest repeats the name he gave it, which happens to be Alice's: it shows the name is free
            if ($name === 'create_digest alice name') {
                continue;
            }
            // Some messages repeat what Bob asked for, so only Alice's content and feed address are checked everywhere
            foreach (['Quokka', 'zebrafeed.example'] as $marker) {
                $response->assertDontSee($marker);
            }
            // Where nothing is repeated from the input, her names and tags must not appear either
            if (in_array($name, ['list_feeds', 'list_tags', 'list_share_list', 'list_digests', 'get_posts today', 'get_new_count'], true)) {
                $response->assertDontSee('Zebra')->assertDontSee('zebra');
            }
        }
    }

    public function test_alices_identifiers_are_simply_not_found(): void
    {
        $responses = $this->asBob();
        $id = $this->secret->id;
        $entry = $this->secretEntry->id;

        $responses['get_post']->assertHasErrors(['NOT_FOUND']);
        $responses['get_posts feed name']->assertHasErrors(['NOT_FOUND']);
        $responses['get_posts tag']->assertHasErrors(['NOT_FOUND']);
        $responses['search_posts feed']->assertHasErrors(['NOT_FOUND']);
        $responses['get_new_count tag']->assertHasErrors(['NOT_FOUND']);
        $responses['mark_posts star']->assertStructuredContentPath('results', [['id' => $id, 'status' => 'NOT_FOUND']]);
        $responses['mark_posts unstar']->assertStructuredContentPath('results', [['id' => $id, 'status' => 'NOT_FOUND']]);
        $responses['add_to_share_list']->assertStructuredContentPath('results', [['id' => $id, 'status' => 'NOT_FOUND']]);
        $responses['remove_from_share_list']->assertStructuredContentPath('results', [['share_id' => $entry, 'status' => 'NOT_FOUND']]);
        $responses['list_share_list']->assertStructuredContentPath('total', 0);
        $responses['list_digests']->assertStructuredContentCount(0, 'digests');
        $responses['delete_digest']->assertHasErrors(['NOT_FOUND']);
        // Bob has no tag called zebratag, and the name Alice used is free for him
        $responses['create_digest alice tag']->assertHasErrors(['Unknown tag']);
        $responses['create_digest alice name']->assertStructuredContentPath('digest.name', 'Quokka digest');
    }

    public function test_nothing_of_alices_changes(): void
    {
        $this->asBob();

        $this->assertSame([$this->secret->url], $this->alice->starredPosts()->pluck('url')->all());
        $this->assertSame([$this->secretEntry->id], $this->alice->sharedPosts()->pluck('id')->all());
        $this->assertSame(1, $this->alice->sharedPosts()->first()->texts()->count());
        $this->assertSame(0, $this->bob->starredPosts()->count());
        $this->assertSame(0, $this->bob->sharedPosts()->count());
        $this->assertSame([$this->secretDigest], $this->alice->digests()->pluck('id')->all());
        $this->assertSame(['Quokka digest'], $this->bob->digests()->pluck('name')->all());
    }

    public function test_alice_still_sees_her_own(): void
    {
        $this->asBob();

        $this->callTool($this->alice, GetPost::class, ['id' => $this->secret->id])->assertSee('Quokka headline');
        $this->callTool($this->alice, ListShareList::class)->assertSee('Quokka text');
    }
}
