<?php

namespace Tests\Feature\Newsletter;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class NewsletterAvailabilityTest extends TestCase
{
    use NewsletterHelpers;
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->actingAsUser();
        $this->sharePost($this->user, 'https://example.com/a');
    }

    protected function assertUnavailable(): void
    {
        $this->get('/newsletter')->assertNotFound();
        $this->get('/settings/newsletter')->assertNotFound();
        $this->putJson('/newsletter', ['number' => 1, 'subject' => 'x'])->assertNotFound();
        $this->postJson('/newsletter/items', ['url' => 'https://example.com/a'])->assertNotFound();
        $this->putJson('/settings/newsletter/templates', [])->assertNotFound();
        $this->get('/share')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('newsletter', false)
            ->where('posts.0.newsletter', null));
        $this->get('/settings')->assertOk()->assertInertia(fn (Assert $page) => $page->where('newsletter', false));
    }

    public function test_not_enabled(): void
    {
        config(['newsletter.enabled' => false, 'mail.configured' => true]);

        $this->assertUnavailable();
    }

    public function test_mail_not_configured(): void
    {
        config(['newsletter.enabled' => true, 'mail.configured' => false]);

        $this->assertUnavailable();
    }

    public function test_available(): void
    {
        $this->enableNewsletters();

        $this->get('/newsletter')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Newsletter')->where('newsletter', true));
        $this->get('/settings/newsletter')->assertOk()->assertInertia(fn (Assert $page) => $page->where('newsletter', true));
        $this->get('/share')->assertOk()->assertInertia(fn (Assert $page) => $page->where('newsletter', true));
    }

    public function test_turning_newsletters_off_keeps_the_data(): void
    {
        $this->enableNewsletters();
        $this->postJson('/newsletter/items', ['url' => 'https://example.com/a'])->assertNoContent();

        config(['newsletter.enabled' => false]);
        $this->get('/newsletter')->assertNotFound();

        $this->assertSame(1, $this->user->newsletterItems()->count());
        $this->assertSame(1, $this->user->newsletterEditions()->count());
    }
}
