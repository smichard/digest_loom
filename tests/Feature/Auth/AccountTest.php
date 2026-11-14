<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class AccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_menu_shows_name_and_method_and_no_feed_url(): void
    {
        $this->actingAsUser(User::factory()->create(['name' => 'admin']));

        $this->get('/settings/account')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('section', 'account')
            ->where('account.name', 'admin')
            ->where('account.method', 'Local account')
            // The personal feed lives in the Favorites menu
            ->missing('account.feed_url'));
    }

    public function test_oidc_users_see_the_button_label_as_method(): void
    {
        config(['rss_auth.oidc.button_label' => 'Sign in with Authelia']);
        $this->actingAsUser(User::factory()->oidc()->create());

        $this->get('/settings/account')->assertInertia(fn (Assert $page) => $page->where('account.method', 'Sign in with Authelia'));
    }

    public function test_regenerating_replaces_the_feed_url(): void
    {
        $user = $this->actingAsUser();
        $old = $user->feed_token;

        $response = $this->postJson('/settings/account/feed-token')->assertOk();

        $new = $user->refresh()->feed_token;
        $this->assertNotEquals($old, $new);
        $response->assertJson(['feed_url' => url('favorites') . '?token=' . $new]);
        $this->get('/favorites?token=' . $old)->assertNotFound();
        $this->get('/favorites?token=' . $new)->assertOk();
    }

    public function test_posts_pages_do_not_carry_the_signed_in_user(): void
    {
        $this->actingAsUser(User::factory()->create(['name' => 'Alice Reader']));

        $this->get('/')->assertInertia(fn (Assert $page) => $page->missing('user'));
        $this->get('/starred')->assertInertia(fn (Assert $page) => $page->missing('user'));
        $this->get('/settings/account')->assertInertia(fn (Assert $page) => $page->where('account.name', 'Alice Reader'));
    }
}
