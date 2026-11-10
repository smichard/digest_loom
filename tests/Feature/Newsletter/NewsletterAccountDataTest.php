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
        $this->template($this->user, ['name' => 'Weekly']);
        NewsletterProfile::save($this->user, 'Running On Clouds', '', false);
        $this->recipient($this->user, 'a@example.com');
        $this->recipient($this->user, 'b@example.com', NewsletterRecipient::UNSUBSCRIBED);
        Storage::disk('public')->put('shared/' . $this->user->id . '-x.jpg', 'img');
        $this->sharePost($this->user, 'https://example.com/a', ['title' => 'Post A', 'thumbnail' => 'shared/' . $this->user->id . '-x.jpg']);
        $this->postJson('/newsletter/items', ['url' => 'https://example.com/a'])->assertNoContent();
        $this->putJson('/newsletter', ['number' => 1, 'subject' => 'First', 'free_text' => 'Hello'])->assertNoContent();
        $this->postJson('/newsletter/send', ['edition_number' => 1])->assertOk();
    }

    public function test_export(): void
    {
        $data = $this->get('/settings/account/export')->assertOk()->json('newsletter');

        $this->assertSame('Running On Clouds', $data['name']);
        $this->assertSame('running_on_clouds', $data['handle']);
        $this->assertSame('', $data['introduction']);
        $this->assertFalse($data['archive_public']);
        $this->assertTrue($data['editions'][0]['published']);
        $this->assertSame('Weekly', $data['templates'][0]['name']);
        $this->assertSame('First', $data['editions'][0]['subject']);
        $this->assertSame('sent', $data['editions'][0]['status']);
        $this->assertSame('Hello', $data['editions'][0]['free_text']);
        $this->assertSame('https://example.com/a', $data['editions'][0]['links'][0]['url']);
        $this->assertNotNull($data['editions'][0]['sent_at']);
        $this->assertArrayNotHasKey('html', $data['editions'][0]);
        $this->assertSame(['a@example.com', 'b@example.com'], array_column($data['recipients'], 'email'));
        $this->assertSame(['confirmed', 'unsubscribed'], array_column($data['recipients'], 'status'));
        $this->assertNotNull($data['recipients'][1]['unsubscribed_at']);
    }

    public function test_deleting_the_account_removes_the_newsletter_and_its_files(): void
    {
        $thumbnail = $this->user->newsletterItems()->sole()->thumbnail;
        Storage::disk('public')->assertExists($thumbnail);
        $deliveryId = DB::table('newsletter_deliveries')->value('id');

        app(AccountDeleter::class)->delete($this->user);

        foreach (['newsletters', 'newsletter_handles', 'newsletter_templates', 'newsletter_editions', 'newsletter_items', 'newsletter_recipients', 'newsletter_suppressions', 'newsletter_deliveries'] as $table) {
            $this->assertSame(0, DB::table($table)->count(), $table);
        }
        Storage::disk('public')->assertMissing($thumbnail);

        // The queued job of the deleted delivery finds nothing to send
        (new SendNewsletterMessageJob((int) $deliveryId))->handle();
        $this->assertSame(0, DB::table('newsletter_deliveries')->count());
    }

    public function test_export_without_a_name(): void
    {
        $this->user->newsletter()->delete();

        $data = $this->get('/settings/account/export')->assertOk()->json('newsletter');

        $this->assertNull($data['name']);
        $this->assertNull($data['handle']);
        $this->assertFalse($data['archive_public']);
    }

    public function test_handle_freed(): void
    {
        NewsletterProfile::save($this->user, 'Running On Clouds', '', true);
        // A retired handle is freed too
        NewsletterProfile::save($this->user, 'Cloud Notes', '', true);
        NewsletterProfile::save($this->user, 'Running On Clouds', '', true);
        NewsletterProfile::save($this->user, 'Old Name', '', true);
        auth()->logout();
        $this->get('/n/old_name')->assertOk();

        app(AccountDeleter::class)->delete($this->user);

        $this->get('/n/old_name')->assertNotFound();
        $this->get('/n/running_on_clouds/1')->assertNotFound();
        $other = User::factory()->create();
        $this->assertNull(NewsletterProfile::save($other, 'Running On Clouds', '', false));
        $this->assertNull(NewsletterProfile::save($other, 'Old Name', '', false));
    }
}
