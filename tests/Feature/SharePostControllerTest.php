<?php

namespace Tests\Feature;

use App\Config\AppSettings;
use App\Jobs\GenerateShareTextJob;
use App\Models\NewsletterItem;
use App\Models\SharedPost;
use App\Models\ShareText;
use App\Models\StarredPost;
use App\Models\User;
use App\Share\Network;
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

    /**
     * A share list entry with a text per network, by default a generated LinkedIn text.
     * @param array<string, array<string, mixed>> $texts
     */
    protected function share(int $n, array $texts = ['linkedin' => []], ?User $user = null): SharedPost
    {
        $post = ($user ?? $this->user)->sharedPosts()->create([
            'url' => "https://example.com/{$n}",
            'title' => "Post {$n}",
            'description' => 'About it',
            'feed' => ['name' => 'Feed A'],
            'feeds' => [],
            'shared_at' => 1000 + $n,
        ]);
        foreach ($texts as $network => $overrides) {
            $post->texts()->create(array_merge(['network' => $network, 'status' => ShareText::READY, 'text' => 'Generated'], $overrides));
        }

        return $post;
    }

    protected function text(int $n, string $network = 'linkedin', ?User $user = null): ?ShareText
    {
        return ($user ?? $this->user)->sharedPosts()->where('url', "https://example.com/{$n}")->sole()->texts()->where('network', $network)->first();
    }

    protected function selectNetworks(string ...$networks): void
    {
        (new AppSettings($this->user))->save(['share_networks' => implode(',', $networks)]);
    }

    public function test_adding_a_starred_post_copies_it_and_queues_generation(): void
    {
        Storage::disk('public')->put('starred/abc.jpg', 'image');
        $this->star(1, ['thumbnail' => 'starred/abc.jpg']);

        $this->postJson('/share', ['url' => 'https://example.com/1'])->assertNoContent();

        $entry = SharedPost::query()->sole();
        $this->assertEquals('Post 1', $entry->title);
        $this->assertEquals('Feed A', $entry->feed['name']);
        $text = $entry->texts()->sole();
        $this->assertEquals(Network::LinkedIn, $text->network);
        $this->assertEquals(ShareText::PENDING, $text->status);
        $this->assertNull($text->text);
        $this->assertEquals('shared/' . $this->user->id . '-' . sha1('https://example.com/1') . '.jpg', $entry->thumbnail);
        Storage::disk('public')->assertExists($entry->thumbnail);
        Queue::assertPushed(GenerateShareTextJob::class, 1);
        Queue::assertPushed(fn (GenerateShareTextJob $job) => $job->shareTextId === $text->id);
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

    public function test_a_manual_entry_is_added_to_the_newsletter_with_its_metadata(): void
    {
        config(['newsletter.enabled' => true, 'mail.configured' => true, 'app.url' => 'https://news.example']);
        Http::fake([
            'example.com/*' => Http::response('<meta property="og:title" content="Cats &amp; dogs"><meta property="og:description" content="About the article"><meta property="og:image" content="https://exampleb.com/image.png">'),
            'exampleb.com/*' => Http::response(base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAACklEQVR4nGMAAQAABQABDQottAAAAABJRU5ErkJggg==')),
        ]);
        $this->postJson('/share/links', ['url' => 'https://example.com/article'])->assertNoContent();

        $this->postJson('/newsletter/items', ['url' => 'https://example.com/article'])->assertNoContent();

        $item = NewsletterItem::query()->sole();
        $this->assertEquals('Cats & dogs', $item->title);
        $this->assertEquals('About the article', $item->description);
        $this->assertEquals('example.com', $item->feed_name);
        $this->assertEquals('newsletter/' . $this->user->id . '-' . sha1('https://example.com/article') . '.png', $item->thumbnail);
        Storage::disk('public')->assertExists($item->thumbnail);
    }

    public function test_removing_a_manual_entry_deletes_its_thumbnail_and_allows_adding_it_again(): void
    {
        Http::fake([
            'example.com/*' => Http::response('<title>Article</title><meta property="og:image" content="https://exampleb.com/image.png">'),
            'exampleb.com/*' => Http::response(base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAACklEQVR4nGMAAQAABQABDQottAAAAABJRU5ErkJggg==')),
        ]);
        $this->postJson('/share/links', ['url' => 'https://example.com/article'])->assertNoContent();
        $entry = SharedPost::query()->sole();
        Storage::disk('public')->assertExists($entry->thumbnail);

        $this->deleteJson('/share', ['url' => 'https://example.com/article'])->assertNoContent();

        $this->assertEquals(0, SharedPost::query()->count());
        $this->assertEmpty(Storage::disk('public')->allFiles());

        $this->postJson('/share/links', ['url' => 'https://example.com/article'])->assertNoContent();
        $this->assertEquals(1, SharedPost::query()->count());
    }

    public function test_edit_saves_the_text_of_a_generated_entry(): void
    {
        $this->share(1);

        $this->share(2, ['linkedin' => [], 'bluesky' => []]);

        $this->putJson('/share', ['url' => 'https://example.com/2', 'network' => 'bluesky', 'text' => 'My version'])->assertNoContent();

        $this->assertEquals('My version', $this->text(2, 'bluesky')->text);
        $this->assertEquals('Generated', $this->text(2)->text);
        $this->assertEquals('Generated', $this->text(1)->text);
    }

    public function test_edit_is_rejected_while_pending_or_empty(): void
    {
        $this->share(1, ['linkedin' => ['status' => ShareText::PENDING, 'text' => null]]);
        $this->share(2);

        $this->putJson('/share', ['url' => 'https://example.com/1', 'network' => 'linkedin', 'text' => 'Too early'])->assertUnprocessable()->assertJsonValidationErrors('text');
        $this->putJson('/share', ['url' => 'https://example.com/2', 'network' => 'linkedin', 'text' => ''])->assertUnprocessable()->assertJsonValidationErrors('text');
        $this->putJson('/share', ['url' => 'https://example.com/2', 'network' => 'threads', 'text' => 'Never generated'])->assertUnprocessable()->assertJsonValidationErrors('text');
        $this->putJson('/share', ['url' => 'https://example.com/2', 'network' => 'x', 'text' => 'Unknown'])->assertUnprocessable()->assertJsonValidationErrors('network');
        $this->putJson('/share', ['url' => 'https://example.com/3', 'network' => 'linkedin', 'text' => 'Unknown'])->assertUnprocessable()->assertJsonValidationErrors('url');

        $this->assertNull($this->text(1)->text);
        $this->assertEquals('Generated', $this->text(2)->text);
        $this->assertNull($this->text(2, 'threads'));
    }

    public function test_retry_is_only_allowed_after_a_failure(): void
    {
        $this->share(1);
        $this->share(2, ['linkedin' => ['status' => ShareText::FAILED, 'text' => null, 'error' => 'No key']]);

        $this->postJson('/share/retry', ['url' => 'https://example.com/1', 'network' => 'linkedin'])->assertUnprocessable();
        Queue::assertNothingPushed();

        $this->postJson('/share/retry', ['url' => 'https://example.com/2', 'network' => 'linkedin'])->assertNoContent();
        $text = $this->text(2);
        $this->assertEquals(ShareText::PENDING, $text->status);
        $this->assertNull($text->error);
        Queue::assertPushed(GenerateShareTextJob::class, 1);
    }

    public function test_remove_deletes_the_entry_and_keeps_the_star(): void
    {
        $this->star(1);
        Storage::disk('public')->put('shared/x.jpg', 'image');
        $this->share(1)->update(['thumbnail' => 'shared/x.jpg']);

        $this->deleteJson('/share', ['url' => 'https://example.com/1'])->assertNoContent();

        $this->assertEquals(0, SharedPost::query()->count());
        $this->assertEquals(0, ShareText::query()->count());
        Storage::disk('public')->assertMissing('shared/x.jpg');
        $this->assertEquals(1, StarredPost::query()->count());
    }

    public function test_share_view_lists_newest_first(): void
    {
        $this->share(1);
        $this->share(2, ['linkedin' => ['status' => ShareText::FAILED, 'text' => null, 'error' => 'No key']]);

        $this->get('/share')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Share')
            ->has('posts', 2)
            ->where('posts.0.url', 'https://example.com/2')
            ->where('posts.0.texts.linkedin', ['text' => null, 'status' => 'failed', 'error' => 'No key'])
            ->where('posts.1.texts.linkedin.text', 'Generated')
            ->where('networks', [['value' => 'linkedin', 'label' => 'LinkedIn']])
            ->where('mastodon_instance', null));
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
        $this->share(1, ['linkedin' => []], $other);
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
        $this->share(1, ['linkedin' => []], $other);
        $this->share(2, ['linkedin' => ['status' => ShareText::FAILED, 'text' => null]], $other);

        $this->deleteJson('/share', ['url' => 'https://example.com/1'])->assertNoContent();
        $this->putJson('/share', ['url' => 'https://example.com/1', 'network' => 'linkedin', 'text' => 'Mine now'])->assertUnprocessable();
        $this->postJson('/share/retry', ['url' => 'https://example.com/2', 'network' => 'linkedin'])->assertUnprocessable();

        $this->assertEquals(2, $other->sharedPosts()->count());
        $this->assertEquals('Generated', $this->text(1, 'linkedin', $other)->text);
        $this->assertEquals(ShareText::FAILED, $this->text(2, 'linkedin', $other)->status);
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

        $third = $this->text(3);
        $this->assertEquals(ShareText::FAILED, $third->status);
        $this->assertEquals("You have used today's 2 AI generations. Try again later.", $third->error);
        Queue::assertPushed(GenerateShareTextJob::class, 2);
    }

    public function test_retry_beyond_the_generation_limit_is_refused(): void
    {
        config(['limits.ai_generations_per_day' => 1]);
        $this->star(1);
        $this->postJson('/share', ['url' => 'https://example.com/1'])->assertNoContent();
        $this->share(2, ['linkedin' => ['status' => ShareText::FAILED, 'text' => null, 'error' => 'No key']]);

        $this->postJson('/share/retry', ['url' => 'https://example.com/2', 'network' => 'linkedin'])
            ->assertUnprocessable()
            ->assertJsonPath('message', "You have used today's 1 AI generations. Try again later.");

        $this->assertEquals(ShareText::FAILED, $this->text(2)->status);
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
        $this->assertEquals(ShareText::FAILED, $this->text(2)->status);
    }

    public function test_queue_retries_of_a_job_do_not_count(): void
    {
        config(['limits.ai_generations_per_day' => 5]);
        $this->star(1);
        $this->postJson('/share', ['url' => 'https://example.com/1'])->assertNoContent();
        $entry = $this->text(1);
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

    public function test_a_text_is_generated_for_each_selected_network(): void
    {
        config(['limits.ai_generations_per_day' => 10]);
        $this->selectNetworks('linkedin', 'threads');
        $this->star(1);

        $this->postJson('/share', ['url' => 'https://example.com/1'])->assertNoContent();

        $this->assertEquals(['linkedin', 'threads'], $this->user->sharedPosts()->sole()->texts()->orderBy('network')->pluck('network')->map->value->all());
        $this->assertEquals(ShareText::PENDING, $this->text(1, 'threads')->status);
        Queue::assertPushed(GenerateShareTextJob::class, 2);
        $this->assertEquals(8, RateLimiter::remaining('ai-gen:' . $this->user->id, 10));
    }

    public function test_limit_reached_part_way(): void
    {
        config(['limits.ai_generations_per_day' => 1]);
        $this->selectNetworks('bluesky', 'linkedin', 'threads');
        $this->star(1);

        $this->postJson('/share', ['url' => 'https://example.com/1'])->assertNoContent();

        $this->assertEquals(ShareText::PENDING, $this->text(1, 'bluesky')->status);
        foreach (['linkedin', 'threads'] as $network) {
            $this->assertEquals(ShareText::FAILED, $this->text(1, $network)->status);
            $this->assertEquals("You have used today's 1 AI generations. Try again later.", $this->text(1, $network)->error);
        }
        Queue::assertPushed(GenerateShareTextJob::class, 1);
    }

    public function test_generate_a_text_for_a_network_selected_later(): void
    {
        $this->share(1);
        $this->selectNetworks('bluesky', 'linkedin');

        $this->get('/share')->assertInertia(fn (Assert $page) => $page
            ->where('networks', [['value' => 'bluesky', 'label' => 'Bluesky'], ['value' => 'linkedin', 'label' => 'LinkedIn']])
            ->missing('posts.0.texts.bluesky'));
        Queue::assertNothingPushed();

        $this->postJson('/share/retry', ['url' => 'https://example.com/1', 'network' => 'bluesky'])->assertNoContent();

        $text = $this->text(1, 'bluesky');
        $this->assertEquals(ShareText::PENDING, $text->status);
        Queue::assertPushed(fn (GenerateShareTextJob $job) => $job->shareTextId === $text->id);
    }

    public function test_adding_with_generation_off_creates_the_entry_only(): void
    {
        config(['limits.ai_generations_per_day' => 5]);
        (new AppSettings($this->user))->save(['share_generate_on_add' => '0']);
        $this->selectNetworks('bluesky', 'linkedin');
        $this->star(1);

        $this->postJson('/share', ['url' => 'https://example.com/1'])->assertNoContent();

        $this->assertEquals('Post 1', SharedPost::query()->sole()->title);
        $this->assertEquals(0, ShareText::query()->count());
        Queue::assertNothingPushed();
        $this->assertEquals(5, RateLimiter::remaining('ai-gen:' . $this->user->id, 5));
    }

    public function test_generating_one_network_on_an_entry_added_with_generation_off(): void
    {
        config(['limits.ai_generations_per_day' => 5]);
        (new AppSettings($this->user))->save(['share_generate_on_add' => '0']);
        $this->selectNetworks('bluesky', 'linkedin', 'threads');
        $this->star(1);
        $this->postJson('/share', ['url' => 'https://example.com/1'])->assertNoContent();

        $this->postJson('/share/retry', ['url' => 'https://example.com/1', 'network' => 'linkedin'])->assertNoContent();

        $this->assertEquals(ShareText::PENDING, $this->text(1)->status);
        $this->assertEquals(1, ShareText::query()->count());
        $this->assertNull($this->text(1, 'bluesky'));
        $this->assertNull($this->text(1, 'threads'));
        Queue::assertPushed(GenerateShareTextJob::class, 1);
        $this->assertEquals(4, RateLimiter::remaining('ai-gen:' . $this->user->id, 5));
    }

    public function test_generate_is_refused_for_a_network_that_is_not_selected(): void
    {
        $this->share(1);

        $this->postJson('/share/retry', ['url' => 'https://example.com/1', 'network' => 'threads'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['network' => 'Threads is not selected in Settings → Social Networks.']);

        $this->assertNull($this->text(1, 'threads'));
        Queue::assertNothingPushed();
    }

    public function test_one_failed_text_leaves_the_others(): void
    {
        $this->selectNetworks('linkedin', 'mastodon');
        $this->share(1, ['linkedin' => [], 'mastodon' => ['status' => ShareText::FAILED, 'text' => null, 'error' => 'Timeout']]);

        $this->postJson('/share/retry', ['url' => 'https://example.com/1', 'network' => 'mastodon'])->assertNoContent();

        $this->assertEquals('Generated', $this->text(1)->text);
        $this->assertEquals(ShareText::READY, $this->text(1)->status);
        $this->assertEquals(ShareText::PENDING, $this->text(1, 'mastodon')->status);
    }

    public function test_share_view_includes_texts_of_deselected_networks(): void
    {
        $this->selectNetworks('mastodon');
        (new AppSettings($this->user))->save(['mastodon_instance' => 'https://mastodon.social']);
        $this->share(1, ['linkedin' => [], 'mastodon' => ['text' => 'Toot']]);

        $this->get('/share')->assertInertia(fn (Assert $page) => $page
            ->where('networks', [['value' => 'mastodon', 'label' => 'Mastodon']])
            ->where('mastodon_instance', 'https://mastodon.social')
            ->where('posts.0.texts.linkedin.text', 'Generated')
            ->where('posts.0.texts.mastodon.text', 'Toot')
            ->missing('posts.0.id')
            ->missing('posts.0.user_id')
            ->missing('posts.0.texts.mastodon.id')
            ->missing('posts.0.texts.mastodon.shared_post_id'));
    }
}
