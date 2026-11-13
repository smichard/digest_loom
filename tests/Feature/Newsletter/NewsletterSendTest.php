<?php

namespace Tests\Feature\Newsletter;

use App\Http\Controllers\NewsletterController;
use App\Jobs\SendNewsletterMessageJob;
use App\Models\NewsletterDelivery;
use App\Models\NewsletterEdition;
use App\Models\NewsletterRecipient;
use App\Models\User;
use App\Newsletter\Newsletter;
use App\Newsletter\Newsletters;
use App\Newsletter\NewsletterProfile;
use App\Newsletter\NewsletterRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use RuntimeException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

final class NewsletterSendTest extends TestCase
{
    use NewsletterHelpers;
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableNewsletters();
        config(['mail.from.address' => 'news@installation.example']);
        $this->user = $this->actingAsUser(User::factory()->create(['email' => 'curator@example.org', 'email_verified_at' => now()]));
        $this->template($this->user);
        NewsletterProfile::save($this->user, 'Links Weekly', '', false);
        $this->sharePost($this->user, 'https://example.com/a', ['title' => 'Post A']);
        $this->postJson('/newsletter/items', ['url' => 'https://example.com/a'])->assertNoContent();
    }

    protected function sendEdition(int $number = 1): TestResponse
    {
        return $this->postJson('/newsletter/send', ['edition_number' => $number]);
    }

    /**
     * @return Email[]
     */
    protected function messages(): array
    {
        return array_map(fn (SentMessage $message) => $message->getOriginalMessage(), iterator_to_array(Mail::mailer('array')->getSymfonyTransport()->messages()));
    }

    protected function addressesOf(Email $email): array
    {
        return array_map(fn ($address) => $address->getAddress(), $email->getTo());
    }

    public function test_send(): void
    {
        foreach (['a@example.com', 'b@example.com', 'c@example.com'] as $email) {
            $this->recipient($this->user, $email);
        }
        $this->recipient($this->user, 'p1@example.com', NewsletterRecipient::PENDING);
        $this->recipient($this->user, 'p2@example.com', NewsletterRecipient::PENDING);
        $this->get('/newsletter')->assertInertia(fn (Assert $page) => $page->where('send.recipients', 3));

        $this->sendEdition()->assertOk()->assertJson(['number' => 1, 'recipients' => 3]);

        $messages = $this->messages();
        $this->assertCount(3, $messages);
        $to = array_merge(...array_map(fn (Email $email) => $this->addressesOf($email), $messages));
        sort($to);
        $this->assertSame(['a@example.com', 'b@example.com', 'c@example.com'], $to);

        $edition = $this->user->newsletterEditions()->where('number', 1)->sole();
        $this->assertSame(NewsletterEdition::SENT, $edition->status);
        $this->assertNotNull($edition->sent_at);
        $this->assertSame('Links Weekly', $edition->snapshot['template']['title']);
        $this->assertStringContainsString(NewsletterRenderer::UNSUBSCRIBE, (string) $edition->html);
        $this->assertSame(3, $edition->deliveries()->where('status', NewsletterDelivery::SENT)->whereNull('email')->count());

        $this->get('/newsletter')->assertInertia(fn (Assert $page) => $page
            ->where('edition.number', 2)
            ->where('edition.items', [])
            ->where('past.0.number', 1)
            ->where('past.0.recipients', 3));
    }

    public function test_nothing_to_send(): void
    {
        $this->sendEdition()->assertUnprocessable()->assertJsonPath('errors.edition_number.0', 'You have no confirmed recipient yet.');

        $this->recipient($this->user, 'a@example.com');
        $this->deleteJson('/newsletter/items', ['url' => 'https://example.com/a']);
        $this->sendEdition()->assertUnprocessable()->assertJsonPath('errors.edition_number.0', 'Add at least one link before sending.');

        $this->postJson('/newsletter/items', ['url' => 'https://example.com/a']);
        $this->user->forceFill(['email_verified_at' => null])->save();
        $this->sendEdition()->assertUnprocessable()->assertJsonPath('errors.edition_number.0', 'Add and confirm an email address in Account before sending.');

        $this->get('/newsletter')->assertInertia(fn (Assert $page) => $page->where('send.email_verified', false));
        $this->assertSame(NewsletterEdition::DRAFT, Newsletter::current($this->user)->status);
        $this->assertCount(0, $this->messages());
    }

    public function test_nothing_to_send_without_a_name(): void
    {
        $this->recipient($this->user, 'a@example.com');
        $this->user->newsletter()->delete();

        $this->get('/newsletter')->assertInertia(fn (Assert $page) => $page->where('send.named', false));
        $this->sendEdition()->assertUnprocessable()->assertJsonPath('errors.edition_number.0', NewsletterController::NO_NAME);

        NewsletterProfile::save($this->user, 'Links Weekly', '', false);
        $this->get('/newsletter')->assertInertia(fn (Assert $page) => $page->where('send.named', true));
        $this->sendEdition()->assertOk();
        $this->assertCount(1, $this->messages());
    }

    public function test_double_click(): void
    {
        Queue::fake();
        $this->recipient($this->user, 'a@example.com');

        $this->sendEdition()->assertOk();
        $this->sendEdition()->assertStatus(409)->assertJsonPath('message', NewsletterController::SENT_ALREADY);

        Queue::assertPushed(SendNewsletterMessageJob::class, 1);
        Queue::assertPushedOn('newsletter', SendNewsletterMessageJob::class);
        $this->assertSame(1, NewsletterDelivery::query()->count());
    }

    public function test_headers(): void
    {
        $recipient = $this->recipient($this->user, 'a@example.com');
        $this->recipient($this->user, 'b@example.com');

        $this->sendEdition()->assertOk();

        $message = collect($this->messages())->first(fn (Email $email) => $this->addressesOf($email) === ['a@example.com']);
        $this->assertNotNull($message);
        $this->assertSame(['a@example.com'], $this->addressesOf($message));
        $this->assertSame([], $message->getCc());
        $this->assertSame([], $message->getBcc());
        $this->assertSame('curator@example.org', $message->getReplyTo()[0]->getAddress());
        $this->assertSame('news@installation.example', $message->getFrom()[0]->getAddress());
        $this->assertSame('Links Weekly', $message->getFrom()[0]->getName());
        $this->assertSame('Links Weekly #1', $message->getSubject());
        $this->assertSame('List-Unsubscribe=One-Click', $message->getHeaders()->get('List-Unsubscribe-Post')?->getBodyAsString());

        $header = (string) $message->getHeaders()->get('List-Unsubscribe')?->getBodyAsString();
        $this->assertMatchesRegularExpression('#^<https://news\.example/newsletter/unsubscribe/' . $recipient->id . '\?signature=[0-9a-f]{64}>$#', $header);
        $this->assertStringContainsString(trim($header, '<>'), (string) $message->getHtmlBody());
        $this->assertStringContainsString('Unsubscribe: ' . trim($header, '<>'), (string) $message->getTextBody());
        $this->assertStringNotContainsString('b@example.com', (string) $message->getHtmlBody() . $message->getTextBody());

        // The header's link unsubscribes only a@example.com
        auth()->logout();
        $this->post(substr(trim($header, '<>'), strlen('https://news.example')))->assertOk();
        $this->assertSame(['a@example.com'], $this->user->newsletterRecipients()->where('status', NewsletterRecipient::UNSUBSCRIBED)->pluck('email')->all());
    }

    public function test_the_footer_logo_is_embedded(): void
    {
        $this->recipient($this->user, 'a@example.com');

        $this->sendEdition()->assertOk();

        $message = $this->messages()[0];
        $html = (string) $message->getHtmlBody();
        $this->assertStringContainsString('src="cid:brand-symbol"', $html);
        $this->assertStringNotContainsString(NewsletterRenderer::BRAND_SYMBOL, $html);
        $this->assertCount(1, array_filter($message->getAttachments(), fn ($part) => $part->getPreparedHeaders()->getHeaderBody('Content-Disposition') === 'inline'));
        // No image comes from a server but the link pictures
        $this->assertDoesNotMatchRegularExpression('/\bsrc="https?:/i', $html);
    }

    public function test_newsletter_address(): void
    {
        config(['newsletter.from_domain' => 'news.example.com']);
        NewsletterProfile::save($this->user, 'Running On Clouds', '', false);
        $this->recipient($this->user, 'a@example.com');

        $this->sendEdition()->assertOk();

        $from = $this->messages()[0]->getFrom()[0];
        $this->assertSame($this->user->newsletter()->sole()->public_id . '@news.example.com', $from->getAddress());
        $this->assertMatchesRegularExpression('/^[a-z0-9]{12}@news\.example\.com$/', $from->getAddress());
        $this->assertSame('Running On Clouds', $from->getName());
        $this->assertSame('curator@example.org', $this->messages()[0]->getReplyTo()[0]->getAddress());
    }

    public function test_two_newsletters_with_one_name_send_from_different_addresses(): void
    {
        config(['newsletter.from_domain' => 'news.example.com']);
        NewsletterProfile::save($this->user, 'Weekly Links', '', false);
        $other = User::factory()->create();
        NewsletterProfile::save($other, 'Weekly Links', '', false);

        $mine = Newsletters::sender($this->user->newsletter()->sole());
        $theirs = Newsletters::sender($other->newsletter()->sole());

        $this->assertSame($mine->name, $theirs->name);
        $this->assertNotSame($mine->address, $theirs->address);
    }

    public function test_no_newsletter_domain(): void
    {
        config(['newsletter.from_domain' => null, 'mail.from.address' => 'rss@example.org']);
        NewsletterProfile::save($this->user, 'Running On Clouds', '', false);
        $this->recipient($this->user, 'a@example.com');

        $this->sendEdition()->assertOk();

        $from = $this->messages()[0]->getFrom()[0];
        $this->assertSame('rss@example.org', $from->getAddress());
        $this->assertSame('Running On Clouds', $from->getName());
    }

    public function test_invalid_newsletter_domain_falls_back_with_a_warning(): void
    {
        Log::spy();
        config(['newsletter.from_domain' => 'news example', 'mail.from.address' => 'rss@example.org']);
        $this->recipient($this->user, 'a@example.com');
        $this->recipient($this->user, 'b@example.com');

        $this->sendEdition()->assertOk();

        $this->assertCount(2, $this->messages());
        foreach ($this->messages() as $message) {
            $this->assertSame('rss@example.org', $message->getFrom()[0]->getAddress());
        }
        Log::shouldHaveReceived('warning')->with('NEWSLETTER_FROM_DOMAIN is not a hostname, newsletters are sent from MAIL_FROM_ADDRESS', ['domain' => 'news example'])->once();
    }

    public function test_rename_during_the_send_keeps_the_address_and_changes_the_sender_name(): void
    {
        config(['newsletter.from_domain' => 'news.example.com']);
        Queue::fake();
        $this->recipient($this->user, 'a@example.com');
        $this->recipient($this->user, 'b@example.com');
        $this->sendEdition()->assertOk();
        $jobs = Queue::pushed(SendNewsletterMessageJob::class)->values();

        $jobs[0]->handle();
        NewsletterProfile::save($this->user, 'Cloud Notes', '', false);
        $jobs[1]->handle();

        $address = $this->user->newsletter()->sole()->public_id . '@news.example.com';
        $this->assertSame([$address, $address], array_map(fn (Email $email) => $email->getFrom()[0]->getAddress(), $this->messages()));
        $this->assertSame(['Links Weekly', 'Cloud Notes'], array_map(fn (Email $email) => $email->getFrom()[0]->getName(), $this->messages()));
    }

    public function test_retried_job(): void
    {
        Queue::fake();
        $this->recipient($this->user, 'a@example.com');
        $this->sendEdition()->assertOk();
        $delivery = NewsletterDelivery::query()->sole();

        (new SendNewsletterMessageJob($delivery->id))->handle();
        (new SendNewsletterMessageJob($delivery->id))->handle();

        $this->assertCount(1, $this->messages());
        $this->assertSame(NewsletterDelivery::SENT, $delivery->fresh()->status);
    }

    public function test_unsubscribed_after_the_send_started(): void
    {
        Queue::fake();
        $recipient = $this->recipient($this->user, 'a@example.com');
        $this->sendEdition()->assertOk();
        $recipient->update(['status' => NewsletterRecipient::UNSUBSCRIBED]);
        $delivery = NewsletterDelivery::query()->sole();

        (new SendNewsletterMessageJob($delivery->id))->handle();

        $this->assertCount(0, $this->messages());
        $this->assertSame(NewsletterDelivery::FAILED, $delivery->fresh()->status);
        $this->assertSame('unsubscribed', $delivery->fresh()->error);
    }

    public function test_removed_after_the_send_started(): void
    {
        Queue::fake();
        $recipient = $this->recipient($this->user, 'a@example.com');
        $this->sendEdition()->assertOk();
        $recipient->delete();
        $delivery = NewsletterDelivery::query()->sole();

        (new SendNewsletterMessageJob($delivery->id))->handle();

        $this->assertCount(0, $this->messages());
        $this->assertSame('removed', $delivery->fresh()->error);
    }

    public function test_deletion_during_delivery(): void
    {
        Queue::fake();
        $this->recipient($this->user, 'a@example.com');
        $this->sendEdition()->assertOk();
        $id = NewsletterDelivery::query()->sole()->id;

        $this->user->delete();
        (new SendNewsletterMessageJob($id))->handle();

        $this->assertCount(0, $this->messages());
    }

    public function test_mailer_error_puts_the_delivery_back_and_failure_marks_it(): void
    {
        Queue::fake();
        $this->recipient($this->user, 'a@example.com');
        $this->sendEdition()->assertOk();
        $delivery = NewsletterDelivery::query()->sole();
        Mail::shouldReceive('to')->andThrow(new RuntimeException('Connection refused for a@example.com'));

        try {
            (new SendNewsletterMessageJob($delivery->id))->handle();
            $this->fail('No exception');
        } catch (RuntimeException) {
        }
        $this->assertSame(NewsletterDelivery::PENDING, $delivery->fresh()->status);

        (new SendNewsletterMessageJob($delivery->id))->failed(new RuntimeException('Connection refused for a@example.com'));
        $delivery->refresh();
        $this->assertSame(NewsletterDelivery::FAILED, $delivery->status);
        $this->assertSame('Connection refused for [address]', $delivery->error);
        $this->assertNull($delivery->email);
    }

    public function test_change_attempt_on_a_sent_edition(): void
    {
        $this->recipient($this->user, 'a@example.com');
        $this->sendEdition()->assertOk();

        $this->putJson('/newsletter', ['number' => 1, 'subject' => 'x', 'free_text' => 'changed'])->assertUnprocessable();
        $this->deleteJson('/newsletter/items', ['url' => 'https://example.com/a'])->assertNotFound();
        $this->postJson('/newsletter/enhance', ['number' => 1, 'text' => 'x'])->assertUnprocessable();

        $edition = $this->user->newsletterEditions()->where('number', 1)->sole();
        $this->assertSame('', $edition->free_text);
        $this->assertSame(1, $edition->items()->count());
    }
}
