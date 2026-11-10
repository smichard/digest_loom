<?php

namespace Tests\Feature\Admin;

use App\Auth\Admins;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\LimitRememberedSessions;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class AdministratorsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['rss_auth.admin_emails' => 'Ops@Example.com, other@example.com']);
        // A route behind the console's middleware, independent of the console's own routes
        Route::middleware(['web', 'auth', 'auth.session', LimitRememberedSessions::class, EnsureAdmin::class])
            ->get('/admin-probe', fn () => 'console');
    }

    protected function isAdmin(User $user): bool
    {
        return Gate::forUser($user)->allows('admin');
    }

    public function test_admin_by_verified_email_case_insensitively(): void
    {
        $user = User::factory()->email()->create(['email' => 'ops@example.com', 'auth_subject' => 'ops@example.com']);

        $this->assertTrue($this->isAdmin($user));
        $this->actingAs($user)->get('/admin-probe')->assertOk()->assertSee('console');
    }

    public function test_unverified_email_is_not_admin(): void
    {
        $email = User::factory()->email()->create(['email' => 'ops@example.com', 'auth_subject' => 'ops@example.com', 'email_verified_at' => null]);
        $oidc = User::factory()->oidc()->create(['email' => 'other@example.com']);

        $this->assertFalse($this->isAdmin($email));
        $this->assertFalse($this->isAdmin($oidc));
        $this->actingAs($email)->get('/admin-probe')->assertNotFound();
    }

    public function test_removed_from_the_list_gets_404_after_a_restart(): void
    {
        $user = User::factory()->email()->create(['email' => 'ops@example.com', 'auth_subject' => 'ops@example.com']);
        $this->actingAs($user)->get('/admin-probe')->assertOk();

        config(['rss_auth.admin_emails' => 'other@example.com']);
        // A restart starts a new process, which parses the list again
        $this->app->forgetInstance(Admins::class);

        $this->actingAs($user)->get('/admin-probe')->assertNotFound();
    }

    public function test_local_account_is_admin(): void
    {
        $user = User::factory()->create(['email' => null]);

        $this->assertTrue($this->isAdmin($user));
        $this->actingAs($user)->get('/admin-probe')->assertOk();
    }

    public function test_oidc_admin_flag_makes_an_admin(): void
    {
        $this->assertTrue($this->isAdmin(User::factory()->oidc()->create(['oidc_admin' => true])));
        $this->assertFalse($this->isAdmin(User::factory()->oidc()->create(['oidc_admin' => false])));
        // Only for OIDC accounts: the flag of another account means nothing
        $this->assertFalse($this->isAdmin(User::factory()->email()->create(['oidc_admin' => true])));
    }

    public function test_regular_user_gets_404(): void
    {
        $this->actingAs(User::factory()->email()->create())->get('/admin-probe')->assertNotFound();
        $this->actingAs(User::factory()->email()->create())->getJson('/admin-probe')->assertNotFound();
    }

    public function test_settings_link_only_for_admins(): void
    {
        $this->actingAs(User::factory()->create())->get('/settings')
            ->assertInertia(fn (Assert $page) => $page->component('Settings')->where('admin', true));

        $this->actingAs(User::factory()->email()->create())->get('/settings')
            ->assertInertia(fn (Assert $page) => $page->component('Settings')->where('admin', false));
    }
}
