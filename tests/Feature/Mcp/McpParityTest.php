<?php

namespace Tests\Feature\Mcp;

use App\Config\AppSettings;
use App\Mcp\Tools\AddToShareList;
use App\Mcp\Tools\CreateDigest;
use App\Models\ShareText;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/**
 * A gated feature behaves the same through the web interface and through MCP: the same refusal, the same limits and
 * the same rows. Removing a gate or a limit from the shared service makes both sides of a case fail together.
 */
final class McpParityTest extends TestCase
{
    use InteractsWithReader;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
    }

    /**
     * A user with a starred post, the networks and an AI provider.
     * @return array{User, \App\Models\Post}
     */
    protected function userWithStar(bool $pro, string $feedName = 'News'): array
    {
        $user = $pro ? $this->pro() : User::factory()->create();
        (new AppSettings($user))->save(['share_networks' => 'linkedin,bluesky', 'ai_provider' => 'openai', 'ai_model' => 'gpt-test', 'ai_api_key' => 'sk-1']);
        $post = $this->postIn($this->feedFor($user, $feedName), ['title' => 'Same post', 'description' => 'Same text']);
        $this->star($user, $post);

        return [$user, $post];
    }

    public function test_the_share_list_is_refused_on_starter_with_the_same_message(): void
    {
        $this->enableBilling();
        [$user, $post] = $this->userWithStar(false);

        $web = $this->actingAs($user)->postJson('/share', ['url' => $post->url])->assertUnprocessable();
        $mcp = $this->callTool($user, AddToShareList::class, ['ids' => [$post->id]])
            ->assertHasErrors()->assertStructuredContentPath('error.code', 'PLAN_UPGRADE_REQUIRED');

        $mcp->assertStructuredContentPath('error.message', $web->json('message'));
        $this->assertSame(0, $user->sharedPosts()->count());
    }

    public function test_pro_gets_the_same_entry_and_texts_either_way(): void
    {
        [$webUser, $webPost] = $this->userWithStar(true);
        [$mcpUser, $mcpPost] = $this->userWithStar(true, 'Other news');

        $this->actingAs($webUser)->postJson('/share', ['url' => $webPost->url])->assertNoContent();
        $this->callTool($mcpUser, AddToShareList::class, ['ids' => [$mcpPost->id]])->assertStructuredContentPath('results.0.status', 'added');

        $shape = fn (User $user) => $user->sharedPosts()->with('texts')->get()->map(fn ($entry) => [
            'title' => $entry->title, 'description' => $entry->description, 'source' => $entry->source, 'feed' => $entry->feed,
            'texts' => $entry->texts->sortBy(fn (ShareText $text) => $text->network->value)->map(fn (ShareText $text) => [$text->network->value, $text->status])->values()->all(),
        ])->all();
        $this->assertSame($shape($webUser), $shape($mcpUser));
        $this->assertSame([['bluesky', 'pending'], ['linkedin', 'pending']], $shape($mcpUser)[0]['texts']);
    }

    public function test_the_share_list_limit_is_the_same_either_way(): void
    {
        config(['limits.shared' => 1]);
        [$webUser, $first] = $this->userWithStar(true);
        $second = $this->postIn($this->feedFor($webUser, 'Other'));
        $this->star($webUser, $second);

        $this->actingAs($webUser)->postJson('/share', ['url' => $first->url])->assertNoContent();
        $web = $this->postJson('/share', ['url' => $second->url])->assertUnprocessable();
        $mcp = $this->callTool($webUser, AddToShareList::class, ['ids' => [$second->id]])
            ->assertStructuredContentPath('results.0.status', 'LIMIT_REACHED');

        $mcp->assertStructuredContentPath('results.0.message', $web->json('message'));
        $this->assertSame(1, $webUser->sharedPosts()->count());
    }

    public function test_the_star_limit_is_the_same_either_way(): void
    {
        config(['limits.starred' => 1]);
        $user = User::factory()->create();
        $feed = $this->feedFor($user, 'News');
        $first = $this->postIn($feed);
        $second = $this->postIn($feed);
        $this->star($user, $first);

        $web = $this->actingAs($user)->postJson('/starred', ['url' => $second->url, 'title' => 'T'])->assertUnprocessable();
        $mcp = $this->callTool($user, \App\Mcp\Tools\MarkPosts::class, ['ids' => [$second->id], 'action' => 'star']);

        $mcp->assertStructuredContentPath('results.0.message', $web->json('message'));
    }

    /**
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    protected function digestRow(string $name, array $overrides = []): array
    {
        return ['name' => $name, 'frequency' => 'daily', 'weekday' => 1, 'hour' => 7, 'tags' => [], 'ai_summary' => false, 'enabled' => true, ...$overrides];
    }

    public function test_creating_a_digest_is_refused_on_starter_with_the_same_message(): void
    {
        config(['digest.enabled' => true, 'mail.configured' => true]);
        $this->enableBilling();
        $user = User::factory()->create(['email_verified_at' => now()]);

        $web = $this->actingAs($user)->putJson('/settings/digest', ['digests' => [$this->digestRow('Morning')]])->assertUnprocessable();
        $this->callTool($user, CreateDigest::class, ['name' => 'Morning', 'hour' => 7])
            ->assertStructuredContentPath('error.code', 'PLAN_UPGRADE_REQUIRED')
            ->assertStructuredContentPath('error.message', $web->json('errors')['digests.0.enabled'][0]);

        $this->assertSame(0, $user->digests()->count());
    }

    public function test_the_digest_rules_give_the_same_messages_either_way(): void
    {
        config(['digest.enabled' => true, 'mail.configured' => true]);
        $unverified = $this->pro(User::factory()->create(['email_verified_at' => null]));
        $user = $this->pro(User::factory()->create(['email_verified_at' => now()]));

        $web = $this->actingAs($unverified)->putJson('/settings/digest', ['digests' => [$this->digestRow('Morning')]])->assertUnprocessable();
        $this->callTool($unverified, CreateDigest::class, ['name' => 'Morning', 'hour' => 7])->assertHasErrors([$web->json('errors')['digests.0.enabled'][0]]);

        $web = $this->actingAs($user)->putJson('/settings/digest', ['digests' => [$this->digestRow('Morning', ['ai_summary' => true])]])->assertUnprocessable();
        $this->callTool($user, CreateDigest::class, ['name' => 'Morning', 'hour' => 7, 'ai_summary' => true])->assertHasErrors([$web->json('errors')['digests.0.ai_summary'][0]]);

        $web = $this->putJson('/settings/digest', ['digests' => [$this->digestRow('Morning'), $this->digestRow('morning')]])->assertUnprocessable();
        $user->digests()->create(['name' => 'Morning', 'tags' => []]);
        $this->callTool($user, CreateDigest::class, ['name' => 'morning', 'hour' => 7])->assertHasErrors([$web->json('errors')['digests.1.name'][0]]);

        $web = $this->putJson('/settings/digest', ['digests' => [$this->digestRow('Other', ['tags' => ['nothing']])]])->assertUnprocessable();
        $this->callTool($user, CreateDigest::class, ['name' => 'Other', 'hour' => 7, 'tags' => ['nothing']])->assertHasErrors(['Unknown tag "nothing"']);
        $this->assertSame('Choose tags of your feeds.', $web->json('errors')['digests.0.tags.0'][0]);
    }

    public function test_the_digest_limit_is_the_same_number_either_way(): void
    {
        config(['digest.enabled' => true, 'mail.configured' => true]);
        $user = $this->pro(User::factory()->create(['email_verified_at' => now()]));
        for ($i = 1; $i <= 10; $i++) {
            $user->digests()->create(['name' => "Digest {$i}", 'tags' => []]);
        }

        $rows = array_map(fn (int $i) => $this->digestRow("Digest {$i}"), range(1, 11));
        $web = $this->actingAs($user)->putJson('/settings/digest', ['digests' => $rows])->assertUnprocessable();
        $mcp = $this->callTool($user, CreateDigest::class, ['name' => 'Digest 11', 'hour' => 7])->assertStructuredContentPath('error.code', 'LIMIT_REACHED');

        $mcp->assertSee($web->json('errors')['digests'][0]);
        $this->assertSame(10, $user->digests()->count());
    }
}
