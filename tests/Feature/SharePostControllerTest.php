<?php

namespace Tests\Feature;

use App\Config\AppSettings;
use App\Jobs\GenerateShareTextJob;
use App\Models\SharedPost;
use App\Models\StarredPost;
use App\Models\User;
use App\Share\ShareTextGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class SharePostControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->actingAsUser();
        Queue::fake();
        Storage::fake('public');
    }

    protected function star(int $n, array $overrides = [], ?User $user = null): StarredPost
    {
        return ($user ?? $this->user)->starredPosts()->create(array_merge([
            'url' => "https://example.com/{$n}",
            'title' => "Post {$n}",
            'description' => 'About it',
            'published_at' => 1000 + $n,
            'thumbnail' => '',
            'source' => '',
            'feed' => ['name' => 'Feed A', 'color' => '#f00', 'url' => 'https://example.com/feed.xml', 'tags' => ['#a'], 'favicon' => ''],
            'feeds' => [],
            'starred_at' => time(),
        ], $overrides));
    }

    protected function share(int $n, array $overrides = [], ?User $user = null): SharedPost
    {
        return ($user ?? $this->user)->sharedPosts()->create(array_merge([
            'url' => "https://example.com/{$n}",
            'title' => "Post {$n}",
            'description' => 'About it',
            'feed' => ['name' => 'Feed A'],
            'feeds' => [],
            'status' => SharedPost::READY,
            'text' => 'Generated',
            'shared_at' => 1000 + $n,
        ], $overrides));
    }

    public function test_adding_a_starred_post_copies_it_and_queues_generation(): void
    {
        Storage::disk('public')->put('starred/abc.jpg', 'image');
        $this->star(1, ['thumbnail' => 'starred/abc.jpg']);

        $this->postJson('/share', ['url' => 'https://example.com/1'])->assertNoContent();

        $entry = SharedPost::query()->sole();
        $this->assertEquals('Post 1', $entry->title);
        $this->assertEquals('Feed A', $entry->feed['name']);
        $this->assertEquals(SharedPost::PENDING, $entry->status);
        $this->assertNull($entry->text);
        $this->assertEquals('shared/' . $this->user->id . '-' . sha1('https://example.com/1') . '.jpg', $entry->thumbnail);
        Storage::disk('public')->assertExists($entry->thumbnail);
        Queue::assertPushed(GenerateShareTextJob::class, 1);
        Queue::assertPushed(fn (GenerateShareTextJob $job) => $job->sharedPostId === $entry->id);
    }

    public function test_only_starred_posts_can_be_added(): void
    {
        $this->postJson('/share', ['url' => 'https://example.com/9'])->assertUnprocessable()->assertJsonValidationErrors('url');

        $this->assertEquals(0, SharedPost::query()->count());
        Queue::assertNothingPushed();
    }

    public function test_adding_twice_keeps_one_entry_and_generates_once(): void
    {
        $this->star(1);

        $this->postJson('/share', ['url' => 'https://example.com/1'])->assertNoContent();
        $this->postJson('/share', ['url' => 'https://example.com/1'])->assertNoContent();

        $this->assertEquals(1, SharedPost::query()->count());
        Queue::assertPushed(GenerateShareTextJob::class, 1);
    }

    public function test_unstarring_keeps_the_entry_and_its_thumbnail(): void
    {
        Storage::disk('public')->put('starred/abc.jpg', 'image');
        $this->star(1, ['thumbnail' => 'starred/abc.jpg']);
        $this->postJson('/share', ['url' => 'https://example.com/1'])->assertNoContent();

        $this->deleteJson('/starred', ['url' => 'https://example.com/1'])->assertNoContent();

        $entry = SharedPost::query()->sole();
        Storage::disk('public')->assertMissing('starred/abc.jpg');
        Storage::disk('public')->assertExists($entry->thumbnail);
    }

    public function test_edit_saves_the_text_of_a_generated_entry(): void
    {
        $this->share(1);

        $this->putJson('/share', ['url' => 'https://example.com/1', 'text' => 'My version'])->assertNoContent();

        $this->assertEquals('My version', SharedPost::query()->sole()->text);
    }

    public function test_edit_is_rejected_while_pending_or_empty(): void
    {
        $this->share(1, ['status' => SharedPost::PENDING, 'text' => null]);
        $this->share(2);

        $this->putJson('/share', ['url' => 'https://example.com/1', 'text' => 'Too early'])->assertUnprocessable()->assertJsonValidationErrors('text');
        $this->putJson('/share', ['url' => 'https://example.com/2', 'text' => ''])->assertUnprocessable()->assertJsonValidationErrors('text');
        $this->putJson('/share', ['url' => 'https://example.com/3', 'text' => 'Unknown'])->assertUnprocessable()->assertJsonValidationErrors('url');

        $this->assertNull(SharedPost::query()->where('url', 'https://example.com/1')->value('text'));
        $this->assertEquals('Generated', SharedPost::query()->where('url', 'https://example.com/2')->value('text'));
    }

    public function test_retry_is_only_allowed_after_a_failure(): void
    {
        $this->share(1);
        $this->share(2, ['status' => SharedPost::FAILED, 'text' => null, 'error' => 'No key']);

        $this->postJson('/share/retry', ['url' => 'https://example.com/1'])->assertUnprocessable();
        Queue::assertNothingPushed();

        $this->postJson('/share/retry', ['url' => 'https://example.com/2'])->assertNoContent();
        $entry = SharedPost::query()->where('url', 'https://example.com/2')->sole();
        $this->assertEquals(SharedPost::PENDING, $entry->status);
        $this->assertNull($entry->error);
        Queue::assertPushed(GenerateShareTextJob::class, 1);
    }

    public function test_remove_deletes_the_entry_and_keeps_the_star(): void
    {
        $this->star(1);
        Storage::disk('public')->put('shared/x.jpg', 'image');
        $this->share(1, ['thumbnail' => 'shared/x.jpg']);

        $this->deleteJson('/share', ['url' => 'https://example.com/1'])->assertNoContent();

        $this->assertEquals(0, SharedPost::query()->count());
        Storage::disk('public')->assertMissing('shared/x.jpg');
        $this->assertEquals(1, StarredPost::query()->count());
    }

    public function test_share_view_lists_newest_first(): void
    {
        $this->share(1);
        $this->share(2, ['status' => SharedPost::FAILED, 'text' => null, 'error' => 'No key']);

        $this->get('/share')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Share')
            ->has('posts', 2)
            ->where('posts.0.url', 'https://example.com/2')
            ->where('posts.0.status', 'failed')
            ->where('posts.0.error', 'No key')
            ->where('posts.1.text', 'Generated'));
    }

    public function test_request_without_csrf_token_is_rejected(): void
    {
        $this->star(1);
        $this->app['env'] = 'production';

        $this->post('/share', ['url' => 'https://example.com/1'])->assertStatus(419);
        $this->assertEquals(0, SharedPost::query()->count());
    }

    public function test_share_view_lists_only_the_users_own_entries(): void
    {
        $other = User::factory()->create();
        $this->share(1, [], $other);
        $this->share(2);

        $this->get('/share')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->has('posts', 1)
            ->where('posts.0.url', 'https://example.com/2'));
    }

    public function test_another_users_star_can_not_be_added(): void
    {
        $other = User::factory()->create();
        $this->star(1, [], $other);

        $this->postJson('/share', ['url' => 'https://example.com/1'])->assertUnprocessable()->assertJsonValidationErrors('url');

        $this->assertEquals(0, SharedPost::query()->count());
        Queue::assertNothingPushed();
    }

    public function test_another_users_entry_can_not_be_changed(): void
    {
        $other = User::factory()->create();
        $this->share(1, [], $other);
        $this->share(2, ['status' => SharedPost::FAILED, 'text' => null], $other);

        $this->deleteJson('/share', ['url' => 'https://example.com/1'])->assertNoContent();
        $this->putJson('/share', ['url' => 'https://example.com/1', 'text' => 'Mine now'])->assertUnprocessable();
        $this->postJson('/share/retry', ['url' => 'https://example.com/2'])->assertUnprocessable();

        $this->assertEquals(2, $other->sharedPosts()->count());
        $this->assertEquals('Generated', $other->sharedPosts()->where('url', 'https://example.com/1')->value('text'));
        $this->assertEquals(SharedPost::FAILED, $other->sharedPosts()->where('url', 'https://example.com/2')->value('status'));
        Queue::assertNothingPushed();
    }

    public function test_two_users_can_share_the_same_post(): void
    {
        $other = User::factory()->create();
        Storage::disk('public')->put('starred/a.jpg', 'image');
        Storage::disk('public')->put('starred/b.jpg', 'image');
        $this->star(1, ['thumbnail' => 'starred/a.jpg']);
        $this->star(1, ['thumbnail' => 'starred/b.jpg'], $other);

        $this->postJson('/share', ['url' => 'https://example.com/1'])->assertNoContent();
        $this->actingAs($other)->postJson('/share', ['url' => 'https://example.com/1'])->assertNoContent();
        $this->deleteJson('/share', ['url' => 'https://example.com/1'])->assertNoContent();

        $this->assertEquals(0, $other->sharedPosts()->count());
        $entry = $this->user->sharedPosts()->sole();
        Storage::disk('public')->assertExists($entry->thumbnail);
    }

    public function test_share_list_beyond_the_limit_is_refused(): void
    {
        config(['limits.shared' => 1]);
        $this->star(1);
        $this->star(2);
        $this->postJson('/share', ['url' => 'https://example.com/1'])->assertNoContent();

        $this->postJson('/share', ['url' => 'https://example.com/2'])
            ->assertUnprocessable()
            ->assertExactJson(['message' => 'Your share list can hold at most 1 posts.', 'limit' => 'shared']);
        $this->postJson('/share', ['url' => 'https://example.com/1'])->assertNoContent();

        $this->assertEquals(1, $this->user->sharedPosts()->count());
        Queue::assertPushed(GenerateShareTextJob::class, 1);
    }

    public function test_share_limit_of_zero_is_unlimited(): void
    {
        config(['limits.shared' => 0]);
        foreach (range(1, 5) as $n) {
            $this->star($n);
            $this->postJson('/share', ['url' => "https://example.com/{$n}"])->assertNoContent();
        }

        $this->assertEquals(5, $this->user->sharedPosts()->count());
    }

    public function test_post_beyond_the_generation_limit_is_added_as_failed(): void
    {
        config(['limits.ai_generations_per_day' => 2]);
        foreach (range(1, 3) as $n) {
            $this->star($n);
            $this->postJson('/share', ['url' => "https://example.com/{$n}"])->assertNoContent();
        }

        $third = $this->user->sharedPosts()->where('url', 'https://example.com/3')->sole();
        $this->assertEquals(SharedPost::FAILED, $third->status);
        $this->assertEquals("You have used today's 2 AI generations. Try again later.", $third->error);
        Queue::assertPushed(GenerateShareTextJob::class, 2);
    }

    public function test_retry_beyond_the_generation_limit_is_refused(): void
    {
        config(['limits.ai_generations_per_day' => 1]);
        $this->star(1);
        $this->postJson('/share', ['url' => 'https://example.com/1'])->assertNoContent();
        $this->share(2, ['status' => SharedPost::FAILED, 'text' => null, 'error' => 'No key']);

        $this->postJson('/share/retry', ['url' => 'https://example.com/2'])
            ->assertUnprocessable()
            ->assertJsonPath('message', "You have used today's 1 AI generations. Try again later.");

        $this->assertEquals(SharedPost::FAILED, $this->user->sharedPosts()->where('url', 'https://example.com/2')->value('status'));
        Queue::assertPushed(GenerateShareTextJob::class, 1);
    }

    public function test_refused_generation_sends_no_ai_request(): void
    {
        config(['limits.ai_generations_per_day' => 1]);
        (new AppSettings($this->user))->save(['ai_api_key' => 'sk-1']);
        Http::fake(['*' => Http::response(['choices' => [['message' => ['content' => 'Generated']]]])]);
        $this->star(1);
        $this->star(2);

        $this->postJson('/share', ['url' => 'https://example.com/1'])->assertNoContent();
        $this->postJson('/share', ['url' => 'https://example.com/2'])->assertNoContent();
        Queue::pushed(GenerateShareTextJob::class)->each(fn (GenerateShareTextJob $job) => $job->handle(app(ShareTextGenerator::class)));

        Http::assertSentCount(1);
        $this->assertEquals(SharedPost::FAILED, $this->user->sharedPosts()->where('url', 'https://example.com/2')->value('status'));
    }

    public function test_queue_retries_of_a_job_do_not_count(): void
    {
        config(['limits.ai_generations_per_day' => 5]);
        $this->star(1);
        $this->postJson('/share', ['url' => 'https://example.com/1'])->assertNoContent();
        $entry = $this->user->sharedPosts()->sole();
        Http::fake(['*' => Http::response([], 503)]);
        (new AppSettings($this->user))->save(['ai_api_key' => 'sk-1']);

        // The queue runs the same job again after a transient failure
        (new GenerateShareTextJob($entry->id))->handle(app(ShareTextGenerator::class));
        (new GenerateShareTextJob($entry->id))->handle(app(ShareTextGenerator::class));

        $this->assertEquals(4, RateLimiter::remaining('ai-gen:' . $this->user->id, 5));
    }

    public function test_share_view_shows_the_generations_left(): void
    {
        config(['limits.ai_generations_per_day' => 100]);
        foreach (range(1, 93) as $ignored) {
            RateLimiter::hit('ai-gen:' . $this->user->id, 86400);
        }

        $this->get('/share')->assertInertia(fn (Assert $page) => $page
            ->where('generations.limit', 100)
            ->where('generations.left', 7)
            ->where('generations.next_in', null));

        foreach (range(1, 7) as $ignored) {
            RateLimiter::hit('ai-gen:' . $this->user->id, 86400);
        }
        $this->get('/share')->assertInertia(fn (Assert $page) => $page
            ->where('generations.left', 0)
            ->where('generations.next_in', fn ($seconds) => $seconds > 86000 && $seconds <= 86400));

        $this->actingAsUser();
        $this->get('/share')->assertInertia(fn (Assert $page) => $page->where('generations.left', 100));
    }

    public function test_share_view_shows_no_generation_count_when_unlimited(): void
    {
        config(['limits.ai_generations_per_day' => 0]);

        $this->get('/share')->assertInertia(fn (Assert $page) => $page
            ->where('generations.limit', 0)
            ->where('generations.left', null));
    }
}
