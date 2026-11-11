<?php

namespace Tests\Feature\Newsletter;

use App\Http\Controllers\NewsletterLinkController;
use App\Mail\NewsletterConfirmationMail;
use App\Models\NewsletterRecipient;
use App\Models\NewsletterSuppression;
use App\Models\User;
use App\Newsletter\NewsletterProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class NewsletterRecipientsTest extends TestCase
{
    use NewsletterHelpers;
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableNewsletters();
        Mail::fake();
        $this->user = $this->actingAsUser(User::factory()->create(['name' => 'Curator']));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function addAddresses(string $addresses): TestResponse
    {
        return $this->postJson('/settings/newsletter/recipients', ['addresses' => $addresses])->assertOk();
    }

    /**
     * The confirmation link of the last mail to the address, as a path on the test host.
     */
    protected function confirmationPath(string $email): string
    {
        $url = null;
        Mail::assertQueued(NewsletterConfirmationMail::class, function (NewsletterConfirmationMail $mail) use ($email, &$url) {
            if ($mail->hasTo($email)) {
                $url = $mail->url;
            }
            return true;
        });

        return substr((string) $url, strlen('https://news.example'));
    }

    protected function statusOf(string $email): ?string
    {
        return $this->user->newsletterRecipients()->where('email', $email)->value('status');
    }

    public function test_add_recipients(): void
    {
        NewsletterProfile::save($this->user, 'Links Weekly', '', false);

        $results = $this->addAddresses("A@Example.com\nb@example.com, not-an-address")->json('results');

        $this->assertSame(['invited', 'invited', 'invalid'], array_column($results, 'result'));
        $this->assertSame(NewsletterRecipient::PENDING, $this->statusOf('a@example.com'));
        $this->assertSame(NewsletterRecipient::PENDING, $this->statusOf('b@example.com'));
        $this->assertSame(2, $this->user->newsletterRecipients()->count());
        Mail::assertQueued(NewsletterConfirmationMail::class, 2);
        Mail::assertQueued(NewsletterConfirmationMail::class, fn (NewsletterConfirmationMail $mail) => $mail->hasTo('a@example.com')
            && $mail->sender === 'Curator' && $mail->title === 'Links Weekly'
            && preg_match('#^https://news\.example/newsletter/confirm/[0-9a-f]{64}$#', $mail->url) === 1);
    }

    public function test_confirmation_before_a_name(): void
    {
        $this->template($this->user, ['name' => 'Weekly']);

        $this->addAddresses('a@example.com');

        Mail::assertQueued(NewsletterConfirmationMail::class, fn (NewsletterConfirmationMail $mail) => $mail->title === 'Newsletter'
            && $mail->newsletterAddress === null && $mail->envelope()->from === null);
    }

    public function test_confirmation_mail_names_the_user_and_title(): void
    {
        $mail = new NewsletterConfirmationMail('Curator', 'Links Weekly', 'https://news.example/newsletter/confirm/abc', 7);

        $mail->assertSeeInHtml('Curator');
        $mail->assertSeeInHtml('Links Weekly');
        $mail->assertSeeInText('https://news.example/newsletter/confirm/abc');
        $this->assertSame('Confirm your subscription to Links Weekly', $mail->envelope()->subject);
    }

    public function test_confirmation_mail_for_a_public_sign_up_names_the_newsletter_and_the_page(): void
    {
        $mail = new NewsletterConfirmationMail('Curator', 'Links <b>Weekly</b>', 'https://news.example/newsletter/confirm/abc', 7, null, 'https://news.example/newsletter/k3x9m2q7wz4a/links-weekly');

        $mail->assertSeeInHtml('<strong>Links &lt;b&gt;Weekly&lt;/b&gt;</strong>', false);
        $mail->assertSeeInHtml('https://news.example/newsletter/k3x9m2q7wz4a/links-weekly');
        $mail->assertSeeInHtml('Confirm subscription');
        $mail->assertSeeInHtml('https://news.example/newsletter/confirm/abc');
        $mail->assertSeeInText('asked on https://news.example/newsletter/k3x9m2q7wz4a/links-weekly to subscribe this address to the newsletter "Links <b>Weekly</b>"');
        $mail->assertSeeInText('entered on the sign-up form of Links <b>Weekly</b>');
        $mail->assertDontSeeInHtml('added this address');
        $mail->assertDontSeeInHtml('Curator');
    }

    public function test_menu_shows_where_a_recipient_came_from(): void
    {
        $this->user->newsletterRecipients()->create(['email' => 'owner@example.com', 'status' => 'pending']);
        $this->user->newsletterRecipients()->create(['email' => 'visitor@example.com', 'status' => 'pending', 'source' => 'signup', 'consent_source' => 'edition_3', 'consented_at' => '2026-11-12 10:00:00']);

        $this->get('/settings/newsletter')->assertInertia(fn (Assert $page) => $page
            ->where('newsletter_menu.recipients.0.source', 'owner')
            ->where('newsletter_menu.recipients.0.consented_at', null)
            ->where('newsletter_menu.recipients.1.source', 'signup')
            ->where('newsletter_menu.recipients.1.consent_source', 'edition_3')
            ->where('newsletter_menu.recipients.1.consented_at', '2026-11-12T10:00:00+00:00'));
    }

    public function test_confirmation_from_the_newsletter(): void
    {
        config(['newsletter.from_domain' => 'news.example.com']);
        NewsletterProfile::save($this->user, 'Running On Clouds', '', false);

        $this->addAddresses('a@example.com');

        Mail::assertQueued(NewsletterConfirmationMail::class, function (NewsletterConfirmationMail $mail) {
            $mail->assertSeeInHtml('Running On Clouds');
            $envelope = $mail->envelope();

            return $mail->title === 'Running On Clouds'
                && $envelope->subject === 'Confirm your subscription to Running On Clouds'
                && $envelope->from?->address === $this->user->newsletter()->sole()->public_id . '@news.example.com'
                && $envelope->from->name === 'Running On Clouds';
        });
    }

    public function test_already_listed(): void
    {
        $this->addAddresses('a@example.com');

        $results = $this->addAddresses('a@example.com')->json('results');

        $this->assertSame('listed', $results[0]['result']);
        $this->assertSame('Already listed.', $results[0]['message']);
        Mail::assertQueued(NewsletterConfirmationMail::class, 1);
    }

    public function test_invitation_limit(): void
    {
        config(['newsletter.invites_per_day' => 2]);

        $results = $this->addAddresses("a@example.com\nb@example.com\nc@example.com")->json('results');

        $this->assertSame(['invited', 'invited', 'invite_limit'], array_column($results, 'result'));
        $this->assertSame('You can send at most 2 confirmation mails per day.', $results[2]['message']);
        $this->assertNull($this->statusOf('c@example.com'));
        Mail::assertQueued(NewsletterConfirmationMail::class, 2);
    }

    public function test_recipient_limit(): void
    {
        config(['newsletter.max_recipients' => 2]);
        $this->recipient($this->user, 'x@example.com');
        $this->recipient($this->user, 'y@example.com', NewsletterRecipient::PENDING);
        // Unsubscribed ones don't count
        $this->recipient($this->user, 'z@example.com', NewsletterRecipient::UNSUBSCRIBED);

        $results = $this->addAddresses('a@example.com')->json('results');

        $this->assertSame('recipient_limit', $results[0]['result']);
        $this->assertSame('Your newsletter can have at most 2 recipients.', $results[0]['message']);
        Mail::assertNothingQueued();
    }

    public function test_remove_and_re_add(): void
    {
        $recipient = $this->recipient($this->user, 'a@example.com');
        $this->post(substr(NewsletterLinkController::unsubscribeUrl($recipient), strlen('https://news.example')))->assertOk();
        $this->deleteJson("/settings/newsletter/recipients/{$recipient->id}")->assertNoContent();

        $results = $this->addAddresses('A@example.com')->json('results');

        $this->assertSame('suppressed', $results[0]['result']);
        $this->assertStringContainsString("can't be invited again", $results[0]['message']);
        $this->assertSame(NewsletterRecipient::UNSUBSCRIBED, $this->statusOf('a@example.com'));
        Mail::assertNothingQueued();
    }

    public function test_suppression_is_per_user_and_hashed(): void
    {
        $recipient = $this->recipient($this->user, 'a@example.com');
        $this->post(substr(NewsletterLinkController::unsubscribeUrl($recipient), strlen('https://news.example')))->assertOk();

        $this->assertSame(NewsletterSuppression::hash('a@example.com'), NewsletterSuppression::query()->sole()->email_hash);
        $this->assertStringNotContainsString('example', NewsletterSuppression::query()->sole()->email_hash);

        $this->actingAs(User::factory()->create());
        $this->assertSame('invited', $this->addAddresses('a@example.com')->json('results.0.result'));
    }

    public function test_confirm(): void
    {
        $this->addAddresses('a@example.com');
        $path = $this->confirmationPath('a@example.com');
        auth()->logout();

        $this->get($path)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('EmailLink')
            ->where('purpose', 'newsletter_confirm')
            ->where('email', 'a@example.com')
            ->where('error', null));
        $this->postJson($path)->assertOk()->assertJsonPath('message', NewsletterLinkController::CONFIRMED);

        $recipient = $this->user->newsletterRecipients()->sole();
        $this->assertSame(NewsletterRecipient::CONFIRMED, $recipient->status);
        $this->assertNotNull($recipient->confirmed_at);
        // Single-use
        $this->postJson($path)->assertStatus(410);
        $this->get($path)->assertInertia(fn (Assert $page) => $page->where('error', NewsletterLinkController::EXPIRED));
    }

    public function test_link_scanner(): void
    {
        $this->addAddresses('a@example.com');
        $path = $this->confirmationPath('a@example.com');

        $this->get($path)->assertOk();
        $this->get($path)->assertOk();

        $this->assertSame(NewsletterRecipient::PENDING, $this->statusOf('a@example.com'));
    }

    public function test_expired_link(): void
    {
        $this->addAddresses('a@example.com');
        $path = $this->confirmationPath('a@example.com');
        Carbon::setTestNow(now()->addDays(8));

        $this->get($path)->assertOk()->assertInertia(fn (Assert $page) => $page->where('action', null)->where('error', NewsletterLinkController::EXPIRED));
        $this->postJson($path)->assertStatus(410);

        $this->assertSame(NewsletterRecipient::PENDING, $this->statusOf('a@example.com'));
    }

    public function test_resend_too_soon(): void
    {
        $this->addAddresses('a@example.com');
        $recipient = $this->user->newsletterRecipients()->sole();
        Carbon::setTestNow(now()->addHours(25));

        $this->postJson("/settings/newsletter/recipients/{$recipient->id}/resend")->assertNoContent();
        Carbon::setTestNow(now()->addMinutes(30));
        $this->postJson("/settings/newsletter/recipients/{$recipient->id}/resend")
            ->assertUnprocessable()
            ->assertJsonPath('errors.recipient.0', fn (string $message) => str_starts_with($message, 'You can resend the confirmation at '));

        Mail::assertQueued(NewsletterConfirmationMail::class, 2);
    }

    public function test_resend_replaces_the_link(): void
    {
        $this->addAddresses('a@example.com');
        $first = $this->confirmationPath('a@example.com');
        Carbon::setTestNow(now()->addHours(25));
        $recipient = $this->user->newsletterRecipients()->sole();

        $this->postJson("/settings/newsletter/recipients/{$recipient->id}/resend")->assertNoContent();

        $this->postJson($first)->assertStatus(410);
    }

    public function test_remove_a_confirmed_recipient(): void
    {
        $recipient = $this->recipient($this->user, 'a@example.com');

        $this->deleteJson("/settings/newsletter/recipients/{$recipient->id}")->assertNoContent();

        $this->assertSame(0, $this->user->newsletterRecipients()->count());
        $this->get('/settings/newsletter')->assertInertia(fn (Assert $page) => $page->where('newsletter_menu.recipients', []));
    }

    public function test_other_users_recipients_cant_be_changed(): void
    {
        $other = $this->recipient(User::factory()->create(), 'a@example.com', NewsletterRecipient::PENDING);

        $this->deleteJson("/settings/newsletter/recipients/{$other->id}")->assertNotFound();
        $this->postJson("/settings/newsletter/recipients/{$other->id}/resend")->assertNotFound();
        $this->assertNotNull($other->fresh());
    }

    public function test_unsubscribe_from_the_mail(): void
    {
        $recipient = $this->recipient($this->user, 'a@example.com');
        $path = substr(NewsletterLinkController::unsubscribeUrl($recipient), strlen('https://news.example'));
        auth()->logout();

        $this->get($path)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('EmailLink')
            ->where('purpose', 'newsletter_unsubscribe')
            ->where('action', ltrim($path, '/'))
            ->where('error', null));
        $this->assertSame(NewsletterRecipient::CONFIRMED, $recipient->fresh()->status);

        $this->postJson($path)->assertOk()->assertJsonPath('message', NewsletterLinkController::UNSUBSCRIBED);
        $this->assertSame(NewsletterRecipient::UNSUBSCRIBED, $recipient->fresh()->status);
        $this->assertNotNull($recipient->fresh()->unsubscribed_at);
    }

    public function test_mail_client_one_click(): void
    {
        $recipient = $this->recipient($this->user, 'a@example.com');
        $other = $this->recipient($this->user, 'b@example.com');
        auth()->logout();

        // A mail client's POST: no session, no CSRF token, form-encoded body
        $this->call('POST', substr(NewsletterLinkController::unsubscribeUrl($recipient), strlen('https://news.example')), ['List-Unsubscribe' => 'One-Click'])->assertOk();

        $this->assertSame(NewsletterRecipient::UNSUBSCRIBED, $recipient->fresh()->status);
        $this->assertSame(NewsletterRecipient::CONFIRMED, $other->fresh()->status);
    }

    public function test_tampered_link(): void
    {
        $recipient = $this->recipient($this->user, 'a@example.com');
        $other = $this->recipient($this->user, 'b@example.com');
        $tampered = str_replace("/newsletter/unsubscribe/{$recipient->id}?", "/newsletter/unsubscribe/{$other->id}?", substr(NewsletterLinkController::unsubscribeUrl($recipient), strlen('https://news.example')));

        $this->get($tampered)->assertOk()->assertInertia(fn (Assert $page) => $page->where('action', null)->where('error', NewsletterLinkController::INVALID));
        $this->postJson($tampered)->assertForbidden();

        $this->assertSame(NewsletterRecipient::CONFIRMED, $recipient->fresh()->status);
        $this->assertSame(NewsletterRecipient::CONFIRMED, $other->fresh()->status);
    }

    public function test_menu_lists_only_own_recipients(): void
    {
        $this->recipient(User::factory()->create(), 'theirs@example.com');
        $this->recipient($this->user, 'mine@example.com', NewsletterRecipient::PENDING);

        $this->get('/settings/newsletter')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->has('newsletter_menu.recipients', 1)
            ->where('newsletter_menu.recipients.0.email', 'mine@example.com')
            ->where('newsletter_menu.recipients.0.status', 'pending'));
    }
}
