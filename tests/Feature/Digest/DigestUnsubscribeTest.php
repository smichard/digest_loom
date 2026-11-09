<?php

namespace Tests\Feature\Digest;

use App\Config\AppSettings;
use App\Http\Controllers\DigestUnsubscribeController;
use App\Jobs\SendDigestJob;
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

    protected function setUp(): void
    {
        parent::setUp();
        config(['digest.enabled' => true, 'mail.configured' => true, 'app.url' => 'https://digest.example']);
        $this->user = $this->subscriber();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function subscriber(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        (new AppSettings($user))->save(['digest_enabled' => '1', 'digest_hour' => '7', 'digest_timezone' => 'UTC']);

        return $user;
    }

    protected function enabled(User $user): bool
    {
        return (new AppSettings($user->fresh()))->digestEnabled();
    }

    /**
     * The link's path and query, as a mail client or browser would request it on this test host.
     */
    protected function path(User $user): string
    {
        return substr(DigestUnsubscribeController::url($user), strlen('https://digest.example'));
    }

    public function test_link_is_on_app_url_and_signed(): void
    {
        $url = DigestUnsubscribeController::url($this->user);

        $this->assertMatchesRegularExpression('#^https://digest\.example/digest/unsubscribe/' . $this->user->id . '\?signature=[0-9a-f]{64}$#', $url);
    }

    public function test_opening_the_link_shows_the_page_and_changes_nothing(): void
    {
        $path = $this->path($this->user);

        $this->get($path)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('EmailLink')
            ->where('purpose', 'digest_unsubscribe')
            ->where('action', ltrim($path, '/'))
            ->where('error', null));

        $this->assertGuest();
        $this->assertTrue($this->enabled($this->user));
    }

    public function test_unsubscribe_from_the_email(): void
    {
        $path = $this->path($this->user);

        $this->get($path)->assertOk();
        $this->postJson($path)->assertOk()->assertJson(['message' => DigestUnsubscribeController::DONE]);

        $this->assertFalse($this->enabled($this->user));
        // No further digest is queued
        Queue::fake();
        Carbon::setTestNow(now()->addDay()->setTime(7, 0));
        $this->artisan('rss:send-digests')->assertSuccessful();
        Queue::assertNothingPushed();
    }

    public function test_mail_client_one_click(): void
    {
        // The CSRF check is skipped for unit tests, so run this request as production
        $this->app['env'] = 'production';

        $this->call('POST', $this->path($this->user), ['List-Unsubscribe' => 'One-Click'])->assertOk();

        $this->assertFalse($this->enabled($this->user));
    }

    public function test_other_routes_still_need_the_csrf_token(): void
    {
        $this->app['env'] = 'production';
        $this->actingAs($this->user);

        $this->put('/settings/digest', ['enabled' => false])->assertStatus(419);
    }

    public function test_tampered_link(): void
    {
        $other = $this->subscriber();
        $tampered = str_replace("/digest/unsubscribe/{$this->user->id}?", "/digest/unsubscribe/{$other->id}?", $this->path($this->user));

        $this->get($tampered)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('EmailLink')
            ->where('action', null)
            ->where('error', 'This link is invalid.'));
        $this->postJson($tampered)->assertForbidden()->assertJson(['message' => 'This link is invalid.']);

        $this->assertTrue($this->enabled($this->user));
        $this->assertTrue($this->enabled($other));
    }

    public function test_missing_or_wrong_signature(): void
    {
        $this->postJson("/digest/unsubscribe/{$this->user->id}")->assertForbidden();
        $this->postJson("/digest/unsubscribe/{$this->user->id}?signature=" . str_repeat('0', 64))->assertForbidden();
        $this->get("/digest/unsubscribe/{$this->user->id}")->assertInertia(fn (Assert $page) => $page->where('error', 'This link is invalid.'));

        $this->assertTrue($this->enabled($this->user));
    }

    public function test_link_of_a_deleted_account_is_invalid(): void
    {
        $path = $this->path($this->user);
        $this->user->delete();

        $this->postJson($path)->assertForbidden();
    }

    public function test_old_links_keep_working(): void
    {
        $path = $this->path($this->user);
        Carbon::setTestNow(now()->addYears(2));

        $this->postJson($path)->assertOk();
        $this->assertFalse($this->enabled($this->user));
    }

    public function test_works_on_another_host_than_app_url(): void
    {
        $this->postJson('http://rss.internal:8080' . $this->path($this->user))->assertOk();

        $this->assertFalse($this->enabled($this->user));
    }

    public function test_sent_digest_has_the_link_and_the_one_click_headers(): void
    {
        config(['mail.default' => 'array', 'mail.from' => ['address' => 'rss@digest.example', 'name' => 'RSS']]);
        $feed = Feed::factory()->create();
        UserFeed::factory()->for($this->user)->for($feed)->create();
        Carbon::setTestNow(Carbon::parse('2026-11-09 07:02', 'UTC'));
        Post::factory()->create(['feed_id' => $feed->id, 'created_at' => now()->subHour()]);
        $delivery = $this->user->digestDeliveries()->create(['period_start' => Carbon::parse('2026-11-09 07:00', 'UTC'), 'status' => DigestDelivery::PENDING]);

        app()->call([new SendDigestJob($delivery->id), 'handle']);

        $messages = Mail::mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $email = $messages[0]->getOriginalMessage();
        $this->assertInstanceOf(Email::class, $email);
        $url = DigestUnsubscribeController::url($this->user);
        $this->assertSame("<{$url}>", $email->getHeaders()->get('List-Unsubscribe')?->getBodyAsString());
        $this->assertSame('List-Unsubscribe=One-Click', $email->getHeaders()->get('List-Unsubscribe-Post')?->getBodyAsString());
        $this->assertStringContainsString('href="' . $url . '"', (string) $email->getHtmlBody());
        $this->assertStringContainsString('Unsubscribe: ' . $url, (string) $email->getTextBody());
    }
}
