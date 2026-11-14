<?php

namespace Tests\Feature\Billing;

use App\Jobs\GenerateShareTextJob;
use App\Models\ShareText;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\InteractsWithBilling;
use Tests\TestCase;

/**
 * The share list on a plan without sharing: hidden, refused and kept, and back unchanged after an upgrade.
 */
final class SharingGateTest extends TestCase
{
    use InteractsWithBilling;
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableBilling();
        Queue::fake();
        $this->user = $this->actingAsUser();
    }

    protected function star(int $n): void
    {
        $this->user->starredPosts()->create(['url' => "https://example.com/{$n}", 'title' => "Post {$n}", 'description' => '', 'published_at' => 1, 'thumbnail' => '', 'source' => '', 'feed' => ['name' => 'F'], 'feeds' => [], 'starred_at' => time()]);
    }

    /**
     * Entries kept from a paid plan, each with a generated LinkedIn text.
     */
    protected function keepEntries(int $count): void
    {
        foreach (range(1, $count) as $n) {
            $this->star($n);
            $post = $this->user->sharedPosts()->create(['url' => "https://example.com/{$n}", 'title' => "Post {$n}", 'description' => '', 'feed' => ['name' => 'F'], 'feeds' => [], 'shared_at' => $n]);
            $post->texts()->create(['network' => 'linkedin', 'status' => ShareText::READY, 'text' => "Text {$n}"]);
        }
    }

    public function test_starter(): void
    {
        $this->keepEntries(1);

        $this->get('/starred')->assertInertia(fn (Assert $page) => $page->where('sharing', false)->where('sharedUrls', []));
    }

    public function test_share_view_on_starter(): void
    {
        $this->keepEntries(2);

        $this->get('/share')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Share')
            ->where('plan_required', 'The share list is part of Pro.')
            ->where('posts', []));
    }

    public function test_refused_request(): void
    {
        $this->star(5);
        $this->keepEntries(1);
        $before = ShareText::query()->get()->toArray();

        $this->postJson('/share', ['url' => 'https://example.com/5'])
            ->assertUnprocessable()
            ->assertExactJson(['message' => 'The share list is part of Pro.', 'limit' => 'plan']);
        $this->putJson('/share', ['url' => 'https://example.com/1', 'network' => 'linkedin', 'text' => 'Edited'])
            ->assertUnprocessable()
            ->assertJson(['message' => 'The share list is part of Pro.']);
        $this->postJson('/share/retry', ['url' => 'https://example.com/1', 'network' => 'bluesky'])
            ->assertUnprocessable()
            ->assertJson(['message' => 'The share list is part of Pro.']);

        $this->assertSame(1, $this->user->sharedPosts()->count());
        $this->assertSame($before, ShareText::query()->get()->toArray());
        Queue::assertNotPushed(GenerateShareTextJob::class);
    }

    public function test_adding_a_link_is_refused(): void
    {
        Http::fake();

        $this->postJson('/share/links', ['url' => 'https://example.com/article'])
            ->assertUnprocessable()
            ->assertExactJson(['message' => 'The share list is part of Pro.', 'limit' => 'plan']);

        $this->assertSame(0, $this->user->sharedPosts()->count());
        Http::assertNothingSent();
    }

    public function test_removing_still_works(): void
    {
        $this->keepEntries(2);

        $this->deleteJson('/share', ['url' => 'https://example.com/1'])->assertNoContent();

        $this->assertSame(['https://example.com/2'], $this->user->sharedPosts()->pluck('url')->all());
    }

    public function test_pro(): void
    {
        $this->subscribe($this->user);
        $this->keepEntries(1);

        $this->get('/starred')->assertInertia(fn (Assert $page) => $page->where('sharing', true)->where('sharedUrls', ['https://example.com/1']));
        $this->get('/share')->assertInertia(fn (Assert $page) => $page->where('plan_required', null)->has('posts', 1));
    }

    public function test_free_sharing_can_be_allowed(): void
    {
        config(['billing.free.sharing' => true]);
        $this->star(1);

        $this->postJson('/share', ['url' => 'https://example.com/1'])->assertNoContent();
        $this->get('/starred')->assertInertia(fn (Assert $page) => $page->where('sharing', true));
    }

    public function test_self_hosted(): void
    {
        config(['billing.enabled' => false]);
        $this->star(1);

        $this->postJson('/share', ['url' => 'https://example.com/1'])->assertNoContent();
        $this->get('/starred')->assertInertia(fn (Assert $page) => $page->where('sharing', true)->where('sharedUrls', ['https://example.com/1']));
        $this->get('/share')->assertInertia(fn (Assert $page) => $page->where('plan_required', null)->has('posts', 1));
    }

    public function test_back_after_an_upgrade(): void
    {
        $subscription = $this->subscribe($this->user);
        $this->keepEntries(12);
        $before = $this->user->sharedPosts()->with('texts')->get()->toArray();

        $subscription->update(['status' => 'canceled']);
        $this->get('/share')->assertInertia(fn (Assert $page) => $page->where('posts', []));

        $subscription->update(['status' => 'active']);
        $this->get('/share')->assertInertia(fn (Assert $page) => $page->where('plan_required', null)->has('posts', 12));
        $this->assertSame($before, $this->user->sharedPosts()->with('texts')->get()->toArray());
    }

    public function test_guests_get_the_default(): void
    {
        auth()->logout();

        $this->get('/login')->assertInertia(fn (Assert $page) => $page->where('sharing', true));
    }
}
