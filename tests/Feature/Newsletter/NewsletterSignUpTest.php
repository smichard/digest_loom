<?php

namespace Tests\Feature\Newsletter;

use App\Mail\NewsletterConfirmationMail;
use App\Models\NewsletterRecipient;
use App\Models\NewsletterSuppression;
use App\Models\User;
use App\Newsletter\NewsletterProfile;
use App\Newsletter\NewsletterRecipients;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

final class NewsletterSignUpTest extends TestCase
{
    use NewsletterHelpers;
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableNewsletters();
        Mail::fake();
        $this->user = User::factory()->create(['name' => 'Curator']);
        NewsletterProfile::save($this->user, 'Running On Clouds', '', true);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function signUp(string $email, string $source = 'overview'): string
    {
        return app(NewsletterRecipients::class)->signUp($this->user->newsletter()->sole(), $email, $source);
    }

    protected function row(string $email): ?NewsletterRecipient
    {
        return $this->user->newsletterRecipients()->where('email', $email)->first();
    }

    public function test_a_new_address_is_pending_with_its_consent_record(): void
    {
        Carbon::setTestNow('2026-11-12 10:00:00');

        $this->assertSame(NewsletterRecipients::SIGNED_UP, $this->signUp(' A@Example.COM ', 'edition_3'));

        $row = $this->row('a@example.com');
        $this->assertSame(NewsletterRecipient::PENDING, $row->status);
        $this->assertSame('signup', $row->source);
        $this->assertSame('edition_3', $row->consent_source);
        $this->assertSame('2026-11-12 10:00:00', $row->consented_at->toDateTimeString());
        Mail::assertQueued(NewsletterConfirmationMail::class, fn ($mail) => $mail->hasTo('a@example.com') && $mail->signupPage === 'https://news.example' . $this->archive($this->user, 3));
        $this->assertSame(0, User::query()->where('email', 'a@example.com')->count());
    }

    public function test_the_overview_is_the_page_of_an_overview_sign_up(): void
    {
        $this->signUp('a@example.com');

        Mail::assertQueued(NewsletterConfirmationMail::class, fn ($mail) => $mail->signupPage === 'https://news.example' . $this->archive($this->user));
    }

    public function test_invalid_addresses(): void
    {
        foreach (['', 'not-an-address', 'a@', str_repeat('a', 250) . '@example.com'] as $email) {
            $this->assertSame(NewsletterRecipients::INVALID, $this->signUp($email));
        }

        $this->assertSame(0, NewsletterRecipient::query()->count());
        Mail::assertNothingQueued();
    }

    public function test_a_confirmed_address_gets_the_same_answer_and_no_mail(): void
    {
        $this->user->newsletterRecipients()->create(['email' => 'a@example.com', 'status' => NewsletterRecipient::CONFIRMED, 'confirmed_at' => now()]);

        $this->assertSame(NewsletterRecipients::SIGNED_UP, $this->signUp('a@example.com'));

        $this->assertSame(1, $this->user->newsletterRecipients()->count());
        $this->assertSame('owner', $this->row('a@example.com')->source);
        Mail::assertNothingQueued();
    }

    public function test_a_pending_address_is_mailed_once_per_24_hours(): void
    {
        Carbon::setTestNow('2026-11-12 10:00:00');
        $this->signUp('a@example.com');
        $this->signUp('a@example.com');
        Carbon::setTestNow('2026-11-13 09:59:00');
        $this->assertSame(NewsletterRecipients::SIGNED_UP, $this->signUp('a@example.com'));
        Mail::assertQueued(NewsletterConfirmationMail::class, 1);

        Carbon::setTestNow('2026-11-13 10:01:00');
        $this->assertSame(NewsletterRecipients::SIGNED_UP, $this->signUp('a@example.com'));

        Mail::assertQueued(NewsletterConfirmationMail::class, 2);
        $this->assertSame(1, $this->user->newsletterRecipients()->count());
    }

    public function test_an_address_the_owner_invited_keeps_its_owner_source(): void
    {
        $this->user->newsletterRecipients()->create(['email' => 'a@example.com', 'status' => NewsletterRecipient::PENDING, 'last_invited_at' => now()->subDays(2)]);

        $this->signUp('a@example.com');

        $this->assertSame('owner', $this->row('a@example.com')->source);
        Mail::assertQueued(NewsletterConfirmationMail::class, 1);
    }

