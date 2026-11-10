<?php

namespace Tests\Feature\Newsletter;

use App\Models\NewsletterEdition;
use App\Models\User;
use App\Newsletter\Newsletter;
use App\Newsletter\NewsletterProfile;
use App\Newsletter\NewsletterRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

final class NewsletterArchiveTest extends TestCase
{
    use NewsletterHelpers;
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableNewsletters();
        Queue::fake();
        $this->user = User::factory()->create(['email' => 'curator@example.org', 'email_verified_at' => now()]);
        $this->recipient($this->user, 'reader@example.com');
        $this->profile('Running On Clouds', 'Notes on the cloud.', true);
    }

    protected function profile(string $name, string $introduction = '', bool $public = true): void
    {
        $this->assertNull(NewsletterProfile::save($this->user, $name, $introduction, $public));
    }

    /**
     * Send the current edition with one link through the endpoint, as the curator, and sign out again.
     */
    protected function send(string $subject): NewsletterEdition
    {
        $this->actingAs($this->user);
        $url = 'https://example.com/' . md5($subject);
        $this->sharePost($this->user, $url, ['title' => "Link of {$subject}"]);
        $this->postJson('/newsletter/items', ['url' => $url])->assertNoContent();
        $edition = Newsletter::current($this->user);
        $this->putJson('/newsletter', ['number' => $edition->number, 'subject' => $subject, 'free_text' => "Words of {$subject}"])->assertNoContent();
        $this->postJson('/newsletter/send', ['edition_number' => $edition->number])->assertOk();
        auth()->logout();

        return $edition->fresh();
    }

    public function test_off_by_default(): void
    {
        $this->profile('Running On Clouds', '', false);
        $this->send('First');

        $this->get('/n/running_on_clouds')->assertNotFound();
        $this->get('/n/running_on_clouds/1')->assertNotFound();
    }

    public function test_turned_on(): void
    {
        $response = $this->get('/n/running_on_clouds')->assertOk();

        $response->assertSee('Running On Clouds');
        $response->assertHeader('Cache-Control', 'no-cache, public');
        $this->assertSame([], $response->headers->getCookies());
        $this->assertGuest();
    }

    public function test_list(): void
    {
        Carbon::setTestNow('2026-11-01 10:00');
        $this->send('First');
        Carbon::setTestNow('2026-11-08 10:00');
        $this->send('Second')->update(['published' => false]);
        Carbon::setTestNow('2026-11-15 10:00');
        $this->send('Third');
        // The current, unsent edition with a link of its own
        $this->actingAs($this->user);
        $this->sharePost($this->user, 'https://example.com/draft', ['title' => 'Draft link']);
        $this->postJson('/newsletter/items', ['url' => 'https://example.com/draft'])->assertNoContent();
        auth()->logout();

        $response = $this->get('/n/running_on_clouds')->assertOk();

        $response->assertSeeInOrder(['Notes on the cloud.', 'Third', '15 Nov 2026', 'First', '1 Nov 2026']);
        $response->assertSee('https://news.example/n/running_on_clouds/3');
        $response->assertSee('https://news.example/n/running_on_clouds/1');
        $response->assertDontSee('Second');
        $response->assertDontSee('/n/running_on_clouds/2');
        $response->assertDontSee('/n/running_on_clouds/4');
        $response->assertDontSee('reader@example.com');
        Carbon::setTestNow();
    }

    public function test_nothing_published_yet(): void
    {
        $this->send('First')->update(['published' => false]);

        $this->get('/n/running_on_clouds')->assertOk()
            ->assertSeeInOrder(['Running On Clouds', 'Notes on the cloud.', 'No edition is published yet.']);
    }

    public function test_unsafe_introduction(): void
    {
        $this->profile('Running On Clouds', "<script>alert(1)</script>\n\n<b>bold</b> & more", true);

        $response = $this->get('/n/running_on_clouds')->assertOk();

        $response->assertDontSee('<script>alert(1)</script>', false);
        $response->assertDontSee('<b>bold</b>', false);
        $response->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
        $response->assertSee('<p style="margin: 0 0 12px;">&lt;b&gt;bold&lt;/b&gt; &amp; more</p>', false);
    }

    public function test_read_an_edition(): void
    {
        $this->send('First');
        $this->send('Third');

        $response = $this->get('/n/running_on_clouds/2')->assertOk();

        $response->assertHeader('Content-Type', 'text/html; charset=UTF-8');
        $response->assertHeader('Cache-Control', 'no-cache, public');
        $response->assertSee('Words of Third');
        $response->assertSee('Link of Third');
        $response->assertSee('<a href="https://news.example/n/running_on_clouds" style="color: #374151; text-decoration: none;">&larr; All editions</a>', false);
        $response->assertDontSee('Unsubscribe');
        $response->assertDontSee('/newsletter/unsubscribe');
        $response->assertDontSee(NewsletterRenderer::UNSUBSCRIBE);
        $response->assertDontSee('reader@example.com');
        $this->assertSame([], $response->headers->getCookies());
    }

    public function test_revalidation(): void
    {
        $this->send('First');
        $etag = $this->get('/n/running_on_clouds/1')->assertOk()->headers->get('ETag');
        $listEtag = $this->get('/n/running_on_clouds')->assertOk()->headers->get('ETag');
        $this->assertNotNull($etag);

        $this->get('/n/running_on_clouds/1', ['If-None-Match' => $etag])->assertStatus(304)->assertContent('');
        $this->get('/n/running_on_clouds', ['If-None-Match' => $listEtag])->assertStatus(304);

        // Hidden: a cache that revalidates gets the 404 at once, and the list has changed
        $this->user->newsletterEditions()->where('number', 1)->update(['published' => false]);
        $this->get('/n/running_on_clouds/1', ['If-None-Match' => $etag])->assertNotFound();
        $this->get('/n/running_on_clouds', ['If-None-Match' => $listEtag])->assertOk();
    }

    public function test_hidden_edition(): void
    {
        $this->send('First');
        $this->send('Second')->update(['published' => false]);

        $this->get('/n/running_on_clouds/2')->assertNotFound();
        $this->get('/n/running_on_clouds/1')->assertOk();
    }

    public function test_unsent_and_unknown_editions(): void
    {
        $this->send('First');
        $this->assertSame(NewsletterEdition::DRAFT, Newsletter::current($this->user)->status);

        $this->get('/n/running_on_clouds/2')->assertNotFound();
        $this->get('/n/running_on_clouds/99')->assertNotFound();
        $this->get('/n/nobody_here')->assertNotFound();
    }

    public function test_old_link(): void
    {
        $this->send('First');
        $this->send('Second');
        $this->send('Third');
        $this->profile('Cloud Notes', 'Notes on the cloud.', true);
        $this->travel(1)->days();

        $this->get('/n/running_on_clouds/3')->assertStatus(301)->assertRedirect('https://news.example/n/cloud_notes/3')->assertHeader('Cache-Control', 'no-cache, public');
        $this->get('/n/running_on_clouds')->assertStatus(301)->assertRedirect('https://news.example/n/cloud_notes');
        $this->get('/n/cloud_notes/3')->assertOk()->assertSee('https://news.example/n/cloud_notes', false);
    }

    public function test_old_link_after_90_days(): void
    {
        $this->profile('Cloud Notes', '', true);
        $this->travel(91)->days();

        $this->get('/n/running_on_clouds')->assertNotFound();
    }

    public function test_old_link_while_the_archive_is_off(): void
    {
        $this->profile('Cloud Notes', '', false);

        $this->get('/n/running_on_clouds')->assertNotFound();
    }

    public function test_suspended_account(): void
    {
        $this->send('First');
        $this->user->forceFill(['suspended_at' => now(), 'suspension_reason' => 'Spam'])->save();

        $this->get('/n/running_on_clouds')->assertNotFound();
        $this->get('/n/running_on_clouds/1')->assertNotFound();
    }

    public function test_newsletters_turned_off(): void
    {
        $this->send('First');
        config(['newsletter.enabled' => false]);

        $this->get('/n/running_on_clouds')->assertNotFound();
        $this->get('/n/running_on_clouds/1')->assertNotFound();
    }
}
