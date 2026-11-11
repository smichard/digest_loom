<?php

namespace Tests\Feature\Digest;

use App\Http\Controllers\DigestUnsubscribeController;
use App\Jobs\SendDigestJob;
use App\Models\Digest;
use App\Models\DigestDelivery;
use App\Models\Feed;
use App\Models\Post;
use App\Models\User;
use App\Models\UserFeed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

final class DigestUnsubscribeTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Digest $morning;

    protected Digest $evening;

    protected function setUp(): void
    {
        parent::setUp();
        config(['digest.enabled' => true, 'mail.configured' => true, 'app.url' => 'https://digest.example']);
        [$this->user, $this->morning, $this->evening] = $this->subscriber();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * @return array{User, Digest, Digest}
     */
    protected function subscriber(): array
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        return [
            $user,
            $user->digests()->create(['name' => 'Morning', 'hour' => 7, 'tags' => []]),
            $user->digests()->create(['name' => 'Evening', 'hour' => 19, 'tags' => []]),
        ];
    }

    protected function enabled(Digest $digest): bool
    {
        return $digest->fresh()->enabled;
    }

    /**
     * The link's path and query, as a mail client or browser would request it on this test host.
     */
    protected function path(User $user, ?Digest $digest = null): string
    {
        return substr(DigestUnsubscribeController::url($user, $digest), strlen('https://digest.example'));
    }

    public function test_link_is_on_app_url_and_signed_with_or_without_a_digest(): void
    {
        $this->assertMatchesRegularExpression('#^https://digest\.example/digest/unsubscribe/' . $this->user->id . '\?signature=[0-9a-f]{64}$#', DigestUnsubscribeController::url($this->user));
        $this->assertMatchesRegularExpression(
            '#^https://digest\.example/digest/unsubscribe/' . $this->user->id . '/' . $this->morning->id . '\?signature=[0-9a-f]{64}$#',
            DigestUnsubscribeController::url($this->user, $this->morning),
        );
    }

    public function test_opening_the_link_shows_the_digest_name_and_changes_nothing(): void
    {
        $path = $this->path($this->user, $this->morning);

        $this->get($path)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('EmailLink')
            ->where('purpose', 'digest_unsubscribe')
            ->where('subject', 'Morning')
            ->where('action', ltrim($path, '/'))
            ->where('error', null));

        $this->assertGuest();
        $this->assertTrue($this->enabled($this->morning));
        $this->assertTrue($this->enabled($this->evening));
    }

    public function test_the_link_of_one_digest_switches_off_only_that_digest(): void
    {
        $path = $this->path($this->user, $this->morning);

        $this->get($path)->assertOk();
        $this->postJson($path)->assertOk()->assertJson(['message' => DigestUnsubscribeController::DONE]);

        $this->assertFalse($this->enabled($this->morning));
        $this->assertTrue($this->enabled($this->evening));
        // Only the other digest is queued, at its own hour
        Queue::fake();
        Carbon::setTestNow(now()->addDay()->setTime(19, 0));
        $this->artisan('rss:send-digests')->assertSuccessful();
        Queue::assertPushed(SendDigestJob::class, 1);
        $this->assertSame([$this->evening->id], DigestDelivery::query()->pluck('digest_id')->all());
    }

    public function test_an_old_link_without_a_digest_switches_off_all_digests_of_the_user(): void
    {
        [$other, $otherDigest] = $this->subscriber();
        $path = $this->path($this->user);

        $this->get($path)->assertOk()->assertInertia(fn (Assert $page) => $page->where('subject', null)->where('error', null));
        $this->postJson($path)->assertOk()->assertJson(['message' => DigestUnsubscribeController::DONE_ALL]);

        $this->assertFalse($this->enabled($this->morning));
        $this->assertFalse($this->enabled($this->evening));
        $this->assertTrue($this->enabled($otherDigest));
    }

    public function test_mail_client_one_click(): void
    {
        // The CSRF check is skipped for unit tests, so run this request as production
        $this->app['env'] = 'production';

        $this->call('POST', $this->path($this->user, $this->morning), ['List-Unsubscribe' => 'One-Click'])->assertOk();

        $this->assertFalse($this->enabled($this->morning));
        $this->assertTrue($this->enabled($this->evening));
    }

    public function test_other_routes_still_need_the_csrf_token(): void
    {
        $this->app['env'] = 'production';
        $this->actingAs($this->user);

        $this->put('/settings/digest', ['digests' => []])->assertStatus(419);
    }

    public function test_tampered_user_id(): void
    {
        [$other, $otherDigest] = $this->subscriber();
        $tampered = str_replace("/digest/unsubscribe/{$this->user->id}/", "/digest/unsubscribe/{$other->id}/", $this->path($this->user, $this->morning));

        $this->get($tampered)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('EmailLink')
            ->where('action', null)
            ->where('error', 'This link is invalid.'));
        $this->postJson($tampered)->assertForbidden()->assertJson(['message' => 'This link is invalid.']);

        $this->assertTrue($this->enabled($this->morning));
        $this->assertTrue($this->enabled($otherDigest));
    }

    public function test_tampered_digest_id_is_refused(): void
    {
        $tampered = str_replace("/{$this->morning->id}?", "/{$this->evening->id}?", $this->path($this->user, $this->morning));

        $this->postJson($tampered)->assertForbidden()->assertJson(['message' => 'This link is invalid.']);
        // And a digest id added to an old link
        $widened = str_replace("/digest/unsubscribe/{$this->user->id}?", "/digest/unsubscribe/{$this->user->id}/{$this->evening->id}?", $this->path($this->user));
        $this->postJson($widened)->assertForbidden();

        $this->assertTrue($this->enabled($this->morning));
        $this->assertTrue($this->enabled($this->evening));
    }

    public function test_missing_or_wrong_signature(): void
    {
        $this->postJson("/digest/unsubscribe/{$this->user->id}/{$this->morning->id}")->assertForbidden();
        $this->postJson("/digest/unsubscribe/{$this->user->id}?signature=" . str_repeat('0', 64))->assertForbidden();
        $this->get("/digest/unsubscribe/{$this->user->id}")->assertInertia(fn (Assert $page) => $page->where('error', 'This link is invalid.'));

        $this->assertTrue($this->enabled($this->morning));
    }

    public function test_link_of_a_deleted_account_is_invalid(): void
    {
        $path = $this->path($this->user, $this->morning);
        $this->user->delete();

        $this->postJson($path)->assertForbidden();
    }

    public function test_link_of_a_deleted_digest_says_so_and_changes_nothing(): void
    {
        $path = $this->path($this->user, $this->morning);
        $this->morning->delete();

        $this->get($path)->assertInertia(fn (Assert $page) => $page->where('action', null)->where('error', DigestUnsubscribeController::GONE));
        $this->postJson($path)->assertNotFound()->assertJson(['message' => DigestUnsubscribeController::GONE]);

        $this->assertTrue($this->enabled($this->evening));
    }

    public function test_old_links_keep_working(): void
    {
        $path = $this->path($this->user, $this->morning);
        Carbon::setTestNow(now()->addYears(2));

        $this->postJson($path)->assertOk();
        $this->assertFalse($this->enabled($this->morning));
    }

    public function test_works_on_another_host_than_app_url(): void
    {
        $this->postJson('http://rss.internal:8080' . $this->path($this->user, $this->morning))->assertOk();

        $this->assertFalse($this->enabled($this->morning));
    }

    public function test_sent_digest_has_its_own_link_and_the_one_click_headers(): void
    {
        config(['mail.default' => 'array', 'mail.from' => ['address' => 'rss@digest.example', 'name' => 'RSS']]);
        $feed = Feed::factory()->create();
        UserFeed::factory()->for($this->user)->for($feed)->create();
        Carbon::setTestNow(Carbon::parse('2026-11-09 07:02', 'UTC'));
        Post::factory()->create(['feed_id' => $feed->id, 'created_at' => now()->subHour()]);
        $delivery = $this->morning->deliveries()->create(['user_id' => $this->user->id, 'period_start' => Carbon::parse('2026-11-09 07:00', 'UTC'), 'status' => DigestDelivery::PENDING]);

        app()->call([new SendDigestJob($delivery->id), 'handle']);

        $messages = Mail::mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $email = $messages[0]->getOriginalMessage();
        $this->assertInstanceOf(Email::class, $email);
        $url = DigestUnsubscribeController::url($this->user, $this->morning);
        $this->assertSame("<{$url}>", $email->getHeaders()->get('List-Unsubscribe')?->getBodyAsString());
        $this->assertSame('List-Unsubscribe=One-Click', $email->getHeaders()->get('List-Unsubscribe-Post')?->getBodyAsString());
        $this->assertStringContainsString('href="' . $url . '"', (string) $email->getHtmlBody());
        $this->assertStringContainsString('Unsubscribe: ' . $url, (string) $email->getTextBody());
        $this->assertStringContainsString('/' . $this->morning->id . '?signature=', $url);
    }
}