    public function test_an_unsubscribed_address_is_mailed_but_stays_suppressed_until_it_confirms(): void
    {
        $recipient = $this->user->newsletterRecipients()->create(['email' => 'a@example.com', 'status' => NewsletterRecipient::UNSUBSCRIBED, 'unsubscribed_at' => now()]);
        NewsletterSuppression::query()->create(['user_id' => $this->user->id, 'email_hash' => NewsletterSuppression::hash('a@example.com')]);

        $this->assertSame(NewsletterRecipients::SIGNED_UP, $this->signUp('a@example.com'));

        $this->assertSame(NewsletterRecipient::UNSUBSCRIBED, $recipient->fresh()->status);
        $this->assertSame('signup', $recipient->fresh()->source);
        $this->assertSame(1, NewsletterSuppression::query()->count());
        Mail::assertQueued(NewsletterConfirmationMail::class, 1);
    }

    public function test_confirming_lifts_the_suppression(): void
    {
        $this->user->newsletterRecipients()->create(['email' => 'a@example.com', 'status' => NewsletterRecipient::UNSUBSCRIBED, 'unsubscribed_at' => now()]);
        NewsletterSuppression::query()->create(['user_id' => $this->user->id, 'email_hash' => NewsletterSuppression::hash('a@example.com')]);
        $this->signUp('a@example.com');
        $url = null;
        Mail::assertQueued(NewsletterConfirmationMail::class, function ($mail) use (&$url) {
            $url = $mail->url;
            return true;
        });
        $path = substr((string) $url, strlen('https://news.example'));

        $this->postJson($path)->assertOk();

        $row = $this->row('a@example.com');
        $this->assertSame(NewsletterRecipient::CONFIRMED, $row->status);
        $this->assertNull($row->unsubscribed_at);
        $this->assertSame(0, NewsletterSuppression::query()->count());
        $this->postJson($path)->assertStatus(410);
    }

    public function test_a_suppressed_address_without_a_row_gets_one_that_stays_unsubscribed(): void
    {
        NewsletterSuppression::query()->create(['user_id' => $this->user->id, 'email_hash' => NewsletterSuppression::hash('a@example.com')]);

        $this->signUp('a@example.com');

        $this->assertSame(NewsletterRecipient::UNSUBSCRIBED, $this->row('a@example.com')->status);
        Mail::assertQueued(NewsletterConfirmationMail::class, 1);
    }

    public function test_an_owner_cannot_reinvite_the_unsubscribed_address_still(): void
    {
        $this->signUp('a@example.com');
        $recipient = $this->row('a@example.com');
        $recipient->update(['status' => NewsletterRecipient::UNSUBSCRIBED, 'token_hash' => null, 'token_expires_at' => null]);

        $result = app(NewsletterRecipients::class)->add($this->user, 'a@example.com');

        $this->assertSame(NewsletterRecipients::SUPPRESSED, $result[0]['result']);
    }

    public function test_the_recipient_limit(): void
    {
        config(['newsletter.max_recipients' => 2]);
        $this->user->newsletterRecipients()->create(['email' => 'one@example.com', 'status' => NewsletterRecipient::CONFIRMED]);
        $this->user->newsletterRecipients()->create(['email' => 'two@example.com', 'status' => NewsletterRecipient::PENDING]);

        $this->assertSame(NewsletterRecipients::RECIPIENT_LIMIT, $this->signUp('new@example.com'));
        // Existing addresses are answered as ever
        $this->assertSame(NewsletterRecipients::SIGNED_UP, $this->signUp('one@example.com'));

        $this->assertNull($this->row('new@example.com'));
        Mail::assertNothingQueued();
    }

    public function test_the_daily_invitation_limit(): void
    {
        config(['newsletter.invites_per_day' => 2]);
        RateLimiter::clear('newsletter-invite:' . $this->user->id);

        $this->assertSame(NewsletterRecipients::SIGNED_UP, $this->signUp('a@example.com'));
        $this->assertSame(NewsletterRecipients::SIGNED_UP, $this->signUp('b@example.com'));
        $this->assertSame(NewsletterRecipients::INVITE_LIMIT, $this->signUp('c@example.com'));

        $this->assertNull($this->row('c@example.com'));
        Mail::assertQueued(NewsletterConfirmationMail::class, 2);
    }
}
