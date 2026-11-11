<?php

namespace Tests\Feature\Billing;

use App\Http\Controllers\NewsletterLinkController;
use App\Jobs\SendNewsletterMessageJob;
use App\Models\NewsletterRecipient;
use App\Models\Subscription;
use App\Models\User;
use App\Newsletter\Newsletter;
use App\Newsletter\NewsletterProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Feature\Newsletter\NewsletterHelpers;
use Tests\InteractsWithBilling;
use Tests\TestCase;

/**
 * Newsletters on a plan without them: hidden, refused and kept, while recipients' links and started sends still work.
 */
final class NewsletterGateTest extends TestCase
{
    use InteractsWithBilling;
    use NewsletterHelpers;
    use RefreshDatabase;

    protected const string NOTE = 'The newsletter is part of Publisher.';

    protected User $user;

    protected Subscription $subscription;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableBilling();
        $this->enableNewsletters();
        $this->user = $this->actingAsUser(User::factory()->create(['email' => 'curator@example.org', 'email_verified_at' => now()]));
        $this->subscription = $this->subscribe($this->user, 'premium');
        $this->template($this->user);
        NewsletterProfile::save($this->user, 'Links Weekly', '', true);
    }

    /**
     * Back to Pro, keeping the subscription.
     */
    protected function downgrade(): void
    {
        $this->subscription->update(['price_id' => self::PRICES['pro']['monthly']]);
    }

    protected function upgrade(): void
    {
        $this->subscription->update(['price_id' => self::PRICES['premium']['monthly']]);
    }

    /**
     * Send the current edition with one link to the confirmed recipients.
     */
    protected function sendEdition(string $url): void
    {
        $this->sharePost($this->user, $url);
        $this->postJson('/newsletter/items', ['url' => $url])->assertNoContent();
        $edition = Newsletter::current($this->user);
        $this->postJson('/newsletter/send', ['edition_number' => $edition->number])->assertOk();
    }

    /**
     * Every newsletter row of the user, to compare before and after.
     * @return array<string, mixed>
     */
    protected function newsletterData(): array
    {
        return [
            'editions' => $this->user->newsletterEditions()->orderBy('number')->get()->toArray(),
            'recipients' => $this->user->newsletterRecipients()->orderBy('id')->get()->toArray(),
            'templates' => $this->user->newsletterTemplates()->orderBy('id')->get()->toArray(),
        ];
    }

    public function test_publisher_account(): void
    {
        $this->sharePost($this->user, 'https://example.com/a');

        $this->get('/newsletter')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Newsletter')->where('newsletter', true));
        $this->get('/share')->assertInertia(fn (Assert $page) => $page->where('posts.0.newsletter', ['state' => null, 'edition' => null]));
        $this->get('/settings/newsletter')->assertInertia(fn (Assert $page) => $page->where('newsletter_upgrade', null)->whereNot('newsletter_menu', null));
    }

    public function test_pro_account(): void
    {
        $this->downgrade();
        $this->sharePost($this->user, 'https://example.com/a');

        $this->get('/newsletter')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('PlanRequired')
            ->where('message', self::NOTE)
            ->where('newsletter', false));
        $this->get('/starred')->assertInertia(fn (Assert $page) => $page->where('newsletter', false));
        $this->get('/share')->assertInertia(fn (Assert $page) => $page->where('posts.0.newsletter', null));
        $this->get('/settings/newsletter')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('newsletter_menu', null)
            ->where('newsletter_upgrade', self::NOTE));
    }

    public function test_refused_action(): void
    {
        $this->sharePost($this->user, 'https://example.com/a');
        $edition = Newsletter::current($this->user);
        $this->downgrade();
        $before = $this->newsletterData();

        $refusal = ['message' => self::NOTE, 'limit' => 'plan'];
        $this->postJson('/newsletter/items', ['url' => 'https://example.com/a'])->assertUnprocessable()->assertExactJson($refusal);
        $this->putJson('/newsletter', ['number' => $edition->number, 'subject' => 'New', 'free_text' => ''])->assertUnprocessable()->assertExactJson($refusal);
        $this->postJson('/newsletter/send', ['edition_number' => $edition->number])->assertUnprocessable()->assertExactJson($refusal);
        $this->postJson('/settings/newsletter/recipients', ['addresses' => 'new@example.com'])->assertUnprocessable()->assertExactJson($refusal);
        $this->postJson('/settings/newsletter/header-image', ['image' => \Illuminate\Http\UploadedFile::fake()->image('header.jpg', 800, 400)])->assertUnprocessable()->assertExactJson($refusal);
        $this->deleteJson('/settings/newsletter/header-image')->assertUnprocessable()->assertExactJson($refusal);

        $this->assertEquals($before, $this->newsletterData());
    }

    public function test_downgrade_keeps_the_data(): void
    {
        foreach (range(1, 10) as $n) {
            $this->recipient($this->user, "r{$n}@example.com");
        }
        $this->sendEdition('https://example.com/a');
        $this->sendEdition('https://example.com/b');
        $before = $this->newsletterData();

        $this->downgrade();
        $this->get('/newsletter')->assertInertia(fn (Assert $page) => $page->component('PlanRequired'));
        $this->upgrade();

        $this->assertEquals($before, $this->newsletterData());
        $this->get('/newsletter')->assertInertia(fn (Assert $page) => $page->component('Newsletter')->where('past.0.number', 2)->where('past.1.number', 1));
    }

    public function test_unsubscribe_after_a_downgrade(): void
    {
        $recipient = $this->recipient($this->user, 'reader@example.com');
        $this->downgrade();
        auth()->logout();

        $this->post(substr(NewsletterLinkController::unsubscribeUrl($recipient), strlen('https://news.example')))->assertOk();

        $this->assertSame(NewsletterRecipient::UNSUBSCRIBED, $recipient->fresh()?->status);
    }

    public function test_confirmation_after_a_downgrade(): void
    {
        $recipient = $this->recipient($this->user, 'reader@example.com', NewsletterRecipient::PENDING);
        $token = str_repeat('a', 64);
        $recipient->update(['token_hash' => hash('sha256', $token), 'token_expires_at' => now()->addDay()]);
        $this->downgrade();
        auth()->logout();

        $this->postJson("/newsletter/confirm/{$token}")->assertOk();

        $this->assertSame(NewsletterRecipient::CONFIRMED, $recipient->fresh()?->status);
    }

    public function test_a_started_send_finishes_after_a_downgrade(): void
    {
        Queue::fake();
        $this->recipient($this->user, 'a@example.com');
        $this->recipient($this->user, 'b@example.com');
        $this->sendEdition('https://example.com/a');

        $this->downgrade();
        Queue::assertPushed(SendNewsletterMessageJob::class, 2);
        foreach (Queue::pushed(SendNewsletterMessageJob::class) as $job) {
            $job->handle();
        }

        $this->assertCount(2, Mail::mailer('array')->getSymfonyTransport()->messages());
    }

    public function test_archive_on_a_plan_without_newsletters(): void
    {
        $this->recipient($this->user, 'reader@example.com');
        $this->sendEdition('https://example.com/a');
        auth()->logout();
        $this->get($this->archive($this->user))->assertOk();
        $this->get($this->archive($this->user, 1))->assertOk();

        $this->downgrade();
        $this->get($this->archive($this->user))->assertNotFound();
        $this->get($this->archive($this->user, 1))->assertNotFound();

        $this->upgrade();
        $this->get($this->archive($this->user))->assertOk()->assertSee('https://news.example' . $this->archive($this->user, 1));
        $this->get($this->archive($this->user, 1))->assertOk();
    }

    public function test_complimentary_publisher(): void
    {
        $this->subscription->delete();
        $this->user->forceFill(['comp_plan' => 'premium'])->save();

        $this->get('/newsletter')->assertInertia(fn (Assert $page) => $page->component('Newsletter'));
    }

    public function test_self_hosted(): void
    {
        config(['billing.enabled' => false]);
        $this->downgrade();

        $this->get('/newsletter')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Newsletter')->where('newsletter', true));
        $this->get('/settings/newsletter')->assertInertia(fn (Assert $page) => $page->where('newsletter_upgrade', null));
    }
}
