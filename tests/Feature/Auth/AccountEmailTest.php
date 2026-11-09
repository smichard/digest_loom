<?php

namespace Tests\Feature\Auth;

use App\Http\Controllers\AccountEmailController;
use App\Mail\ConfirmEmailChange;
use App\Mail\EmailChanged;
use App\Models\AccountToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class AccountEmailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['mail.configured' => true, 'app.url' => 'https://digest.example']);
        Mail::fake();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * Enter the address in the Account menu and return the token of the confirmation link that was queued.
     */
    protected function requestChange(string $email): string
    {
        $this->putJson('/settings/account/email', ['email' => $email])->assertOk();

        $token = null;
        Mail::assertQueued(ConfirmEmailChange::class, function (ConfirmEmailChange $mail) use (&$token) {
            $token = $mail->token;
            return true;
        });
        $this->assertIsString($token);

        return $token;
    }

    public function test_local_account_adds_an_address_and_confirms_it(): void
    {
        $user = $this->actingAsUser(User::factory()->create(['name' => 'admin', 'email' => null]));

        $response = $this->putJson('/settings/account/email', ['email' => ' Admin@Example.com '])->assertOk();

        $response->assertJson(['message' => 'We sent a confirmation link to admin@example.com. Your email changes once you open it.']);
        $token = null;
        Mail::assertQueued(ConfirmEmailChange::class, function (ConfirmEmailChange $mail) use (&$token) {
            $token = $mail->token;
            return $mail->hasTo('admin@example.com') && $mail->email === 'admin@example.com';
        });
        $this->assertNull($user->refresh()->email);

        $this->postJson("/settings/account/email/{$token}")->assertOk()->assertJson(['redirect' => url('settings/account')]);

        $user->refresh();
        $this->assertEquals('admin@example.com', $user->email);
        $this->assertNotNull($user->email_verified_at);
        $this->assertEquals(User::LOCAL, $user->auth_provider);
        // There was no verified address to tell
        Mail::assertNotQueued(EmailChanged::class);
    }

    public function test_the_link_is_valid_for_24_hours(): void
    {
        $this->actingAsUser(User::factory()->create(['email' => null]));
        Carbon::setTestNow('2026-11-01 12:00:00');
        $token = $this->requestChange('admin@example.com');

        Carbon::setTestNow('2026-11-02 11:59:00');
        $this->get("/settings/account/email/{$token}")->assertInertia(fn (Assert $page) => $page->where('error', null));

        Carbon::setTestNow('2026-11-02 12:01:00');
        $this->get("/settings/account/email/{$token}")->assertInertia(fn (Assert $page) => $page
            ->component('EmailLink')->where('purpose', 'email_change')
            ->where('email', null)
            ->where('error', AccountEmailController::EXPIRED));
        $this->postJson("/settings/account/email/{$token}")->assertStatus(410)->assertJson(['message' => AccountEmailController::EXPIRED]);
    }

    public function test_an_unconfirmed_address_changes_nothing(): void
    {
        $user = $this->actingAsUser(User::factory()->create(['email' => 'old@example.com', 'email_verified_at' => now()]));

        $this->requestChange('new@example.com');

        $this->assertEquals('old@example.com', $user->refresh()->email);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_opening_the_link_shows_the_address_without_using_it_up(): void
    {
        $user = $this->actingAsUser(User::factory()->create(['email' => null]));
        $token = $this->requestChange('admin@example.com');

        $this->get("/settings/account/email/{$token}")->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('EmailLink')->where('purpose', 'email_change')
            ->where('email', 'admin@example.com')
            ->where('error', null)
            ->where('action', "settings/account/email/{$token}"));
        $this->get("/settings/account/email/{$token}")->assertInertia(fn (Assert $page) => $page->where('error', null));

        $this->assertNull($user->refresh()->email);
        $this->assertNotNull(AccountToken::findUsable(AccountToken::EMAIL_CHANGE, $token));
    }

    public function test_the_link_works_once(): void
    {
        $this->actingAsUser(User::factory()->create(['email' => null]));
        $token = $this->requestChange('admin@example.com');

        $this->postJson("/settings/account/email/{$token}")->assertOk();

        $this->postJson("/settings/account/email/{$token}")->assertStatus(410);
    }

    public function test_a_newer_request_replaces_the_earlier_link(): void
    {
        $user = $this->actingAsUser(User::factory()->create(['email' => null]));
        $first = $this->requestChange('typo@exmaple.com');
        Mail::fake();
        $second = $this->requestChange('admin@example.com');

        $this->postJson("/settings/account/email/{$first}")->assertStatus(410);
        $this->postJson("/settings/account/email/{$second}")->assertOk();

        $this->assertEquals('admin@example.com', $user->refresh()->email);
    }

    public function test_link_opened_by_another_account_changes_nothing(): void
    {
        $owner = $this->actingAsUser(User::factory()->create(['email' => null]));
        $token = $this->requestChange('admin@example.com');
        $other = $this->actingAsUser(User::factory()->create(['email' => 'other@example.com']));

        $this->get("/settings/account/email/{$token}")->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('email', null)
            ->where('error', AccountEmailController::OTHER_ACCOUNT));
        $this->postJson("/settings/account/email/{$token}")->assertForbidden()->assertJson(['message' => AccountEmailController::OTHER_ACCOUNT]);

        $this->assertEquals('other@example.com', $other->refresh()->email);
        $this->assertNull($owner->refresh()->email);
        // The owner can still confirm it
        $this->actingAs($owner)->postJson("/settings/account/email/{$token}")->assertOk();
        $this->assertEquals('admin@example.com', $owner->refresh()->email);
    }

    public function test_email_account_moves_its_sign_in_address(): void
    {
        $gina = $this->actingAsUser(User::factory()->email()->create(['email' => 'gina@old.example', 'auth_subject' => 'gina@old.example']));
        $token = $this->requestChange('gina@new.example');

        $this->postJson("/settings/account/email/{$token}")->assertOk();

        $gina->refresh();
        $this->assertEquals('gina@new.example', $gina->email);
        $this->assertEquals('gina@new.example', $gina->auth_subject);
        $this->assertSame($gina->id, User::query()->where('auth_provider', User::EMAIL)->where('auth_subject', 'gina@new.example')->sole()->id);
        $this->assertFalse(User::query()->where('auth_provider', User::EMAIL)->where('auth_subject', 'gina@old.example')->exists());
    }

    public function test_address_of_another_email_account_is_refused(): void
    {
        User::factory()->email()->create(['email' => 'taken@example.com', 'auth_subject' => 'taken@example.com']);
        $user = $this->actingAsUser(User::factory()->email()->create(['email' => 'mine@example.com', 'auth_subject' => 'mine@example.com']));
        $token = $this->requestChange('taken@example.com');

        $this->postJson("/settings/account/email/{$token}")->assertStatus(409)->assertJson(['message' => 'This address is already used by another account.']);

        $user->refresh();
        $this->assertEquals('mine@example.com', $user->email);
        $this->assertEquals('mine@example.com', $user->auth_subject);
        Mail::assertNotQueued(EmailChanged::class);
    }

    public function test_old_verified_address_is_told_about_the_change(): void
    {
        $this->actingAsUser(User::factory()->email()->create(['email' => 'hal@old.example']));
        $token = $this->requestChange('hal@new.example');

        $this->postJson("/settings/account/email/{$token}")->assertOk();

        Mail::assertQueued(EmailChanged::class, fn (EmailChanged $mail) => $mail->hasTo('hal@old.example') && $mail->newEmail === 'hal@new.example');
    }

    public function test_old_unverified_address_gets_no_notice(): void
    {
        $this->actingAsUser(User::factory()->create(['email' => 'unverified@example.com', 'email_verified_at' => null]));
        $token = $this->requestChange('admin@example.com');

        $this->postJson("/settings/account/email/{$token}")->assertOk();

        Mail::assertNotQueued(EmailChanged::class);
    }

    public function test_oidc_accounts_cannot_change_their_email(): void
    {
        config(['rss_auth.oidc.button_label' => 'Sign in with Authelia']);
        $user = $this->actingAsUser(User::factory()->oidc()->create(['email' => 'frank@example.com']));

        $this->putJson('/settings/account/email', ['email' => 'frank@new.example'])->assertForbidden();

        Mail::assertNothingQueued();
        $this->assertEquals('frank@example.com', $user->refresh()->email);
        $this->assertEquals(0, AccountToken::query()->count());
    }

    public function test_not_available_without_mail(): void
    {
        config(['mail.configured' => false]);
        $this->actingAsUser();

        $this->putJson('/settings/account/email', ['email' => 'admin@example.com'])->assertNotFound();

        Mail::assertNothingQueued();
        $this->get('/settings/account')->assertInertia(fn (Assert $page) => $page->where('account.email_editable', false));
    }

    public function test_invalid_address_is_refused(): void
    {
        $this->actingAsUser();

        $this->putJson('/settings/account/email', ['email' => 'not-an-address'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'Enter a valid email address.']);

        Mail::assertNothingQueued();
    }

    public function test_confirmation_page_needs_a_session(): void
    {
        $this->get('/settings/account/email/some-token')->assertRedirect(url('login'));
        $this->postJson('/settings/account/email/some-token')->assertUnauthorized();
        $this->putJson('/settings/account/email', ['email' => 'admin@example.com'])->assertUnauthorized();
    }

    public function test_account_menu_shows_the_contact_email(): void
    {
        $this->actingAsUser(User::factory()->email()->create(['email' => 'dana@example.org']));

        $this->get('/settings/account')->assertInertia(fn (Assert $page) => $page
            ->where('account.method', 'Email link')
            ->where('account.email', 'dana@example.org')
            ->where('account.email_verified', true)
            ->where('account.email_editable', true)
            ->where('account.email_managed_by', null));
    }

    public function test_local_account_without_verified_email(): void
    {
        $this->actingAsUser(User::factory()->create(['email' => 'admin@example.com', 'email_verified_at' => null]));

        $this->get('/settings/account')->assertInertia(fn (Assert $page) => $page
            ->where('account.method', 'Local account')
            ->where('account.email', 'admin@example.com')
            ->where('account.email_verified', false)
            ->where('account.email_editable', true));
    }

    public function test_oidc_email_is_read_only_and_managed_by_the_provider(): void
    {
        config(['rss_auth.oidc.button_label' => 'Sign in with Authelia']);
        $this->actingAsUser(User::factory()->oidc()->create(['email' => 'frank@example.com', 'email_verified_at' => now()]));

        $this->get('/settings/account')->assertInertia(fn (Assert $page) => $page
            ->where('account.email', 'frank@example.com')
            ->where('account.email_verified', true)
            ->where('account.email_editable', false)
            ->where('account.email_managed_by', 'Sign in with Authelia'));
    }
}
