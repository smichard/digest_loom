<?php

namespace Tests\Feature\Mcp;

use App\Mcp\Tools\ListShareList;
use App\Mcp\Tools\RemoveFromShareList;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ShareListToolsTest extends TestCase
{
    use InteractsWithReader;
    use RefreshDatabase;

    public function test_a_pro_list_shows_entries_with_their_texts(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-12 10:00:00', 'UTC'));
        $user = $this->pro();
        $feed = $this->feedFor($user, 'News');
        $older = $this->postIn($feed, ['title' => 'Older']);
        $newer = $this->postIn($feed, ['title' => 'Newer']);
        $olderEntry = $this->share($user, $older, ['linkedin' => 'Short text']);
        $this->travel(1)->minute();
        $newerEntry = $this->share($user, $newer, ['linkedin' => str_repeat('a', 1500), 'bluesky' => 'Bluesky text']);
        $newerEntry->texts()->create(['network' => 'threads', 'status' => 'failed', 'error' => 'No AI']);

        $response = $this->callTool($user, ListShareList::class)->assertOk()
            ->assertStructuredContentPath('total', 2)
            ->assertStructuredContentPath('entries.0.share_id', $newerEntry->id)
            ->assertStructuredContentPath('entries.0.title', 'Newer')
            ->assertStructuredContentPath('entries.0.link', $newer->url)
            ->assertStructuredContentPath('entries.0.source', 'Source')
            ->assertStructuredContentPath('entries.0.added_at', '2026-11-12T10:01:00+00:00')
            ->assertStructuredContentPath('entries.1.share_id', $olderEntry->id)
            ->assertStructuredContentPath('entries.1.networks', [['network' => 'linkedin', 'status' => 'ready', 'text' => 'Short text']]);
        $response->assertStructuredContent(function ($json) {
            $networks = collect($json->toArray()['entries'][0]['networks'])->keyBy('network');
            $this->assertSame(1000, mb_strlen($networks['linkedin']['text']));
            $this->assertSame('Bluesky text', $networks['bluesky']['text']);
            $this->assertSame(['status' => 'failed', 'text' => ''], ['status' => $networks['threads']['status'], 'text' => $networks['threads']['text']]);

            return $json->etc();
        });
    }

    public function test_the_list_pages(): void
    {
        $user = $this->pro();
        $feed = $this->feedFor($user, 'News');
        for ($i = 0; $i < 7; $i++) {
            $this->share($user, $this->postIn($feed));
        }

        $this->callTool($user, ListShareList::class, ['limit' => 5])->assertStructuredContentCount(5, 'entries')->assertStructuredContentPath('has_more', true);
        $this->callTool($user, ListShareList::class, ['limit' => 5, 'page' => 2])->assertStructuredContentCount(2, 'entries')->assertStructuredContentPath('has_more', false);
    }

    public function test_starter_is_refused_with_the_plan_message_and_keeps_its_list(): void
    {
        $this->enableBilling();
        $user = User::factory()->create();
        $entry = $this->share($user, $this->postIn($this->feedFor($user, 'News')));

        $this->callTool($user, ListShareList::class)->assertHasErrors(['PLAN_UPGRADE_REQUIRED: The share list is part of Pro.']);
        $this->callTool($user, RemoveFromShareList::class, ['share_ids' => [$entry->id]])->assertHasErrors(['PLAN_UPGRADE_REQUIRED: The share list is part of Pro.']);

        $this->assertSame(1, $user->sharedPosts()->count());
    }

    public function test_remove_gives_a_result_for_each_entry_and_is_idempotent(): void
    {
        $user = $this->pro();
        $feed = $this->feedFor($user, 'News');
        $present = $this->share($user, $this->postIn($feed), ['linkedin' => 'Text']);
        $kept = $this->share($user, $this->postIn($feed));
        $gone = $this->share($user, $this->postIn($feed));
        $goneId = $gone->id;
        $gone->delete();

        $arguments = ['share_ids' => [$present->id, $goneId]];
        $this->callTool($user, RemoveFromShareList::class, $arguments)->assertOk()
            ->assertStructuredContentPath('results', [['share_id' => $present->id, 'status' => 'removed'], ['share_id' => $goneId, 'status' => 'NOT_FOUND']])
            ->assertStructuredContentPath('share_list_size', 1);
        $this->callTool($user, RemoveFromShareList::class, $arguments)
            ->assertStructuredContentPath('results', [['share_id' => $present->id, 'status' => 'NOT_FOUND'], ['share_id' => $goneId, 'status' => 'NOT_FOUND']])
            ->assertStructuredContentPath('share_list_size', 1);

        $this->assertSame([$kept->id], $user->sharedPosts()->pluck('id')->all());
        $this->assertSame(0, \App\Models\ShareText::query()->count());
    }

    public function test_removing_keeps_the_star(): void
    {
        $user = $this->pro();
        $post = $this->postIn($this->feedFor($user, 'News'));
        $this->star($user, $post);
        $entry = $this->share($user, $post);

        $this->callTool($user, RemoveFromShareList::class, ['share_ids' => [$entry->id]])->assertStructuredContentPath('results.0.status', 'removed');

        $this->assertSame(1, $user->starredPosts()->count());
    }

    public function test_another_users_entry_is_not_found_and_stays(): void
    {
        $user = $this->pro();
        $other = $this->pro(User::factory()->create());
        $theirs = $this->share($other, $this->postIn($this->feedFor($other, 'Theirs')));

        $this->callTool($user, RemoveFromShareList::class, ['share_ids' => [$theirs->id]])
            ->assertStructuredContentPath('results', [['share_id' => $theirs->id, 'status' => 'NOT_FOUND']]);
        $this->callTool($user, ListShareList::class)->assertStructuredContentPath('total', 0)->assertDontSee('Theirs');

        $this->assertSame(1, $other->sharedPosts()->count());
    }

    public function test_the_input_is_validated(): void
    {
        $user = $this->pro();

        $this->callTool($user, RemoveFromShareList::class, ['share_ids' => []])->assertHasErrors();
        $this->callTool($user, RemoveFromShareList::class, ['share_ids' => range(1, 51)])->assertHasErrors();
        $this->callTool($user, ListShareList::class, ['limit' => 51])->assertHasErrors();
    }
}
