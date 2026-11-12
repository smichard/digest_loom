<?php

namespace Tests\Feature\Newsletter;

use App\Http\Controllers\NewsletterArchiveController;
use App\Models\NewsletterEdition;
use App\Models\User;
use App\Newsletter\Newsletter;
use App\Newsletter\NewsletterProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class PublishEditionTest extends TestCase
{
    use NewsletterHelpers;
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableNewsletters();
        Queue::fake();
        $this->user = $this->actingAsUser(User::factory()->create(['email_verified_at' => now()]));
        $this->recipient($this->user, 'a@example.com');
        NewsletterProfile::save($this->user, 'Running On Clouds', '', true);
    }

    protected function send(string $subject): NewsletterEdition
    {
        $url = 'https://example.com/' . md5($subject);
        $this->sharePost($this->user, $url);
        $this->postJson('/newsletter/items', ['url' => $url])->assertNoContent();
        $edition = Newsletter::current($this->user);
        $this->putJson('/newsletter', ['number' => $edition->number, 'subject' => $subject, 'free_text' => 'Words'])->assertNoContent();
        $this->postJson('/newsletter/send', ['edition_number' => $edition->number])->assertOk();

        return $edition->fresh();
    }

    protected function setPublished(int $number, bool $published): \Illuminate\Testing\TestResponse
    {
        return $this->putJson("/newsletter/editions/{$number}/published", ['published' => $published]);
    }

    public function test_hide(): void
    {
        $this->send('First');
        $this->send('Second');

        $this->setPublished(2, false)->assertNoContent();

        $this->get('/newsletter')->assertInertia(fn (Assert $page) => $page
            ->where('past.0.number', 2)->where('past.0.published', false)
            ->where('past.1.number', 1)->where('past.1.published', true));
        auth()->logout();
        $this->get($this->archive($this->user))->assertOk()->assertDontSee('Second');
        $this->get($this->archive($this->user, 2))->assertNotFound();
    }

    public function test_publish_again(): void
    {
        $this->send('First');
        $this->setPublished(1, false)->assertNoContent();

        $this->setPublished(1, true)->assertNoContent();

        $this->assertTrue($this->user->newsletterEditions()->where('number', 1)->sole()->published);
    }

    public function test_default(): void
    {
        $this->send('First');
        $this->send('Second');
        $this->send('Third');
        $this->send('Fourth');

        $this->get('/newsletter')->assertInertia(fn (Assert $page) => $page
            ->where('archive_public', true)
            ->where('public_url', NewsletterArchiveController::url($this->user->newsletter()->sole()))
            ->where('past.0.number', 4)->where('past.0.published', true));
        auth()->logout();
        $this->get($this->archive($this->user))->assertOk()->assertSee('Fourth');
        $this->get($this->archive($this->user, 4))->assertOk();
    }

    public function test_archive_not_public(): void
    {
        NewsletterProfile::save($this->user, 'Running On Clouds', '', false);
        $this->send('First');

        $this->get('/newsletter')->assertInertia(fn (Assert $page) => $page
            ->where('archive_public', false)
            ->where('public_url', null));
    }

    public function test_other_user(): void
    {
        $this->send('First');
        $this->actingAsUser();

        $this->setPublished(1, false)->assertNotFound();

        $this->assertTrue($this->user->newsletterEditions()->where('number', 1)->sole()->published);
    }

    public function test_draft_and_unknown_editions(): void
    {
        $this->send('First');
        $this->assertSame(2, Newsletter::current($this->user)->number);

        $this->setPublished(2, false)->assertNotFound();
        $this->setPublished(99, false)->assertNotFound();
        $this->putJson('/newsletter/editions/1/published', ['published' => 'maybe'])->assertUnprocessable();
    }

    public function test_hiding_changes_nothing_else(): void
    {
        $edition = $this->send('Second');
        $columns = fn () => collect($this->user->newsletterEditions()->where('number', $edition->number)->sole()->getAttributes())
            ->except(['published', 'updated_at'])->all();
        $before = $columns();
        $items = $edition->items()->get()->toArray();
        $deliveries = $edition->deliveries()->get()->toArray();

        $this->setPublished($edition->number, false)->assertNoContent();

        $this->assertSame($before, $columns());
        $this->assertSame($items, $edition->items()->get()->toArray());
        $this->assertSame($deliveries, $edition->deliveries()->get()->toArray());
    }

    public function test_signed_out(): void
    {
        $this->send('First');
        auth()->logout();

        $this->setPublished(1, false)->assertUnauthorized();
    }
}
