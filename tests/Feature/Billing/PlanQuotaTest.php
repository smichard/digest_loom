<?php

namespace Tests\Feature\Billing;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\InteractsWithBilling;
use Tests\TestCase;

/**
 * The resource-limits scenarios with billing: the plan sets the quotas, and nothing is deleted when it ends.
 */
final class PlanQuotaTest extends TestCase
{
    use InteractsWithBilling;
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->actingAsUser();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function rows(int $count): array
    {
        return array_map(fn (int $n) => ['title' => "Feed {$n}", 'tags' => 'news', 'url' => "https://example.com/{$n}.xml", 'site' => '', 'color' => '', 'hidden' => false], range(1, $count));
    }

    public function test_free_plan_limit(): void
    {
        $this->enableBilling();

        $this->putJson('/settings/feeds', ['rows' => $this->rows(4)])
            ->assertUnprocessable()
            ->assertExactJson(['message' => 'You can follow at most 3 feeds.', 'limit' => 'feeds']);
        $this->assertSame(0, $this->user->feeds()->count());

        $this->putJson('/settings/feeds', ['rows' => $this->rows(3)])->assertNoContent();
    }

    public function test_pro_allows_50_feeds_and_premium_150(): void
    {
        $this->enableBilling();
        $subscription = $this->subscribe($this->user);

        $this->putJson('/settings/feeds', ['rows' => $this->rows(51)])->assertUnprocessable()->assertJson(['message' => 'You can follow at most 50 feeds.']);
        $this->putJson('/settings/feeds', ['rows' => $this->rows(50)])->assertNoContent();

        $subscription->update(['price_id' => self::PRICES['premium']['yearly']]);
        $this->putJson('/settings/feeds', ['rows' => $this->rows(151)])->assertUnprocessable()->assertJson(['message' => 'You can follow at most 150 feeds.']);
        $this->putJson('/settings/feeds', ['rows' => $this->rows(150)])->assertNoContent();
        $this->assertSame(150, $this->user->feeds()->count());
    }

    public function test_plan_ends(): void
    {
        $this->enableBilling();
        $subscription = $this->subscribe($this->user);
        $this->putJson('/settings/feeds', ['rows' => $this->rows(25)])->assertNoContent();

        $subscription->update(['status' => 'canceled']);

        $this->get('/settings/feeds')->assertInertia(fn (Assert $page) => $page->has('rows', 25)->where('feedLimit', 3));
        $this->putJson('/settings/feeds', ['rows' => $this->rows(4)])->assertUnprocessable();
        $this->assertSame(25, $this->user->feeds()->count());
        $this->putJson('/settings/feeds', ['rows' => $this->rows(3)])->assertNoContent();
    }

    public function test_plan_ends_with_more_stars_and_shares_than_the_free_plan_holds(): void
    {
        $this->enableBilling();
        config(['billing.free.starred' => 5]);
        $subscription = $this->subscribe($this->user);
        $this->putJson('/settings/feeds', ['rows' => $this->rows(10)])->assertNoContent();
        foreach (range(1, 20) as $n) {
            $this->user->starredPosts()->create(['url' => "https://example.com/s{$n}", 'title' => "S{$n}", 'description' => '', 'published_at' => $n, 'thumbnail' => '', 'source' => '', 'feed' => ['name' => 'F'], 'feeds' => [], 'starred_at' => $n]);
        }
        foreach (range(1, 10) as $n) {
            $this->user->sharedPosts()->create(['url' => "https://example.com/s{$n}", 'title' => "S{$n}", 'description' => '', 'feed' => ['name' => 'F'], 'feeds' => [], 'shared_at' => $n]);
        }

        $subscription->update(['status' => 'canceled']);

        $this->assertSame([10, 20, 10], [$this->user->feeds()->count(), $this->user->starredPosts()->count(), $this->user->sharedPosts()->count()]);
        $this->get('/settings/plan')->assertInertia(fn (Assert $page) => $page
            ->where('plan.current', 'free')
            ->where('plan.usage.feeds', ['used' => 10, 'limit' => 3])
            ->where('plan.usage.starred', ['used' => 20, 'limit' => 5]));
        $this->putJson('/settings/feeds', ['rows' => $this->rows(11)])->assertUnprocessable();
        $this->postJson('/starred', ['url' => 'https://example.com/new', 'title' => 'New'])->assertUnprocessable();
        $this->postJson('/share', ['url' => 'https://example.com/s1'])->assertUnprocessable();
        $this->assertSame([10, 20, 10], [$this->user->feeds()->count(), $this->user->starredPosts()->count(), $this->user->sharedPosts()->count()]);
        $this->deleteJson('/starred', ['url' => 'https://example.com/s1'])->assertSuccessful();
        $this->assertSame(19, $this->user->starredPosts()->count());
    }

    public function test_free_plan_count(): void
    {
        $this->enableBilling();
        $this->putJson('/settings/feeds', ['rows' => $this->rows(1)])->assertNoContent();

        $this->get('/settings/feeds')->assertInertia(fn (Assert $page) => $page->has('rows', 1)->where('feedLimit', 3));
    }

    public function test_billing_off_uses_only_the_limit_values(): void
    {
        config(['limits.feeds' => 0]);
        $this->subscribe($this->user, attributes: ['status' => 'canceled']);

        $this->putJson('/settings/feeds', ['rows' => $this->rows(40)])->assertNoContent();
        $this->get('/settings/feeds')->assertInertia(fn (Assert $page) => $page->where('feedLimit', 0));
    }

    public function test_free_plan_star_limit(): void
    {
        $this->enableBilling();
        config(['billing.free.starred' => 1]);
        $post = ['url' => 'https://example.com/a', 'title' => 'A', 'description' => '', 'published_at' => 1, 'thumbnail' => '', 'source' => '', 'feed' => ['name' => 'F'], 'feeds' => [], 'starred_at' => time()];
        $this->user->starredPosts()->create($post);

        $this->postJson('/starred', ['url' => 'https://example.com/b', 'title' => 'B'])
            ->assertUnprocessable()
            ->assertJson(['message' => 'You can star at most 1 posts. Unstar some to add more.']);
    }
}
