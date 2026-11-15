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

    public function test_days_since_the_last_sign_in(): void
    {
        $this->travelTo('2026-11-15 09:00:00');
        $accounts = [
            'today' => [now()->subHour(), 0],
            'yesterday' => [now()->subDay(), 1],
            'forgotten' => [now()->subDays(40), 40],
            'never' => [null, null],
            'future' => [now()->addHour(), 0],
        ];
        foreach ($accounts as $name => [$lastLoginAt]) {
            User::factory()->create(['name' => $name, 'email' => "{$name}@example.org", 'last_login_at' => $lastLoginAt]);
        }

        foreach ($accounts as $name => [, $days]) {
            $this->get('/admin?q=' . $name)->assertInertia(fn (Assert $page) => $page
                ->has('accounts.data', 1)
                ->where('accounts.data.0.name', $name)
                ->where('accounts.data.0.last_login_days', $days));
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

    /**
     * The names of the accounts the console lists, in order.
     * @return string[]
     */
    private function consoleNames(string $query = ''): array
    {
        $response = $this->get('/admin' . ($query === '' ? '' : '?' . $query))->assertOk();
        /** @var array<int, array{name: string}> $data */
        $data = Assert::fromTestResponse($response)->toArray()['props']['accounts']['data'];

        return array_column($data, 'name');
    }

    public function test_sorts_by_name_ignoring_case(): void
    {
        User::factory()->create(['name' => 'Zoe', 'email' => 'zoe@example.org']);
        User::factory()->create(['name' => 'alice', 'email' => 'alice@example.org']);

        $this->assertSame(['admin', 'alice', 'Zoe'], $this->consoleNames('sort=name'));
        $this->assertSame(['Zoe', 'alice', 'admin'], $this->consoleNames('sort=name&direction=desc'));
    }

    public function test_sorts_by_email_with_accounts_without_one_last(): void
    {
        User::factory()->create(['name' => 'zoe', 'email' => 'zoe@example.org']);
        User::factory()->create(['name' => 'alice', 'email' => 'alice@example.org']);
        User::factory()->create(['name' => 'nobody', 'email' => null]);

        $this->assertSame(['admin', 'alice', 'zoe', 'nobody'], $this->consoleNames('sort=email'));
        $this->assertSame(['zoe', 'alice', 'admin', 'nobody'], $this->consoleNames('sort=email&direction=desc'));
    }

    public function test_sorts_by_sign_in_method(): void
    {
        User::factory()->email()->create(['name' => 'cor']);
        User::factory()->create(['name' => 'loc']);
        User::factory()->oidc()->create(['name' => 'osc']);

        $this->assertSame(['cor', 'admin', 'loc', 'osc'], $this->consoleNames('sort=sign_in'));
        $this->assertSame(['osc', 'admin', 'loc', 'cor'], $this->consoleNames('sort=sign_in&direction=desc'));
    }

    public function test_sorts_by_creation_time(): void
    {
        User::factory()->create(['name' => 'alpha', 'created_at' => now()->subDays(2)]);
        User::factory()->create(['name' => 'beta', 'created_at' => now()->subDay()]);
        User::factory()->create(['name' => 'gamma', 'created_at' => now()]);

        $this->assertSame(['admin', 'alpha', 'beta', 'gamma'], $this->consoleNames('sort=created_at'));
        $this->assertSame(['gamma', 'beta', 'alpha', 'admin'], $this->consoleNames('sort=created_at&direction=desc'));
    }

    public function test_sorts_by_last_sign_in_and_days_ago_with_the_never_signed_in_last(): void
    {
        User::factory()->create(['name' => 'yesterday', 'last_login_at' => now()->subDay()]);
        User::factory()->create(['name' => 'old', 'last_login_at' => now()->subDays(40)]);
        User::factory()->create(['name' => 'never', 'last_login_at' => null]);
        User::factory()->create(['name' => 'today', 'last_login_at' => now()]);

        // The admin account never signed in either, and both stay last whatever the direction
        $ascending = ['old', 'yesterday', 'today', 'admin', 'never'];
        $descending = ['today', 'yesterday', 'old', 'admin', 'never'];
        $this->assertSame($ascending, $this->consoleNames('sort=last_login_at'));
        $this->assertSame($descending, $this->consoleNames('sort=last_login_at&direction=desc'));
        $this->assertSame($ascending, $this->consoleNames('sort=last_login_days'));
        $this->assertSame($descending, $this->consoleNames('sort=last_login_days&direction=desc'));
    }

    public function test_sorts_by_feeds_and_stars(): void
    {
        $many = User::factory()->create(['name' => 'many']);
        $one = User::factory()->create(['name' => 'one']);
        foreach ([$many, $many, $one] as $user) {
            UserFeed::factory()->for($user)->for(Feed::factory())->create();
        }
        $post = ['description' => '', 'published_at' => 1, 'source' => '', 'feed' => [], 'feeds' => []];
        foreach ([$many, $one, $one] as $index => $user) {
            $user->starredPosts()->create([...$post, 'url' => "https://example.com/p{$index}", 'title' => "Post {$index}", 'starred_at' => $index]);
        }

        $this->assertSame(['admin', 'one', 'many'], $this->consoleNames('sort=feeds'));
        $this->assertSame(['many', 'one', 'admin'], $this->consoleNames('sort=feeds&direction=desc'));
        $this->assertSame(['admin', 'many', 'one'], $this->consoleNames('sort=stars'));
        $this->assertSame(['one', 'many', 'admin'], $this->consoleNames('sort=stars&direction=desc'));
    }

    public function test_sorts_by_plan(): void
    {
        $this->enableBilling();
        User::factory()->create(['name' => 'pl-free']);
        User::factory()->create(['name' => 'pl-comp-pro', 'comp_plan' => 'pro']);
        $this->subscribe(User::factory()->create(['name' => 'pl-pro']), 'pro');
        User::factory()->create(['name' => 'pl-comp-premium', 'comp_plan' => 'premium']);
        $this->subscribe(User::factory()->create(['name' => 'pl-premium']), 'premium');
        // A retired price still entitles, and Entitlements treats it as Pro
        $this->subscribe(User::factory()->create(['name' => 'pl-unknown']), 'pro', ['price_id' => 'pri_retired']);
        $this->subscribe(User::factory()->create(['name' => 'pl-canceled']), 'pro', ['status' => 'canceled']);

        $ascending = ['admin', 'pl-free', 'pl-canceled', 'pl-comp-pro', 'pl-pro', 'pl-unknown', 'pl-comp-premium', 'pl-premium'];
        $this->assertSame($ascending, $this->consoleNames('sort=plan'));
        $this->assertSame(['pl-comp-premium', 'pl-premium', 'pl-comp-pro', 'pl-pro', 'pl-unknown', 'admin', 'pl-free', 'pl-canceled'], $this->consoleNames('sort=plan&direction=desc'));
    }

    public function test_sorts_by_status(): void
    {
        config(['rss_auth.admin_emails' => 'ops@example.com']);
        User::factory()->email()->create(['name' => 'act']);
        User::factory()->create(['name' => 'sus', 'suspended_at' => now()]);
        User::factory()->oidc()->create(['name' => 'oidcadmin', 'oidc_admin' => true]);
        User::factory()->email()->create(['name' => 'ops', 'email' => 'ops@example.com']);

        $this->assertSame(['act', 'admin', 'oidcadmin', 'ops', 'sus'], $this->consoleNames('sort=status'));
        $this->assertSame(['sus', 'admin', 'oidcadmin', 'ops', 'act'], $this->consoleNames('sort=status&direction=desc'));
    }

    public function test_an_unknown_sort_falls_back_to_newest_first(): void
    {
        User::factory()->create(['name' => 'newer']);
        User::factory()->create(['name' => 'oldest', 'created_at' => now()->subYear()]);

        foreach (['sort=nope', 'sort=', 'sort=plan'] as $query) {
            $this->get('/admin?' . $query)->assertInertia(fn (Assert $page) => $page
                ->where('sort', null)
                ->where('direction', null)
                ->where('accounts.data.0.name', 'newer')
                ->where('accounts.data.1.self', false));
        }
        // The plan column is hidden without billing, so there is nothing to sort by
        $this->assertSame(['newer', 'oldest', 'admin'], $this->consoleNames('sort=plan'));
    }

    public function test_a_missing_direction_sorts_ascending(): void
    {
        User::factory()->create(['name' => 'Zoe']);
        User::factory()->create(['name' => 'alice']);

        $this->get('/admin?sort=name')->assertInertia(fn (Assert $page) => $page
            ->where('sort', 'name')
            ->where('direction', 'asc'));
        // A direction the console doesn't know falls back to ascending too
        $this->get('/admin?sort=name&direction=sideways')->assertInertia(fn (Assert $page) => $page
            ->where('direction', 'asc'));
    }

    public function test_the_sort_holds_while_searching_and_paging(): void
    {
        for ($i = 1; $i <= 55; $i++) {
            User::factory()->create(['name' => sprintf('p%02d', $i)]);
        }

        $this->get('/admin?sort=name&page=2')->assertInertia(fn (Assert $page) => $page
            ->where('sort', 'name')
            ->where('direction', 'asc')
            ->where('accounts.page', 2)
            ->where('accounts.data.0.name', 'p50')
            ->where('accounts.data.5.name', 'p55'));

        User::factory()->create(['name' => 'match-zoe']);
        User::factory()->create(['name' => 'match-alice']);
        $this->assertSame(['match-alice', 'match-zoe'], $this->consoleNames('q=match&sort=name'));
        $this->assertSame(['match-zoe', 'match-alice'], $this->consoleNames('q=match&sort=name&direction=desc'));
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
