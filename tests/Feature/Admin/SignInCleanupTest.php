<?php

namespace Tests\Feature\Admin;

use App\Models\AdminAuditEntry;
use App\Models\SignInCleanup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\InteractsWithBilling;
use Tests\TestCase;

final class SignInCleanupTest extends TestCase
{
    use InteractsWithBilling;
    use RefreshDatabase;

    protected const string ISSUER = 'https://idp.example:8443/realms/rss';

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config(['rss_auth.admin_emails' => 'ops@example.com', 'mail.configured' => false, 'app.url' => 'https://rss.example']);
        Storage::fake('public');
        $this->admin = User::factory()->email()->create(['name' => 'ops', 'email' => 'ops@example.com', 'auth_subject' => 'ops@example.com']);
    }

    protected function configureOidc(): void
    {
        config([
            'rss_auth.oidc.issuer' => self::ISSUER,
            'rss_auth.oidc.client_id' => 'rss',
            'rss_auth.oidc.client_secret' => 'client-secret',
        ]);
    }

    /**
     * @param array<string, mixed> $attributes
     */
    protected function oidcUser(array $attributes = []): User
    {
        return User::factory()->oidc()->create([
            'auth_subject' => self::ISSUER . '|1234567890',
            'name' => 'Dana',
            'email' => 'dana@example.org',
            'last_login_at' => '2026-11-10 07:04:00',
            ...$attributes,
        ]);
    }

    /**
     * @param array<string, mixed> $attributes
     */
    protected function pending(string $subject, array $attributes = []): SignInCleanup
    {
        return SignInCleanup::query()->forceCreate([
            'auth_subject' => $subject,
            'provider_user_id' => SignInCleanup::providerUserId($subject),
            'name' => 'Dana',
            'email' => 'dana@example.com',
            'last_signed_in_at' => '2026-11-01 10:00:00',
            'deleted_by' => SignInCleanup::BY_USER,
            ...$attributes,
        ]);
    }

    public function test_the_user_deleting_their_oidc_account_records_its_identity(): void
    {
        $dana = $this->oidcUser();
        $this->actingAs($dana);

        $this->deleteJson('/settings/account', ['confirm' => 'Dana'])->assertOk();

        $entry = SignInCleanup::query()->sole();
        $this->assertSame([$dana->auth_subject, '1234567890', 'Dana', 'dana@example.org'], [
            $entry->auth_subject, $entry->provider_user_id, $entry->name, $entry->email,
        ]);
        $this->assertSame('2026-11-10 07:04:00', $entry->last_signed_in_at?->format('Y-m-d H:i:s'));
        $this->assertSame(SignInCleanup::BY_USER, $entry->deleted_by);
        $this->assertNotNull($entry->created_at);
    }

    public function test_an_administrator_deleting_an_oidc_account_records_themselves_as_the_deleter(): void
    {
        $dana = $this->oidcUser(['name' => 'dana']);
        $this->actingAs($this->admin);

        $this->deleteJson("/admin/users/{$dana->id}", ['confirm' => 'dana'])->assertOk();

        $this->assertSame(SignInCleanup::BY_ADMIN, SignInCleanup::query()->sole()->deleted_by);
        // The audit log keeps its usual deletion entry beside the cleanup
        $this->assertSame(AdminAuditEntry::DELETED, AdminAuditEntry::query()->sole()->action);
    }

    public function test_local_and_email_accounts_record_nothing(): void
    {
        foreach ([User::factory()->create(['name' => 'local']), User::factory()->email()->create(['name' => 'emailer'])] as $user) {
            $this->actingAs($user);
            $this->deleteJson('/settings/account', ['confirm' => $user->name])->assertOk();
        }

        $this->assertSame(0, SignInCleanup::query()->count());
    }

    public function test_a_refused_deletion_records_nothing(): void
    {
        $this->enableBilling();
        Http::fake(fn () => throw new ConnectionException('cURL error 28: Operation timed out'));
        $dana = $this->oidcUser();
        $this->subscribe($dana);

        $this->actingAs($dana);
        $this->deleteJson('/settings/account', ['confirm' => 'Dana'])->assertUnprocessable();

        $this->assertSame(0, SignInCleanup::query()->count());
        $this->assertNotNull($dana->fresh());
    }

    public function test_the_tab_lists_pending_entries_oldest_first(): void
    {
        $this->configureOidc();
        $this->actingAs($this->admin);
        $newer = $this->pending(self::ISSUER . '|newer', ['name' => 'Newer', 'created_at' => '2026-11-12 09:00:00']);
        $older = $this->pending(self::ISSUER . '|older', ['name' => 'Older', 'created_at' => '2026-11-10 09:00:00']);

        $this->get('/admin/sign-ins')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Admin')
            ->where('tab', 'sign-ins')
            ->where('oidc', true)
            ->where('signIns.total', 2)
            ->has('signIns.data', 2)
            ->where('signIns.data.0.id', $older->id)
            ->where('signIns.data.0.name', 'Older')
            ->where('signIns.data.0.provider_user_id', 'older')
            ->where('signIns.data.0.last_signed_in_at', '2026-11-01T10:00:00+00:00')
            ->where('signIns.data.0.created_at', '2026-11-10T09:00:00+00:00')
            ->where('signIns.data.1.id', $newer->id));
    }

    public function test_the_tab_is_empty_of_entries_for_live_identities(): void
    {
        $this->configureOidc();
        $this->actingAs($this->admin);
        $this->pending($this->oidcUser()->auth_subject);
        $this->pending(self::ISSUER . '|gone');

        $this->get('/admin/sign-ins')->assertInertia(fn (Assert $page) => $page
            ->where('signIns.total', 1)
            ->where('signIns.data.0.provider_user_id', 'gone'));
    }

    public function test_without_oidc_the_tab_and_its_endpoints_are_absent(): void
    {
        $this->actingAs($this->admin);
        $entry = $this->pending(self::ISSUER . '|gone');

        $this->get('/admin')->assertInertia(fn (Assert $page) => $page->where('oidc', false));
        $this->get('/admin/sign-ins')->assertNotFound();
        $this->get('/admin/sign-ins/export')->assertNotFound();
        $this->deleteJson('/admin/sign-ins')->assertNotFound();
        $this->deleteJson("/admin/sign-ins/{$entry->id}")->assertNotFound();

        $this->assertTrue($entry->fresh() !== null);
        $this->assertSame(0, AdminAuditEntry::query()->count());
    }

    public function test_the_csv_has_the_headers_the_order_and_neutralised_formulas(): void
    {
        $this->configureOidc();
        $this->actingAs($this->admin);
        $this->pending(self::ISSUER . '|later', ['name' => 'Zoe', 'email' => 'zoe@example.com', 'created_at' => '2026-11-12 09:00:00']);
        $this->pending(self::ISSUER . '|first', ['name' => '=Dana', 'email' => '+dana@example.org', 'created_at' => '2026-11-10 09:00:00']);

        $response = $this->get('/admin/sign-ins/export')->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('attachment; filename="sign-ins-to-remove-', (string) $response->headers->get('Content-Disposition'));

        $lines = preg_split('/\r\n|\n/', trim((string) $response->getContent()));
        $this->assertSame(['Name', 'Email', 'Provider user ID', 'Last sign-in', 'Account deleted', 'Deleted by'], str_getcsv($lines[0], ',', '"', ''));
        $this->assertSame(
            ["'=Dana", "'+dana@example.org", 'first', '2026-11-01T10:00:00+00:00', '2026-11-10T09:00:00+00:00', 'user'],
            str_getcsv($lines[1], ',', '"', ''),
        );
        $this->assertSame(['Zoe', 'zoe@example.com', 'later'], array_slice(str_getcsv($lines[2], ',', '"', ''), 0, 3));
    }

    public function test_marking_one_entry_deletes_it_and_keeps_only_its_provider_user_id(): void
    {
        $this->configureOidc();
        $this->actingAs($this->admin);
        $entry = $this->pending(self::ISSUER . '|gone');
        $this->pending(self::ISSUER . '|other');

        $this->deleteJson("/admin/sign-ins/{$entry->id}")->assertOk()->assertJson(['remaining' => 1]);

        $this->assertFalse(SignInCleanup::query()->whereKey($entry->id)->exists());
        $audit = AdminAuditEntry::query()->sole();
        $this->assertSame('sign_in_removed', $audit->action);
        $this->assertSame([null, null, null], [$audit->target_user_id, $audit->target_name, $audit->target_email]);
        $this->assertSame(['count' => 1, 'provider_user_ids' => ['gone']], $audit->details);
        $this->assertStringNotContainsString('Dana', (string) json_encode($audit->details));
        $this->assertStringNotContainsString('dana@example.com', (string) json_encode($audit->details));
    }

    public function test_marking_all_deletes_the_listed_entries_and_leaves_a_live_identity(): void
    {
        $this->configureOidc();
        $this->actingAs($this->admin);
        $live = $this->pending($this->oidcUser()->auth_subject);
        $this->pending(self::ISSUER . '|one', ['created_at' => '2026-11-10 09:00:00']);
        $this->pending(self::ISSUER . '|two', ['created_at' => '2026-11-11 09:00:00']);

        $this->deleteJson('/admin/sign-ins')->assertOk()->assertJson(['remaining' => 0]);

        $this->assertSame([$live->id], SignInCleanup::query()->pluck('id')->all());
        $audit = AdminAuditEntry::query()->sole();
        $this->assertSame(['count' => 2, 'provider_user_ids' => ['one', 'two']], $audit->details);
        $this->assertNull($audit->target_user_id);
    }

    public function test_marking_an_identity_that_has_an_account_is_refused(): void
    {
        $this->configureOidc();
        $this->actingAs($this->admin);
        $entry = $this->pending($this->oidcUser()->auth_subject);

        $this->deleteJson("/admin/sign-ins/{$entry->id}")->assertNotFound();

        $this->assertTrue($entry->fresh() !== null);
        $this->assertSame(0, AdminAuditEntry::query()->count());
    }
}
