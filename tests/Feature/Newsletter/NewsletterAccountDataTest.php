<?php

namespace Tests\Feature\Newsletter;

use App\Auth\AccountDeleter;
use App\Jobs\SendNewsletterMessageJob;
use App\Models\NewsletterRecipient;
use App\Models\User;
use App\Newsletter\NewsletterProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class NewsletterAccountDataTest extends TestCase
{
    use NewsletterHelpers;
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableNewsletters();
        Storage::fake('public');
        Queue::fake();
        $this->user = $this->actingAsUser(User::factory()->create(['email_verified_at' => now()]));
        NewsletterProfile::save($this->user, 'Running On Clouds', '', false);
        $this->design($this->user, ['design_template' => 'cards', 'design_blocks' => ['links', 'title', 'closing']]);
        $this->recipient($this->user, 'a@example.com');
        $this->recipient($this->user, 'b@example.com', NewsletterRecipient::UNSUBSCRIBED);
        Storage::disk('public')->put('shared/' . $this->user->id . '-x.jpg', 'img');
        $this->sharePost($this->user, 'https://example.com/a', ['title' => 'Post A', 'thumbnail' => 'shared/' . $this->user->id . '-x.jpg']);
        $this->postJson('/newsletter/items', ['url' => 'https://example.com/a'])->assertNoContent();
        $this->putJson('/newsletter', ['number' => 1, 'subject' => 'First', 'free_text' => 'Hello', 'secondary_text' => 'Bye'])->assertNoContent();
        $this->postJson('/newsletter/send', ['edition_number' => 1])->assertOk();
    }

    public function test_export(): void
    {
        $data = $this->get('/settings/account/export')->assertOk()->json('newsletter');

        $this->assertSame('Running On Clouds', $data['name']);
        $this->assertSame($this->user->newsletter()->sole()->public_id, $data['id']);
        $this->assertMatchesRegularExpression('/^[a-z0-9]{12}$/', $data['id']);
        $this->assertSame('', $data['introduction']);
        $this->assertFalse($data['archive_public']);
        $this->assertTrue($data['editions'][0]['published']);
        $this->assertSame([
            'template' => 'cards',
            'blocks' => ['links', 'title', 'closing'],
            'tagline' => 'Hello readers',
            'footer' => 'Imprint: Example GmbH',
            'accent' => '#ff0000',
        ], $data['design']);
        $this->assertArrayNotHasKey('templates', $data);
        $this->assertSame('cards', $data['editions'][0]['design']['template']);
        $this->assertSame('First', $data['editions'][0]['subject']);
        $this->assertSame('sent', $data['editions'][0]['status']);
        $this->assertSame('Hello', $data['editions'][0]['free_text']);
        $this->assertSame('Bye', $data['editions'][0]['secondary_text']);
        $this->assertSame('https://example.com/a', $data['editions'][0]['links'][0]['url']);
        $this->assertNotNull($data['editions'][0]['sent_at']);
        $this->assertArrayNotHasKey('html', $data['editions'][0]);
        $this->assertSame(['a@example.com', 'b@example.com'], array_column($data['recipients'], 'email'));
        $this->assertSame(['confirmed', 'unsubscribed'], array_column($data['recipients'], 'status'));
        $this->assertSame(['owner', 'owner'], array_column($data['recipients'], 'source'));
        $this->assertSame([null, null], array_column($data['recipients'], 'consented_at'));
        $this->assertNotNull($data['recipients'][1]['unsubscribed_at']);
    }

    public function test_deleting_the_account_removes_the_newsletter_and_its_files(): void
    {
        $thumbnail = $this->user->newsletterItems()->sole()->thumbnail;
        Storage::disk('public')->assertExists($thumbnail);
        $deliveryId = DB::table('newsletter_deliveries')->value('id');

        app(AccountDeleter::class)->delete($this->user);

        foreach (['newsletters', 'newsletter_editions', 'newsletter_items', 'newsletter_recipients', 'newsletter_suppressions', 'newsletter_deliveries'] as $table) {
            $this->assertSame(0, DB::table($table)->count(), $table);
        }
        Storage::disk('public')->assertMissing($thumbnail);

        // The queued job of the deleted delivery finds nothing to send
        (new SendNewsletterMessageJob((int) $deliveryId))->handle();
        $this->assertSame(0, DB::table('newsletter_deliveries')->count());
    }

    public function test_export_has_the_header_image_and_consent_records(): void
    {
        $this->assertNull($this->get('/settings/account/export')->json('newsletter.header_image'));

        $this->post('/settings/newsletter/header-image', ['image' => \Illuminate\Http\UploadedFile::fake()->image('h.jpg', 900, 300)], ['Accept' => 'application/json'])->assertOk();
        $this->post('/newsletter/image', ['number' => \App\Newsletter\Newsletter::current($this->user)->number, 'image' => \Illuminate\Http\UploadedFile::fake()->image('d.jpg', 1200, 400)], ['Accept' => 'application/json'])->assertOk();
        $this->user->newsletterRecipients()->where('email', 'a@example.com')->update(['source' => 'signup', 'consent_source' => 'https://news.example/newsletter/x', 'consented_at' => '2026-11-12 10:00:00']);

        $data = $this->get('/settings/account/export')->assertOk()->json('newsletter');

        $this->assertMatchesRegularExpression('#^http://[^/]+/storage/newsletter-headers/[a-z0-9]{12}/[0-9a-f]{16}-800\.jpg$#', $data['header_image']);
        $this->assertMatchesRegularExpression('#/storage/newsletter-designs/[a-z0-9]{12}/[0-9]+-[0-9a-f]{16}-1200\.jpg$#', collect($data['editions'])->last()['header_image']);
        $this->assertSame('signup', $data['recipients'][0]['source']);
        $this->assertSame('https://news.example/newsletter/x', $data['recipients'][0]['consent_source']);
        $this->assertSame('2026-11-12T10:00:00+00:00', $data['recipients'][0]['consented_at']);
    }

    public function test_export_without_a_name(): void
    {
        $this->user->newsletter()->delete();

        $data = $this->get('/settings/account/export')->assertOk()->json('newsletter');

        $this->assertNull($data['name']);
        $this->assertNull($data['id']);
        $this->assertFalse($data['archive_public']);
    }

    public function test_the_archive_is_gone_after_deletion(): void
    {
        NewsletterProfile::save($this->user, 'Running On Clouds', '', true);
        $this->user->newsletterEditions()->where('number', 1)->update(['published' => true]);
        $archive = $this->archive($this->user);
        $edition = $this->archive($this->user, 1);
        auth()->logout();
        $this->get($archive)->assertOk();

        app(AccountDeleter::class)->delete($this->user);

        $this->get($archive)->assertNotFound();
        $this->get($edition)->assertNotFound();
    }
}
