<?php

namespace Tests\Feature\Mcp;

use App\Config\AppSettings;
use App\Jobs\GenerateShareTextJob;
use App\Mcp\Tools\AddToShareList;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

final class AddToShareListTest extends TestCase
{
    use InteractsWithReader;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
    }

    protected function proWithAi(): User
    {
        $user = $this->pro();
        (new AppSettings($user))->save(['share_networks' => 'linkedin,bluesky', 'ai_provider' => 'openai', 'ai_model' => 'gpt-test', 'ai_api_key' => 'sk-1']);

        return $user;
    }

    public function test_starter_is_refused_with_the_plan_message(): void
    {
        $this->enableBilling();
        $user = User::factory()->create();
        $post = $this->postIn($this->feedFor($user, 'News'));
        $this->star($user, $post);

        $this->callTool($user, AddToShareList::class, ['ids' => [$post->id]])->assertHasErrors(['PLAN_UPGRADE_REQUIRED: The share list is part of Pro.']);

        $this->assertSame(0, $user->sharedPosts()->count());
    }

    public function test_pro_adds_starred_posts_and_texts_are_generated(): void
    {
        $user = $this->proWithAi();
        $post = $this->postIn($this->feedFor($user, 'News'));
        $this->star($user, $post);

        $this->callTool($user, AddToShareList::class, ['ids' => [$post->id]])->assertOk()
            ->assertStructuredContentPath('results', [['id' => $post->id, 'status' => 'added']])
            ->assertStructuredContentPath('share_list_size', 1);

        $shared = $user->sharedPosts()->sole();
        $this->assertSame($post->url, $shared->url);
        $this->assertSame(['bluesky', 'linkedin'], $shared->texts()->orderBy('network')->get()->map(fn ($text) => $text->network->value)->all());
        Queue::assertPushed(GenerateShareTextJob::class, 2);
    }

    public function test_a_post_that_is_not_starred_is_refused(): void
    {
        $user = $this->proWithAi();
        $post = $this->postIn($this->feedFor($user, 'News'));

        $this->callTool($user, AddToShareList::class, ['ids' => [$post->id, 999999]])
            ->assertStructuredContentPath('results', [
                ['id' => $post->id, 'status' => 'NOT_STARRED'],
                ['id' => 999999, 'status' => 'NOT_FOUND'],
            ])
            ->assertStructuredContentPath('share_list_size', 0);
    }

    public function test_adding_twice_adds_once(): void
    {
        $user = $this->proWithAi();
        $post = $this->postIn($this->feedFor($user, 'News'));
        $this->star($user, $post);

        $this->callTool($user, AddToShareList::class, ['ids' => [$post->id]]);
        $this->callTool($user, AddToShareList::class, ['ids' => [$post->id]])
            ->assertStructuredContentPath('results', [['id' => $post->id, 'status' => 'already_in_list']])
            ->assertStructuredContentPath('share_list_size', 1);

        $this->assertSame(1, $user->sharedPosts()->count());
        Queue::assertPushed(GenerateShareTextJob::class, 2);
    }

    public function test_the_share_list_limit_is_enforced_per_id(): void
    {
        $user = $this->proWithAi();
        config(['limits.shared' => 1]);
        $feed = $this->feedFor($user, 'News');
        $first = $this->postIn($feed);
        $second = $this->postIn($feed);
        $this->star($user, $first);
        $this->star($user, $second);

        $this->callTool($user, AddToShareList::class, ['ids' => [$first->id, $second->id]])
            ->assertStructuredContentPath('results.0.status', 'added')
            ->assertStructuredContentPath('results.1.status', 'LIMIT_REACHED');
    }

    public function test_another_users_post_is_not_found(): void
    {
        $user = $this->proWithAi();
        $other = User::factory()->create();
        $theirs = $this->postIn($this->feedFor($other, 'Theirs'));
        $this->star($other, $theirs);
        // The user starred the same URL themselves, which must not make the other's post ID usable
        $this->star($user, $theirs);

        $this->callTool($user, AddToShareList::class, ['ids' => [$theirs->id]])
            ->assertStructuredContentPath('results', [['id' => $theirs->id, 'status' => 'NOT_FOUND']]);

        $this->assertSame(0, $user->sharedPosts()->count());
    }
}
