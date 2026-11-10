<?php

namespace Tests\Feature\Newsletter;

use App\Models\NewsletterDelivery;
use App\Models\NewsletterRecipient;
use App\Models\User;
use App\Newsletter\NewsletterProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class PastEditionsTest extends TestCase
{
    use NewsletterHelpers;
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableNewsletters();
        $this->user = $this->actingAsUser(User::factory()->create(['email_verified_at' => now()]));
        $this->recipient($this->user, 'a@example.com');
        NewsletterProfile::save($this->user, 'Running On Clouds', '', false);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * Send the current edition with one link through the endpoint.
     */
    protected function sendWith(string $url, ?int $templateId = null): int
    {
        $this->sharePost($this->user, $url, ['title' => 'Title ' . $url]);
        $this->postJson('/newsletter/items', ['url' => $url])->assertNoContent();
        $number = $this->get('/newsletter')->viewData('page')['props']['edition']['number'];
        $this->putJson('/newsletter', ['number' => $number, 'subject' => "Edition {$number}", 'free_text' => "Words {$number}", 'template_id' => $templateId])->assertNoContent();
        $this->postJson('/newsletter/send', ['edition_number' => $number])->assertOk();

        return $number;
    }

    public function test_view_a_past_edition(): void
    {
        $this->sendWith('https://example.com/1');
        $this->sendWith('https://example.com/2');

        $this->get('/newsletter')->assertInertia(fn (Assert $page) => $page->where('past.0.number', 2)->where('past.1.number', 1));
        $this->get('/newsletter/editions/2')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('NewsletterEdition')
            ->where('edition.subject', 'Edition 2')
            ->where('edition.free_text', 'Words 2')
            ->where('edition.items.0.url', 'https://example.com/2')
            ->where('counts', ['sent' => 1, 'pending' => 0, 'failed' => 0]));

        $html = $this->get('/newsletter/editions/2/view')->assertOk()->getContent();
        $this->assertStringContainsString('Title https://example.com/2', $html);
        $this->assertStringContainsString('Unsubscribe (placeholder)', $html);
        $this->get('/newsletter/editions/2/view?format=text')->assertOk()->assertHeader('Content-Type', 'text/html; charset=UTF-8');
    }

    public function test_the_draft_is_not_a_past_edition(): void
    {
        $this->get('/newsletter');

        $this->get('/newsletter/editions/1')->assertNotFound();
        $this->get('/newsletter/editions/1/view')->assertNotFound();
    }

    public function test_template_edited_later(): void
    {
        $template = $this->template($this->user, ['accent_color' => '#111111']);
        $this->sendWith('https://example.com/1', $template->id);

        $this->putJson("/settings/newsletter/templates/{$template->id}", [...$template->values(), 'accent_color' => '#999999'])->assertOk();

        $html = $this->get('/newsletter/editions/1/view')->getContent();
        $this->assertStringContainsString('#111111', $html);
        $this->assertStringNotContainsString('#999999', $html);
    }

    public function test_progress(): void
    {
        Queue::fake();
        foreach (['b', 'c', 'd'] as $name) {
            $this->recipient($this->user, "{$name}@example.com");
        }
        $this->sendWith('https://example.com/1');
        $deliveries = NewsletterDelivery::query()->orderBy('id')->get();
        $deliveries[0]->update(['status' => NewsletterDelivery::SENT]);
        $deliveries[1]->update(['status' => NewsletterDelivery::FAILED]);
        // A crashed attempt: sending for over an hour
        NewsletterDelivery::query()->whereKey($deliveries[2]->id)->update(['status' => NewsletterDelivery::SENDING, 'updated_at' => now()->subHours(2)]);

        $this->get('/newsletter/editions/1')->assertInertia(fn (Assert $page) => $page->where('counts', ['sent' => 1, 'pending' => 1, 'failed' => 2]));
    }

    public function test_other_users_edition(): void
    {
        $this->sendWith('https://example.com/1');

        $this->actingAs(User::factory()->create());
        $this->get('/newsletter/editions/1')->assertNotFound();
        $this->get('/newsletter/editions/1/view')->assertNotFound();
        $this->deleteJson('/newsletter/items', ['url' => 'https://example.com/1'])->assertNotFound();

        $this->assertSame(1, $this->user->newsletterItems()->count());
        $this->assertSame(NewsletterRecipient::CONFIRMED, $this->user->newsletterRecipients()->value('status'));
    }
}
