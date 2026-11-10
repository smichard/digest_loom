<?php

namespace Tests\Feature\Admin;

use App\Models\AdminAuditEntry;
use App\Models\Feed;
use App\Models\User;
use App\Models\UserFeed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\InteractsWithBilling;
use Tests\TestCase;

final class ConsoleTest extends TestCase
{
    use InteractsWithBilling;
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['name' => 'admin', 'email' => 'admin@rss.test', 'created_at' => now()->subYear()]);
        $this->actingAs($this->admin);
    }

    public function test_regular_user_gets_404(): void
    {
        $this->actingAs(User::factory()->email()->create());

        $this->get('/admin')->assertNotFound();
        $this->get('/admin/audit')->assertNotFound();
    }

    public function test_accounts_newest_first_50_per_page(): void
    {
        for ($i = 1; $i <= 55; $i++) {
            User::factory()->create(['name' => "user{$i}", 'created_at' => now()->subDays(100 - $i)]);
        }

        $this->get('/admin')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Admin')
            ->where('tab', 'accounts')
            ->has('accounts.data', 50)
            ->where('accounts.data.0.name', 'user55')
            ->where('accounts.total', 56)
            ->where('accounts.last_page', 2));
        $this->get('/admin?page=2')->assertInertia(fn (Assert $page) => $page
            ->has('accounts.data', 6)
            ->where('accounts.data.5.name', 'admin')
            ->where('accounts.data.5.self', true)
            ->where('accounts.data.5.admin', true));
    }

    public function test_search(): void
    {
        User::factory()->create(['name' => 'carol', 'email' => 'carol@example.org', 'created_at' => now()->subDays(2)]);
        User::factory()->create(['name' => 'example.org fan', 'email' => 'fan@example.net', 'created_at' => now()->subDay()]);
        User::factory()->create(['name' => 'dave', 'email' => 'dave@example.com']);

        $this->get('/admin?q=example.org')->assertInertia(fn (Assert $page) => $page
            ->where('search', 'example.org')
            ->has('accounts.data', 2)
            ->where('accounts.data.0.name', 'example.org fan')
            ->where('accounts.data.1.name', 'carol'));
    }

    public function test_no_content(): void
    {
        $user = User::factory()->email()->create(['name' => 'carol', 'email' => 'carol@example.org', 'email_verified_at' => now(), 'last_login_at' => now()]);
        $feed = Feed::factory()->create(['url' => 'https://secret-feed.example/rss']);
        UserFeed::factory()->for($user)->for($feed)->create(['name' => 'Secret Feed Name']);
        $post = ['url' => 'https://example.com/p', 'description' => 'Secret description', 'published_at' => 1, 'source' => '', 'feed' => [], 'feeds' => []];
        $user->starredPosts()->create([...$post, 'title' => 'Secret Starred Title', 'starred_at' => 1]);
        $user->sharedPosts()->create([...$post, 'title' => 'Secret Shared Title', 'shared_at' => 1]);
        $user->settings()->create(['key' => 'theme', 'value' => 'dark']);

        $response = $this->get('/admin')->assertInertia(fn (Assert $page) => $page
            ->where('accounts.data.0.name', 'carol')
            ->where('accounts.data.0.email', 'carol@example.org')
            ->where('accounts.data.0.email_verified', true)
            ->where('accounts.data.0.sign_in', 'email')
            ->where('accounts.data.0.feeds', 1)
            ->where('accounts.data.0.stars', 1)
            ->where('accounts.data.0.plan', null)
            ->where('accounts.data.0.admin', false)
            ->where('accounts.data.0.suspended_at', null)
            ->etc());

        $content = (string) $response->getContent();
        foreach (['Secret Feed Name', 'secret-feed.example', 'Secret Starred Title', 'Secret Shared Title', 'Secret description', 'feed_token', $user->feed_token] as $secret) {
            $this->assertStringNotContainsString($secret, $content);
        }
    }

    public function test_plan_column_only_with_billing(): void
    {
        $this->enableBilling();
        $user = User::factory()->create(['comp_plan' => 'pro', 'created_at' => now()->subDay()]);
        $this->subscribe(User::factory()->create(), 'premium');

        $this->get('/admin')->assertInertia(fn (Assert $page) => $page
            ->where('billing', true)
            ->where('accounts.data.0.plan', 'Publisher')
            ->where('accounts.data.1.plan', 'Pro (complimentary)')
            ->where('accounts.data.1.id', $user->id));
    }

    public function test_audit_log_newest_first(): void
    {
        $target = User::factory()->create(['name' => 'spam', 'email' => 'spam@example.net']);
        AdminAuditEntry::record($this->admin, $target, AdminAuditEntry::SUSPENDED, ['reason' => 'Bulk sign-ups'], '127.0.0.1');
        AdminAuditEntry::record($this->admin, null, AdminAuditEntry::BACKUP_REQUESTED, [], '127.0.0.1');

        $this->get('/admin/audit')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('tab', 'audit')
            ->has('audit.data', 2)
            ->where('audit.data.0.action', 'backup_requested')
            ->where('audit.data.0.target_user_id', null)
            ->where('audit.data.1.action', 'suspended')
            ->where('audit.data.1.target_email', 'spam@example.net')
            ->where('audit.data.1.details.reason', 'Bulk sign-ups'));
    }
}
