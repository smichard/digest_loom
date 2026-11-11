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
        NewsletterProfile::save($this->user, $name, $introduction, $public);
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

        $this->get($this->archive($this->user))->assertNotFound();
        $this->get($this->archive($this->user, 1))->assertNotFound();
    }

    public function test_turned_on(): void
    {
        $response = $this->get($this->archive($this->user))->assertOk();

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

        $response = $this->get($this->archive($this->user))->assertOk();

        $response->assertSeeInOrder(['Notes on the cloud.', 'Third', '15 Nov 2026', 'First', '1 Nov 2026']);
        $response->assertSee('https://news.example' . $this->archive($this->user, 3));
        $response->assertSee('https://news.example' . $this->archive($this->user, 1));
        $response->assertDontSee('Second');
        $response->assertDontSee($this->archive($this->user, 2));
        $response->assertDontSee($this->archive($this->user, 4));
        $response->assertDontSee('reader@example.com');
        Carbon::setTestNow();
    }

    public function test_nothing_published_yet(): void
    {
        $this->send('First')->update(['published' => false]);

        $this->get($this->archive($this->user))->assertOk()
            ->assertSeeInOrder(['Running On Clouds', 'Notes on the cloud.', 'No issues published yet — be there for the first one!']);
    }

    public function test_unsafe_introduction(): void
    {
        $this->profile('Running On Clouds', "<script>alert(1)</script>\n\n<b>bold</b> & more", true);

        $response = $this->get($this->archive($this->user))->assertOk();

        $response->assertDontSee('<script>alert(1)</script>', false);
        $response->assertDontSee('<b>bold</b>', false);
        $response->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
        $response->assertSee('<p class="mt-3">&lt;b&gt;bold&lt;/b&gt; &amp; more</p>', false);
    }

    public function test_read_an_edition(): void
    {
        $this->send('First');
        $this->send('Third');

        $response = $this->get($this->archive($this->user, 2))->assertOk();

        $response->assertHeader('Content-Type', 'text/html; charset=UTF-8');
        $response->assertHeader('Cache-Control', 'no-cache, public');
        $response->assertSee('Words of Third');
        $response->assertSee('Link of Third');
        $response->assertSee('<a href="https://news.example' . $this->archive($this->user) . '" style="color: #374151; text-decoration: none;">&larr; All editions</a>', false);
        $response->assertDontSee('Unsubscribe');
        $response->assertDontSee('/newsletter/unsubscribe');
        $response->assertDontSee(NewsletterRenderer::UNSUBSCRIBE);
        $response->assertDontSee('reader@example.com');
        $this->assertSame([], $response->headers->getCookies());
    }

    public function test_revalidation(): void
    {
        $this->send('First');
        $etag = $this->get($this->archive($this->user, 1))->assertOk()->headers->get('ETag');
        $listEtag = $this->get($this->archive($this->user))->assertOk()->headers->get('ETag');
        $this->assertNotNull($etag);

        $this->get($this->archive($this->user, 1), ['If-None-Match' => $etag])->assertStatus(304)->assertContent('');
        $this->get($this->archive($this->user), ['If-None-Match' => $listEtag])->assertStatus(304);

        // Hidden: a cache that revalidates gets the 404 at once, and the list has changed
        $this->user->newsletterEditions()->where('number', 1)->update(['published' => false]);
        $this->get($this->archive($this->user, 1), ['If-None-Match' => $etag])->assertNotFound();
        $this->get($this->archive($this->user), ['If-None-Match' => $listEtag])->assertOk();
    }

    public function test_hidden_edition(): void
    {
        $this->send('First');
        $this->send('Second')->update(['published' => false]);

        $this->get($this->archive($this->user, 2))->assertNotFound();
        $this->get($this->archive($this->user, 1))->assertOk();
    }

    public function test_unsent_and_unknown_editions(): void
    {
        $this->send('First');
        $this->assertSame(NewsletterEdition::DRAFT, Newsletter::current($this->user)->status);

        $this->get($this->archive($this->user, 2))->assertNotFound();
        $this->get($this->archive($this->user, 99))->assertNotFound();
        $this->get('/newsletter/aaaaaaaaaaaa/anything')->assertNotFound();
    }

    public function test_an_outdated_name_is_redirected_and_keeps_the_edition_number(): void
    {
        $this->send('First');
        $this->send('Second');
        $this->send('Third');
        $oldList = $this->archive($this->user);
        $oldEdition = $this->archive($this->user, 3);
        $this->profile('Cloud Notes', 'Notes on the cloud.', true);
        $id = $this->user->newsletter()->sole()->public_id;

        $this->get($oldEdition)->assertStatus(301)->assertRedirect("https://news.example/newsletter/{$id}/cloud-notes/edition_3")->assertHeader('Cache-Control', 'no-cache, public');
        $this->get($oldList)->assertStatus(301)->assertRedirect("https://news.example/newsletter/{$id}/cloud-notes");
        $this->get($this->archive($this->user, 3))->assertOk()->assertSee("https://news.example/newsletter/{$id}/cloud-notes", false);
    }

    public function test_a_missing_or_wrong_name_is_redirected(): void
    {
        $id = $this->user->newsletter()->sole()->public_id;

        $this->get("/newsletter/{$id}")->assertStatus(301)->assertRedirect("https://news.example/newsletter/{$id}/running-on-clouds");
        $this->get("/newsletter/{$id}/something-else")->assertStatus(301)->assertRedirect("https://news.example/newsletter/{$id}/running-on-clouds");
        $this->get("/newsletter/{$id}/RUNNING-ON-CLOUDS")->assertStatus(301);
    }

    public function test_a_name_without_letters_ends_in_newsletter(): void
    {
        $this->profile('!!!', '', true);
        $id = $this->user->newsletter()->sole()->public_id;

        $this->get("/newsletter/{$id}/newsletter")->assertOk();
        $this->get("/newsletter/{$id}/anything")->assertStatus(301)->assertRedirect("https://news.example/newsletter/{$id}/newsletter");
    }

    public function test_a_hidden_archive_is_not_found_instead_of_redirecting(): void
    {
        $this->send('First');
        $outdated = "/newsletter/{$this->user->newsletter()->sole()->public_id}/old-name/edition_1";
        $this->profile('Cloud Notes', '', false);

        $this->get($outdated)->assertNotFound();
        $this->get('/newsletter/' . $this->user->newsletter()->sole()->public_id)->assertNotFound();
    }

    public function test_the_old_handle_paths_are_gone(): void
    {
        $this->send('First');

        $this->get('/n/running_on_clouds')->assertNotFound();
        $this->get('/n/running_on_clouds/edition_1')->assertNotFound();
    }

    public function test_two_newsletters_with_one_name_show_only_their_own_editions(): void
    {
        $this->send('Mine first');
        $other = User::factory()->create(['email_verified_at' => now()]);
        NewsletterProfile::save($other, 'Running On Clouds', 'The other one.', true);
        $other->newsletterEditions()->create(['number' => 1, 'status' => 'sent', 'subject' => 'Theirs first', 'free_text' => '', 'html' => '<body><!--archive-nav-->Words of theirs</body>', 'text' => '', 'sent_at' => now()]);

        $this->assertNotSame($this->archive($this->user), $this->archive($other));
        $this->get($this->archive($this->user))->assertOk()->assertSee('Mine first')->assertDontSee('Theirs first')->assertDontSee('The other one.');
        $this->get($this->archive($other))->assertOk()->assertSee('Theirs first')->assertDontSee('Mine first')->assertSee('The other one.');
        $this->get($this->archive($other, 1))->assertOk()->assertSee('Words of theirs');
    }

    public function test_suspended_account(): void
    {
        $this->send('First');
        $this->user->forceFill(['suspended_at' => now(), 'suspension_reason' => 'Spam'])->save();

        $this->get($this->archive($this->user))->assertNotFound();
        $this->get($this->archive($this->user, 1))->assertNotFound();
    }

    public function test_newsletters_turned_off(): void
    {
        $this->send('First');
        config(['newsletter.enabled' => false]);

        $this->get($this->archive($this->user))->assertNotFound();
        $this->get($this->archive($this->user, 1))->assertNotFound();
    }

    public function test_a_sent_edition_keeps_its_custom_links(): void
    {
        $this->actingAs($this->user);
        $this->sharePost($this->user, 'https://example.com/linked', ['title' => 'Linked post']);
        $this->postJson('/newsletter/items', ['url' => 'https://example.com/linked'])->assertNoContent();
        $this->user->customLinks()->create([
            'post_url' => 'https://example.com/linked',
            'post_hash' => sha1('https://example.com/linked'),
            'url' => 'https://web.archive.org/web/2026/https://example.com/linked',
            'label' => 'Archive copy',
            'position' => 1,
        ]);

        $this->postJson('/newsletter/send', ['edition_number' => 1])->assertOk();

        $edition = $this->user->newsletterEditions()->where('number', 1)->sole();
        $this->assertStringContainsString('Links:', (string) $edition->html);
        $this->assertStringContainsString('Archive copy', (string) $edition->html);
        $this->assertStringContainsString('Archive copy', (string) $edition->text);

        // Deleted after sending: the stored documents, "View Online" and the public page keep the links
        $this->user->customLinks()->delete();

        $this->get('/newsletter/editions/1/view')->assertOk()->assertSee('Archive copy');
        $this->get($this->archive($this->user, 1))->assertOk()->assertSee('Archive copy')->assertSee('Links:');
    }
}
