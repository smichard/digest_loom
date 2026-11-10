<?php

namespace Tests\Feature\Admin;

use App\Mail\AccountDeleted;
use App\Models\AdminAuditEntry;
use App\Models\Feed;
use App\Models\Subscription;
use App\Models\User;
use App\Models\UserFeed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\InteractsWithBilling;
use Tests\TestCase;

final class AdminActionsTest extends TestCase
{
    use InteractsWithBilling;
    use RefreshDatabase;

    protected User $admin;
    protected User $target;

    protected function setUp(): void
    {
        parent::setUp();
        config(['rss_auth.admin_emails' => 'ops@example.com', 'mail.configured' => true, 'app.url' => 'https://rss.example']);
        Storage::fake('public');
        Mail::fake();
        $this->admin = User::factory()->email()->create(['name' => 'ops', 'email' => 'ops@example.com', 'auth_subject' => 'ops@example.com']);
        $this->target = User::factory()->email()->create(['name' => 'spam', 'email' => 'spam@example.net', 'auth_subject' => 'spam@example.net']);
        $this->actingAs($this->admin);
    }

    protected function entry(): AdminAuditEntry
    {
        return AdminAuditEntry::query()->sole();
    }

    /**
     * @return array<string, array{string, string, array<string, mixed>}>
     */
    public static function actions(): array
    {
        return [
            'suspend' => ['POST', '/suspend', ['reason' => 'Bulk sign-ups']],
            'unsuspend' => ['POST', '/unsuspend', []],
            'grant comp' => ['PUT', '/comp', ['plan' => 'premium']],
            'remove comp' => ['DELETE', '/comp', []],
            'set limit' => ['PUT', '/limits/feeds', ['value' => 1000]],
            'clear limit' => ['DELETE', '/limits/feeds', []],
            'delete' => ['DELETE', '', ['confirm' => 'spam']],
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    #[DataProvider('actions')]
    public function test_regular_user_gets_404_and_nothing_changes(string $method, string $path, array $data): void
    {
        $this->enableBilling();
        $this->target->forceFill(['suspended_at' => now(), 'comp_plan' => 'pro', 'limit_feeds' => 5])->save();
        $this->actingAs(User::factory()->email()->create());

        $this->json($method, "/admin/users/{$this->target->id}{$path}", $data)->assertNotFound();

        $this->assertSame(0, AdminAuditEntry::query()->count());
        $fresh = $this->target->fresh();
        $this->assertNotNull($fresh);
        $this->assertTrue($fresh->isSuspended());
        $this->assertSame('pro', $fresh->comp_plan);
        $this->assertSame(5, $fresh->limit_feeds);
    }

    public function test_recorded_suspension(): void
    {
        $this->postJson("/admin/users/{$this->target->id}/suspend", ['reason' => 'Bulk sign-ups'], ['REMOTE_ADDR' => '203.0.113.7'])
            ->assertOk()
            ->assertJsonPath('account.suspension_reason', 'Bulk sign-ups');

        $this->assertTrue($this->target->fresh()?->isSuspended());
        $entry = $this->entry();
        $this->assertSame('suspended', $entry->action);
        $this->assertSame(['reason' => 'Bulk sign-ups'], $entry->details);
        $this->assertSame('ops@example.com', $entry->admin_email);
        $this->assertSame('ops', $entry->admin_name);
        $this->assertSame($this->target->id, $entry->target_user_id);
        $this->assertSame('spam@example.net', $entry->target_email);
        $this->assertSame('203.0.113.7', $entry->ip);
        $this->assertNotNull($entry->created_at);
    }

    public function test_suspend_needs_a_reason(): void
    {
        $this->postJson("/admin/users/{$this->target->id}/suspend", ['reason' => ''])->assertJsonValidationErrors('reason');

        $this->assertFalse($this->target->fresh()?->isSuspended());
        $this->assertSame(0, AdminAuditEntry::query()->count());
    }

    public function test_unsuspend(): void
    {
        $this->target->forceFill(['suspended_at' => now(), 'suspension_reason' => 'Bulk sign-ups'])->save();

        $this->postJson("/admin/users/{$this->target->id}/unsuspend")->assertOk()->assertJsonPath('account.suspended_at', null);

        $this->assertFalse($this->target->fresh()?->isSuspended());
        $this->assertSame('unsuspended', $this->entry()->action);
        $this->assertSame(['reason' => 'Bulk sign-ups'], $this->entry()->details);
    }

    public function test_unsuspend_an_active_account_is_refused(): void
    {
        $this->postJson("/admin/users/{$this->target->id}/unsuspend")->assertJsonValidationErrors('account');
        $this->assertSame(0, AdminAuditEntry::query()->count());
    }

    public function test_grant_and_remove_a_complimentary_plan(): void
    {
        $this->enableBilling();

        $this->putJson("/admin/users/{$this->target->id}/comp", ['plan' => 'premium'])
            ->assertOk()
            ->assertJsonPath('account.plan', 'Publisher (complimentary)')
            ->assertJsonPath('account.comp_plan', 'premium');
        $this->assertSame('comp_granted', $this->entry()->action);
        $this->assertSame(['field' => 'comp_plan', 'old' => null, 'new' => 'premium'], $this->entry()->details);

        $this->deleteJson("/admin/users/{$this->target->id}/comp")->assertOk()->assertJsonPath('account.plan', 'Starter');
        $this->assertNull($this->target->fresh()?->comp_plan);
        $removed = AdminAuditEntry::query()->latest('id')->first();
        $this->assertSame('comp_removed', $removed?->action);
        $this->assertSame(['field' => 'comp_plan', 'old' => 'premium', 'new' => null], $removed->details);
    }

    public function test_complimentary_plan_only_with_billing(): void
    {
        $this->putJson("/admin/users/{$this->target->id}/comp", ['plan' => 'premium'])->assertNotFound();
        $this->deleteJson("/admin/users/{$this->target->id}/comp")->assertNotFound();
        $this->assertNull($this->target->fresh()?->comp_plan);
    }

    public function test_complimentary_plan_must_be_pro_or_premium(): void
    {
        $this->enableBilling();
        $this->putJson("/admin/users/{$this->target->id}/comp", ['plan' => 'free'])->assertJsonValidationErrors('plan');
    }

    public function test_set_and_clear_a_limit_override(): void
    {
        $this->putJson("/admin/users/{$this->target->id}/limits/ai_generations_per_day", ['value' => 0])
            ->assertOk()
            ->assertJsonPath('account.limits.ai_generations_per_day', 0);
        $this->assertSame(0, $this->target->fresh()?->limit_ai_per_day);
        $this->assertSame('limit_set', $this->entry()->action);
        $this->assertSame(['field' => 'ai_generations_per_day', 'old' => null, 'new' => 0], $this->entry()->details);

        $this->putJson("/admin/users/{$this->target->id}/limits/ai_generations_per_day", ['value' => 50])->assertOk();
        $this->deleteJson("/admin/users/{$this->target->id}/limits/ai_generations_per_day")->assertOk()->assertJsonPath('account.limits.ai_generations_per_day', null);

        $cleared = AdminAuditEntry::query()->latest('id')->first();
        $this->assertSame('limit_cleared', $cleared?->action);
        $this->assertSame(['field' => 'ai_generations_per_day', 'old' => 50, 'new' => null], $cleared->details);
        $this->assertNull($this->target->fresh()?->limit_ai_per_day);
    }

    public function test_limit_value_is_validated(): void
    {
        $this->putJson("/admin/users/{$this->target->id}/limits/feeds", ['value' => -1])->assertJsonValidationErrors('value');
        $this->putJson("/admin/users/{$this->target->id}/limits/colors", ['value' => 1])->assertNotFound();
        $this->deleteJson("/admin/users/{$this->target->id}/limits/feeds")->assertJsonValidationErrors('value');
        $this->assertSame(0, AdminAuditEntry::query()->count());
    }

    public function test_delete_a_subscribed_account(): void
    {
        $this->enableBilling();
        Http::fake(['sandbox-api.paddle.com/subscriptions/*/cancel' => Http::response(['data' => ['status' => 'canceled']])]);
        $this->subscribe($this->target);
        $this->target->forceFill(['email_verified_at' => now()])->save();
        $feed = Feed::factory()->create();
        UserFeed::factory()->for($this->target)->for($feed)->create();

        $this->deleteJson("/admin/users/{$this->target->id}", ['confirm' => 'spam'])->assertOk();

        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/subscriptions/sub_' . $this->target->id . '_test/cancel'));
        $this->assertFalse(User::query()->whereKey($this->target->id)->exists());
        $this->assertSame(0, Subscription::query()->count());
        $this->assertNotNull($feed->fresh()?->followers_lost_at);
        Mail::assertQueued(AccountDeleted::class, fn (AccountDeleted $mail) => $mail->hasTo('spam@example.net'));
        // The admin stays signed in
        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_after_deletion_the_log_keeps_the_entry(): void
    {
        $id = $this->target->id;
        $this->deleteJson("/admin/users/{$id}", ['confirm' => 'spam'])->assertOk();

        $entry = $this->entry();
        $this->assertSame('deleted', $entry->action);
        $this->assertSame($id, $entry->target_user_id);
        $this->assertSame('spam', $entry->target_name);
        $this->assertSame('spam@example.net', $entry->target_email);
    }

    public function test_delete_needs_the_typed_name(): void
    {
        $this->deleteJson("/admin/users/{$this->target->id}", ['confirm' => 'Spam'])->assertJsonValidationErrors('confirm');

        $this->assertTrue(User::query()->whereKey($this->target->id)->exists());
        $this->assertSame(0, AdminAuditEntry::query()->count());
    }

    public function test_paddle_failure_keeps_the_account_and_writes_no_entry(): void
    {
        $this->enableBilling();
        Http::fake(fn () => throw new ConnectionException('cURL error 28: Operation timed out'));
        $this->subscribe($this->target);

        $this->deleteJson("/admin/users/{$this->target->id}", ['confirm' => 'spam'])->assertJsonValidationErrors('subscription');

        $this->assertTrue(User::query()->whereKey($this->target->id)->exists());
        $this->assertSame(0, AdminAuditEntry::query()->count());
    }

    public function test_not_on_yourself(): void
    {
        $this->postJson("/admin/users/{$this->admin->id}/suspend", ['reason' => 'Test'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.account.0', "You can't suspend or delete your own account here.");
        $this->deleteJson("/admin/users/{$this->admin->id}", ['confirm' => 'ops'])
            ->assertJsonPath('errors.account.0', "You can't suspend or delete your own account here.");
        $this->putJson("/admin/users/{$this->admin->id}/limits/feeds", ['value' => 5])->assertJsonValidationErrors('account');

        $this->assertFalse($this->admin->fresh()?->isSuspended());
        $this->assertNull($this->admin->fresh()?->limit_feeds);
        $this->assertSame(0, AdminAuditEntry::query()->count());
    }

    public function test_a_suspended_admin_is_signed_out_like_everyone_else(): void
    {
        $other = User::factory()->email()->create(['email' => 'ops@example.com', 'auth_subject' => 'ops2@example.com']);
        $this->postJson("/admin/users/{$other->id}/suspend", ['reason' => 'Left the team'])->assertOk();

        $this->actingAs($other->refresh())->postJson("/admin/users/{$this->target->id}/suspend", ['reason' => 'x'])->assertUnauthorized();
        $this->assertFalse($this->target->fresh()?->isSuspended());
    }
}
