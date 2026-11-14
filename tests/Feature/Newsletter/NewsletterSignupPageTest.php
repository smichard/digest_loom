<?php

namespace Tests\Feature\Newsletter;

use App\Mail\NewsletterConfirmationMail;
use App\Models\NewsletterRecipient;
use App\Models\User;
use App\Newsletter\NewsletterProfile;
use App\Newsletter\NewsletterSignupToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

final class NewsletterSignupPageTest extends TestCase
{
    use NewsletterHelpers;
    use RefreshDatabase;

    protected User $user;

    protected string $page;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableNewsletters();
        Mail::fake();
        $this->user = User::factory()->create(['name' => 'Curator', 'email_verified_at' => now()]);
        NewsletterProfile::save($this->user, 'Running On Clouds', 'Notes on the cloud.', true);
        $this->page = $this->archive($this->user);
        Carbon::setTestNow('2026-11-12 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * The token of a form served now.
     */
    protected function token(?User $user = null): string
    {
        return NewsletterSignupToken::make(($user ?? $this->user)->newsletter()->sole());
    }

    /**
     * Post the form five seconds after it was served.
     * @param array<string, mixed> $values
     */
    protected function post_(array $values = [], ?string $path = null): TestResponse
    {
        $token = $this->token();
        Carbon::setTestNow(now()->addSeconds(5));

        return $this->post($path ?? $this->page, ['email' => 'a@example.com', 'token' => $token, 'source' => 'overview', 'website' => '', ...$values]);
    }

    protected function assertNothingStored(): void
    {
        $this->assertSame(0, NewsletterRecipient::query()->count());
        Mail::assertNothingQueued();
    }

    public function test_the_form_is_on_the_page_without_script_or_cookie(): void
    {
        $response = $this->get($this->page)->assertOk();

        $response->assertSee('<form method="post" action="https://news.example' . $this->page . '#subscribe"', false);
        $response->assertSee('<label for="signup-email"', false);
        $response->assertSee('name="email" type="email" required', false);
        $response->assertSee('>Subscribe</button>', false);
        $response->assertSee('name="website"', false);
        $response->assertSee('name="token" value="' . $this->token() . '"', false);
        $response->assertSee('name="source" value="overview"', false);
        $response->assertSee('You confirm by email first');
        $response->assertDontSee('Privacy policy');
        $this->assertSame(0, preg_match('#<script(?![^>]*\bsrc=)#i', (string) $response->getContent()), 'no inline script');
        $this->assertSame([], $response->headers->getCookies());
    }

    public function test_the_privacy_link_comes_from_the_operator(): void
    {
        config(['newsletter.privacy_url' => 'https://example.org/privacy']);

        $this->get($this->page)->assertOk()->assertSee('<a href="https://example.org/privacy" rel="noopener"', false);
    }

    public function test_the_order_on_the_page(): void
    {
        $this->get($this->page)->assertOk()->assertSeeInOrder(['Running On Clouds', 'Notes on the cloud.', 'Subscribe', 'Email address', 'Editions']);
    }

    public function test_success(): void
    {
        $response = $this->post_()->assertOk();

        $response->assertSee('Please check your inbox to confirm your subscription.');
        $response->assertHeader('Cache-Control', 'no-store, private');
        $this->assertSame([], $response->headers->getCookies());
        $this->assertGuest();
        $recipient = $this->user->newsletterRecipients()->sole();
        $this->assertSame(['a@example.com', NewsletterRecipient::PENDING, 'signup', 'overview'], [$recipient->email, $recipient->status, $recipient->source, $recipient->consent_source]);
        Mail::assertQueued(NewsletterConfirmationMail::class, fn ($mail) => $mail->hasTo('a@example.com'));
    }

    public function test_the_whole_funnel(): void
    {
        $this->post_(['email' => 'visitor@example.com']);
        $url = null;
        Mail::assertQueued(NewsletterConfirmationMail::class, function ($mail) use (&$url) {
            $url = $mail->url;
            return true;
        });

        $this->postJson(substr((string) $url, strlen('https://news.example')))->assertOk();

        $this->assertSame(NewsletterRecipient::CONFIRMED, $this->user->newsletterRecipients()->sole()->status);
        $this->assertSame(1, User::query()->count());
    }

    public function test_the_source_of_an_edition_teaser(): void
    {
        $this->get($this->page . '?from=edition_3')->assertOk()->assertSee('name="source" value="edition_3"', false);
        $this->get($this->page . '?from=%22%3E%3Cscript%3E')->assertOk()->assertSee('name="source" value="overview"', false);

        $this->post_(['source' => 'edition_3'])->assertOk();
        $this->assertSame('edition_3', $this->user->newsletterRecipients()->sole()->consent_source);
        $this->user->newsletterRecipients()->delete();
        $this->post_(['source' => '"><script>'])->assertOk();
        $this->assertSame('overview', $this->user->newsletterRecipients()->sole()->consent_source);
    }

    public function test_an_invalid_address_keeps_the_typed_text_and_is_escaped(): void
    {
        $response = $this->post_(['email' => '"><script>alert(1)</script>'])->assertStatus(422);

        $response->assertSee('Please enter a valid email address.');
        $response->assertSee('value="&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;"', false);
        $response->assertDontSee('<script>alert(1)', false);
        $this->assertNothingStored();
    }

    public function test_an_invalid_address_keeps_the_plain_text(): void
    {
        $this->post_(['email' => 'not-an-address'])->assertStatus(422)->assertSee('value="not-an-address"', false);
    }

    public function test_the_honeypot(): void
    {
        $this->post_(['website' => 'http://spam.example'])->assertOk()->assertSee('Please check your inbox to confirm your subscription.');

        $this->assertNothingStored();
    }

    public function test_a_form_posted_too_fast(): void
    {
        $token = $this->token();
        Carbon::setTestNow(now()->addSecond());

        $this->post($this->page, ['email' => 'a@example.com', 'token' => $token, 'source' => 'overview'])->assertOk()->assertSee('Please check your inbox');

        $this->assertNothingStored();
    }

    public function test_an_expired_or_foreign_or_missing_token(): void
    {
        $other = User::factory()->create();
        NewsletterProfile::save($other, 'Other News', '', true);
        $old = $this->token();
        Carbon::setTestNow(now()->addDay()->addSecond());

        $this->post($this->page, ['email' => 'a@example.com', 'token' => $old])->assertStatus(422)->assertSee('This form has expired, please try again.')->assertSee('value="a@example.com"', false);
        $this->post($this->page, ['email' => 'a@example.com', 'token' => $this->token($other)])->assertStatus(422);
        $this->post($this->page, ['email' => 'a@example.com'])->assertStatus(422);
        $this->post($this->page, ['email' => 'a@example.com', 'token' => 'garbage'])->assertStatus(422);
        $tampered = $this->token();
        $this->post($this->page, ['email' => 'a@example.com', 'token' => substr($tampered, 0, -1) . ($tampered[-1] === 'a' ? 'b' : 'a')])->assertStatus(422);

        $this->assertNothingStored();
    }

    public function test_the_page_off_or_unknown_is_not_found_and_stores_nothing(): void
    {
        NewsletterProfile::save($this->user, 'Running On Clouds', '', false);

        $this->post_()->assertNotFound();
        $this->post('/newsletter/aaaaaaaaaaaa/anything', ['email' => 'a@example.com'])->assertNotFound();

        $this->assertNothingStored();
    }

    public function test_the_name_in_the_address_is_not_checked_on_a_post(): void
    {
        $this->post_([], $this->archive($this->user, null, 'old-name'))->assertOk()->assertSee('Please check your inbox');
    }

    public function test_limits_have_a_message(): void
    {
        config(['newsletter.max_recipients' => 1]);
        $this->user->newsletterRecipients()->create(['email' => 'one@example.com', 'status' => NewsletterRecipient::CONFIRMED]);

        $this->post_()->assertStatus(422)->assertSee("This newsletter can't accept sign-ups right now.");

        $this->assertSame(1, NewsletterRecipient::query()->count());
        Mail::assertNothingQueued();
    }

    public function test_the_sixth_post_in_a_minute_from_one_ip_is_answered_with_the_page_and_429(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->post_(['email' => "n{$i}@example.com"])->assertOk();
        }

        $response = $this->post_(['email' => 'n6@example.com'])->assertStatus(429);

        $response->assertSee('Too many attempts, please try again later.');
        $response->assertSee('value="n6@example.com"', false);
        $response->assertSee('Running On Clouds');
        $response->assertHeader('Cache-Control', 'no-store, private');
        $this->assertSame(5, NewsletterRecipient::query()->count());

        // Another IP is not affected; the same IP is limited on every newsletter, so one victim can't be mailed from many
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->post_(['email' => 'other-ip@example.com'])->assertOk();
        $other = User::factory()->create(['email_verified_at' => now()]);
        NewsletterProfile::save($other, 'Other News', '', true);
        $token = $this->token($other);
        Carbon::setTestNow(now()->addSeconds(5));
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])->post($this->archive($other), ['email' => 'x@example.com', 'token' => $token, 'source' => 'overview'])->assertStatus(429);
        $this->assertSame(0, $other->newsletterRecipients()->count());
    }

    public function test_the_per_newsletter_limit_does_not_touch_another_newsletter(): void
    {
        config(['newsletter.invites_per_day' => 0, 'newsletter.max_recipients' => 0]);
        for ($i = 1; $i <= 60; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.' . $i])->post_(['email' => "n{$i}@example.com"])->assertOk();
        }

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.200'])->post_(['email' => 'late@example.com'])->assertStatus(429)->assertSee('Too many attempts, please try again later.');

        $other = User::factory()->create(['email_verified_at' => now()]);
        NewsletterProfile::save($other, 'Other News', '', true);
        $token = $this->token($other);
        Carbon::setTestNow(now()->addSeconds(5));
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.201'])->post($this->archive($other), ['email' => 'x@example.com', 'token' => $token, 'source' => 'overview'])->assertOk();
    }
}
