<?php

namespace Tests\Feature\Auth;

use App\Config\AppSettings;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class AccountTimezoneTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->actingAsUser(User::factory()->create());
    }

    protected function settings(): AppSettings
    {
        return new AppSettings($this->user->fresh());
    }

    public function test_a_valid_zone_is_saved_for_the_account(): void
    {
        $this->putJson('/settings/account/timezone', ['timezone' => 'Europe/Berlin'])->assertNoContent();

        $this->assertSame('Europe/Berlin', $this->settings()->timezone());
        $this->assertSame('Europe/Berlin', $this->settings()->savedTimezone());
    }

    public function test_an_invalid_zone_is_refused_and_the_saved_zone_stays(): void
    {
        $this->putJson('/settings/account/timezone', ['timezone' => 'Europe/Berlin'])->assertNoContent();

        $this->putJson('/settings/account/timezone', ['timezone' => 'Mars/Olympus'])
            ->assertUnprocessable()->assertJsonValidationErrors(['timezone' => 'Choose a time zone from the list.']);
        $this->putJson('/settings/account/timezone', [])->assertUnprocessable();

        $this->assertSame('Europe/Berlin', $this->settings()->timezone());
    }

    public function test_an_unsaved_zone_defaults_to_utc_and_is_null_for_the_menu(): void
    {
        $this->assertSame('UTC', $this->settings()->timezone());
        $this->assertNull($this->settings()->savedTimezone());
    }

    public function test_an_unknown_saved_zone_falls_back_to_utc(): void
    {
        $this->settings()->save(['timezone' => 'Mars/Olympus']);

        $this->assertSame('UTC', $this->settings()->timezone());
        $this->assertNull($this->settings()->savedTimezone());
    }

    public function test_the_account_menu_has_the_zone_and_the_list(): void
    {
        $this->settings()->save(['timezone' => 'Asia/Tokyo']);

        $this->get('/settings/account')->assertInertia(fn (Assert $page) => $page
            ->where('account.timezone', 'Asia/Tokyo')
            ->has('account.timezones', fn (Assert $zones) => $zones->etc()));
    }

    public function test_the_zone_needs_a_signed_in_user(): void
    {
        auth()->logout();

        $this->putJson('/settings/account/timezone', ['timezone' => 'UTC'])->assertUnauthorized();
    }
}
