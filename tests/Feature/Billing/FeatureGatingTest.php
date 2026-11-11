<?php

namespace Tests\Feature\Billing;

use App\Config\AppSettings;
use App\Jobs\GenerateShareTextJob;
use App\Jobs\SendDigestJob;
use App\Limits\Quota;
use App\Mail\DigestMail;
use App\Models\Digest;
use App\Models\DigestDelivery;
use App\Models\Feed;
use App\Models\Post;
use App\Models\ShareText;
use App\Models\User;
use App\Models\UserFeed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\InteractsWithBilling;
use Tests\TestCase;

/**
 * AI share texts and the digest on a plan without them: refused with the plan's message, nothing deleted. The AI
 * tests give Starter the share list (PLAN_FREE_SHARING) to reach AI share texts without the plan's AI.
 */
final class FeatureGatingTest extends TestCase
{
    use InteractsWithBilling;
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableBilling();
        config(['digest.enabled' => true, 'mail.configured' => true, 'app.url' => 'https://rss.example']);
        Http::preventStrayRequests();
        Queue::fake();
        Mail::fake();
        $this->user = $this->actingAsUser(User::factory()->create(['email' => 'dana@example.org', 'email_verified_at' => now()]));
        (new AppSettings($this->user))->save(['share_networks' => 'linkedin,bluesky', 'ai_provider' => 'openai', 'ai_model' => 'gpt-test', 'ai_api_key' => 'sk-1']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function star(string $url = 'https://example.com/1'): void
    {
        $this->user->starredPosts()->create(['url' => $url, 'title' => 'Post', 'description' => '', 'published_at' => 1, 'thumbnail' => '', 'source' => '', 'feed' => ['name' => 'F'], 'feeds' => [], 'starred_at' => time()]);
    }

    protected function enableDigest(array $attributes = []): Digest
    {
        return $this->user->digests()->create(['name' => 'Digest', 'frequency' => 'daily', 'hour' => 7, 'tags' => [], 'enabled' => true, ...$attributes]);
    }

    public function test_share_on_free(): void
    {
        config(['billing.free.sharing' => true]);
        $this->star();
        $left = app(Quota::class)->generationsLeft($this->user);

        $this->postJson('/share', ['url' => 'https://example.com/1'])->assertNoContent();

        $texts = $this->user->sharedPosts()->sole()->texts()->orderBy('network')->get();
        $this->assertSame(['bluesky', 'linkedin'], $texts->map(fn (ShareText $text) => $text->network->value)->all());
        foreach ($texts as $text) {
            $this->assertSame(ShareText::FAILED, $text->status);
            $this->assertSame('AI share texts are part of Pro.', $text->error);
        }
        Queue::assertNotPushed(GenerateShareTextJob::class);
        $this->assertSame($left, app(Quota::class)->generationsLeft($this->user));
        Http::assertNothingSent();

        $this->get('/share')->assertInertia(fn (Assert $page) => $page
            ->where('upgrade', 'AI share texts are part of Pro.')
            ->where('generations.limit', 0));
    }

    public function test_plan_without_ai(): void
    {
        config(['billing.free.sharing' => true]);
        $this->star();
        $this->postJson('/share', ['url' => 'https://example.com/1'])->assertNoContent();

        $this->postJson('/share/retry', ['url' => 'https://example.com/1', 'network' => 'linkedin'])
            ->assertUnprocessable()
            ->assertJson(['message' => 'AI share texts are part of Pro.']);

        Queue::assertNotPushed(GenerateShareTextJob::class);
        $this->assertSame(ShareText::FAILED, $this->user->sharedPosts()->sole()->texts()->where('network', 'linkedin')->sole()->status);
    }

    public function test_plan_name_is_in_the_message(): void
    {
        config(['billing.plan_name' => 'Plus', 'billing.free.sharing' => true]);
        $this->star();

        $this->postJson('/share', ['url' => 'https://example.com/1'])->assertNoContent();

        $this->assertSame('AI share texts are part of Plus.', $this->user->sharedPosts()->sole()->texts()->first()?->error);
    }

    public function test_paid_and_premium_plans_generate_every_networks_text(): void
    {
        $this->subscribe($this->user, 'premium');
        $this->star();

        $this->postJson('/share', ['url' => 'https://example.com/1'])->assertNoContent();

        Queue::assertPushed(GenerateShareTextJob::class, 2);
        $this->get('/share')->assertInertia(fn (Assert $page) => $page->where('upgrade', null)->where('generations.limit', 100));
    }

    public function test_free_ai_can_be_allowed(): void
    {
        config(['billing.free.sharing' => true, 'billing.free.ai' => true]);
        $this->star();

        $this->postJson('/share', ['url' => 'https://example.com/1'])->assertNoContent();

        Queue::assertPushed(GenerateShareTextJob::class, 2);
    }

    public function test_digest_on_free(): void
    {
        $this->subscribe($this->user);
        $this->enableDigest();
        $this->subscribe($this->user, attributes: ['status' => 'canceled']);

        Carbon::setTestNow(Carbon::parse('2026-11-12 07:00', 'UTC'));
        $this->artisan('rss:send-digests')->expectsOutput('Queued 0 digest(s).')->assertSuccessful();
        Queue::assertNotPushed(SendDigestJob::class);

        // Saved digests stay for an upgrade
        $this->assertTrue($this->user->digests()->sole()->enabled);

        $this->get('/settings/digest')->assertInertia(fn (Assert $page) => $page
            ->where('digest.digests.0.enabled', true)
            ->where('digest.upgrade', 'The digest is part of Pro.')
            ->where('digest.ai_ready', false));
    }

    public function test_a_digest_queued_before_the_downgrade_is_not_sent(): void
    {
        $digest = $this->enableDigest();
        $delivery = $digest->deliveries()->create(['user_id' => $this->user->id, 'period_start' => now(), 'status' => DigestDelivery::PENDING]);

        app()->call([new SendDigestJob($delivery->id), 'handle']);

        Mail::assertNothingSent();
        $this->assertNull($delivery->fresh());
    }

    public function test_free_user_cannot_turn_the_digest_on(): void
    {
        $row = ['name' => 'Morning', 'enabled' => true, 'frequency' => 'daily', 'weekday' => 1, 'hour' => 7, 'tags' => [], 'ai_summary' => false];

        $this->putJson('/settings/digest', ['digests' => [$row]])->assertUnprocessable()->assertJsonValidationErrors(['digests.0.enabled' => 'The digest is part of Pro.']);
        // Turning it off still works
        $this->putJson('/settings/digest', ['digests' => [[...$row, 'enabled' => false]]])->assertNoContent();
    }

    public function test_paid_user_gets_the_digest(): void
    {
        $this->subscribe($this->user);
        $this->enableDigest();

        Carbon::setTestNow(Carbon::parse('2026-11-12 07:00', 'UTC'));
        $this->artisan('rss:send-digests')->expectsOutput('Queued 1 digest(s).')->assertSuccessful();
        $this->get('/settings/digest')->assertInertia(fn (Assert $page) => $page->where('digest.upgrade', null)->where('digest.ai_ready', true));
    }

    public function test_free_digest_without_ai_is_sent_without_its_summary(): void
    {
        config(['billing.free.digest' => true]);
        $digest = $this->enableDigest(['ai_summary' => true]);
        $feed = Feed::factory()->create(['last_accessed_at' => 1000]);
        UserFeed::factory()->for($this->user)->for($feed)->create(['tags' => ['news']]);
        $due = Carbon::parse('2026-11-12 07:00', 'UTC');
        Post::factory()->create(['feed_id' => $feed->id, 'created_at' => $due->copy()->subHour(), 'published_at' => $due->copy()->subHour()->unix()]);
        $delivery = $digest->deliveries()->create(['user_id' => $this->user->id, 'period_start' => $due, 'status' => DigestDelivery::PENDING]);
        Carbon::setTestNow($due->copy()->addMinute());

        app()->call([new SendDigestJob($delivery->id), 'handle']);

        Mail::assertSent(DigestMail::class, fn (DigestMail $mail) => $mail->summary === null);
        Http::assertNothingSent();
    }

    public function test_social_media_menu_shows_the_upgrade_note(): void
    {
        $this->get('/settings/ai')->assertInertia(fn (Assert $page) => $page->where('ai.upgrade', 'AI share texts are part of Pro.'));

        $this->subscribe($this->user);
        $this->get('/settings/ai')->assertInertia(fn (Assert $page) => $page->where('ai.upgrade', null));
    }

    public function test_self_hosted_has_no_gating(): void
    {
        config(['billing.enabled' => false]);
        $this->star();

        $this->postJson('/share', ['url' => 'https://example.com/1'])->assertNoContent();

        Queue::assertPushed(GenerateShareTextJob::class, 2);
        $this->get('/settings/ai')->assertInertia(fn (Assert $page) => $page->where('ai.upgrade', null));
        $this->get('/settings/digest')->assertInertia(fn (Assert $page) => $page->where('digest.upgrade', null));
        $this->get('/share')->assertInertia(fn (Assert $page) => $page->where('upgrade', null));
    }
}
