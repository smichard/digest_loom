<?php

namespace Tests\Feature\Favorites;

use App\Billing\Entitlements;
use App\Billing\Plan;
use App\Models\FavoritesPage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\InteractsWithBilling;
use Tests\TestCase;

final class FavoritesSettingsTest extends TestCase
{
    use InteractsWithBilling;
    use RefreshDatabase;

    protected const string NOTE = 'The favorites page is part of Pro.';

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'https://digest.example']);
        $this->user = $this->actingAsUser(User::factory()->create(['email_verified_at' => now()]));
    }

    protected function save(array $values = [])
    {
        return $this->putJson('/settings/favorites', ['is_public' => true, 'feed_public' => false, 'layout' => 'list', ...$values]);
    }

    public function test_the_table_and_its_rollback(): void
    {
        $this->assertTrue(Schema::hasColumns('favorites_pages', ['user_id', 'public_id', 'is_public', 'feed_public', 'layout']));

        $migration = require database_path('migrations/2026_11_26_000000_create_favorites_pages_table.php');
        $migration->down();
        $this->assertFalse(Schema::hasTable('favorites_pages'));
        $migration->up();
        $this->assertTrue(Schema::hasTable('favorites_pages'));
    }

    public function test_the_id_has_twelve_lower_case_letters_and_digits_and_is_unique(): void
    {
        $ids = [];
        foreach (range(1, 30) as $i) {
            $id = FavoritesPage::newPublicId();
            $this->assertMatchesRegularExpression('/^[a-z0-9]{12}$/', $id);
            $ids[$id] = true;
        }
        $this->assertGreaterThan(25, count($ids));

        $page = FavoritesPage::query()->create(['user_id' => $this->user->id]);
        $page->ensurePublicId();
        $this->assertMatchesRegularExpression('/^[a-z0-9]{12}$/', $page->public_id);
        $other = FavoritesPage::query()->create(['user_id' => User::factory()->create()->id]);
        $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);
        $other->forceFill(['public_id' => $page->public_id])->save();
    }

    public function test_the_feature_per_plan(): void
    {
        $this->assertFalse(Entitlements::plan(Plan::FREE)->has('favorites_page'));
        $this->assertTrue(Entitlements::plan(Plan::PRO)->has('favorites_page'));
        $this->assertTrue(Entitlements::plan(Plan::PREMIUM)->has('favorites_page'));
        $this->assertTrue(Entitlements::plan(Plan::SELF_HOSTED)->has('favorites_page'));
        $this->assertContains('Public favorites page and feed', Entitlements::plan(Plan::PRO)->featureLabels());
        $this->assertNotContains('Public favorites page and feed', Entitlements::plan(Plan::FREE)->featureLabels());
    }

    public function test_save_makes_the_id_the_first_time_the_page_is_on(): void
    {
        $this->save(['is_public' => false])->assertOk()->assertJson(['is_public' => false, 'page_url' => null]);
        $this->assertNull($this->user->fresh()->favoritesPage->public_id);

        $response = $this->save(['is_public' => true, 'feed_public' => true, 'layout' => 'two-column'])->assertOk();

        $page = $this->user->fresh()->favoritesPage;
        $this->assertMatchesRegularExpression('/^[a-z0-9]{12}$/', $page->public_id);
        $this->assertSame('two-column', $page->layout);
        $this->assertTrue($page->feed_public);
        $response->assertJsonPath('page_url', fn ($url) => str_ends_with($url, '/' . $page->public_id . '/favorites'))
            ->assertJsonPath('feed_url', fn ($url) => str_ends_with($url, '/' . $page->public_id . '/favorites.xml'));
    }

    public function test_the_grid_layout_is_accepted_and_another_value_refused(): void
    {
        $this->save(['is_public' => true, 'feed_public' => false, 'layout' => 'grid'])->assertOk();
        $this->assertSame('grid', $this->user->fresh()->favoritesPage->layout);

        $this->save(['is_public' => true, 'feed_public' => false, 'layout' => 'masonry'])->assertUnprocessable();
        $this->assertSame('grid', $this->user->fresh()->favoritesPage->layout);
    }

    public function test_the_id_stays_the_same_after_off_and_on(): void
    {
        $this->save()->assertOk();
        $id = $this->user->fresh()->favoritesPage->public_id;

        $this->save(['is_public' => false])->assertOk();
        $this->save(['is_public' => true])->assertOk();

        $this->assertSame($id, $this->user->fresh()->favoritesPage->public_id);
        $this->assertSame(1, FavoritesPage::query()->where('user_id', $this->user->id)->count());
    }

    public function test_saving_only_the_feed_makes_the_id_and_turning_the_page_on_later_keeps_it(): void
    {
        $this->save(['is_public' => false, 'feed_public' => true])->assertOk()
            ->assertJsonPath('page_url', null)
            ->assertJsonPath('feed_url', fn ($url) => str_ends_with($url, '/favorites.xml'));
        $id = $this->user->fresh()->favoritesPage->public_id;
        $this->assertMatchesRegularExpression('/^[a-z0-9]{12}$/', $id);

        $this->save(['is_public' => true, 'feed_public' => true])->assertOk()
            ->assertJsonPath('page_url', fn ($url) => str_ends_with($url, '/' . $id . '/favorites'));
        $this->assertSame($id, $this->user->fresh()->favoritesPage->public_id);
    }

    public function test_an_address_is_gone_once_its_switch_is_saved_off(): void
    {
        $this->save(['is_public' => true, 'feed_public' => true])->assertOk();
        $this->save(['is_public' => false, 'feed_public' => true])->assertOk()->assertJsonPath('page_url', null)->assertJsonPath('feed_url', fn ($url) => $url !== null);
        $this->save(['is_public' => true, 'feed_public' => false])->assertOk()->assertJsonPath('feed_url', null)->assertJsonPath('page_url', fn ($url) => $url !== null);
    }

    public function test_an_invalid_layout_is_refused_and_the_saved_one_stays(): void
    {
        $this->save(['layout' => 'cards'])->assertOk();

        $this->save(['layout' => 'gallery'])->assertUnprocessable()->assertJsonValidationErrors(['layout' => 'Choose a layout from the list.']);
        $this->save(['layout' => ''])->assertUnprocessable();

        $this->assertSame('cards', $this->user->fresh()->favoritesPage->layout);
    }

    public function test_the_switches_are_required_booleans(): void
    {
        $this->putJson('/settings/favorites', ['layout' => 'list'])->assertUnprocessable()->assertJsonValidationErrors(['is_public', 'feed_public']);
    }

    public function test_guests_are_refused(): void
    {
        auth()->logout();

        $this->putJson('/settings/favorites', [])->assertUnauthorized();
    }

    public function test_starter_is_refused_and_a_downgrade_keeps_the_values(): void
    {
        $this->enableBilling();
        $subscription = $this->subscribe($this->user, 'pro');
        $this->save(['layout' => 'cards', 'feed_public' => true])->assertOk();
        $id = $this->user->fresh()->favoritesPage->public_id;

        // Starter: back to no subscription
        $subscription->delete();
        app(Entitlements::class)->forget($this->user->id);
        $this->save(['is_public' => false, 'layout' => 'list'])->assertUnprocessable()->assertJsonPath('errors.favorites_page.0', self::NOTE);

        $page = $this->user->fresh()->favoritesPage;
        $this->assertTrue($page->is_public);
        $this->assertSame('cards', $page->layout);
        $this->assertSame($id, $page->public_id);

        $this->get('/settings/favorites')->assertOk()->assertInertia(fn (Assert $inertia) => $inertia
            ->where('favorites.available', false)->where('favorites.upgrade', self::NOTE)->where('favorites.layout', 'cards'));
    }

    public function test_the_menu_props_on_a_plan_with_the_page(): void
    {
        $this->get('/settings/favorites')->assertOk()->assertInertia(fn (Assert $inertia) => $inertia
            ->where('favorites.available', true)->where('favorites.upgrade', null)->where('favorites.is_public', false)
            ->where('favorites.layout', 'list')->where('favorites.layouts', ['list', 'cards', 'two-column', 'grid'])->where('favorites.page_url', null)
            ->where('favorites.feed_url', null)
            ->where('favorites.personal_feed_url', fn ($url) => str_contains($url, '/favorites?token=' . $this->user->feed_token)));
    }

    public function test_the_menu_props_for_a_feed_without_the_page(): void
    {
        $this->save(['is_public' => false, 'feed_public' => true])->assertOk();
        $id = $this->user->fresh()->favoritesPage->public_id;

        $this->get('/settings/favorites')->assertOk()->assertInertia(fn (Assert $inertia) => $inertia
            ->where('favorites.is_public', false)->where('favorites.feed_public', true)->where('favorites.page_url', null)
            ->where('favorites.feed_url', fn ($url) => str_ends_with($url, '/' . $id . '/favorites.xml')));
    }
}
