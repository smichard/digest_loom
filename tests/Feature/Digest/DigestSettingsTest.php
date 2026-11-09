<?php

namespace Tests\Feature\Digest;

use App\Config\AppSettings;
use App\Models\User;
use App\Models\UserFeed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class DigestSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        config(['digest.enabled' => true, 'mail.configured' => true, 'app.url' => 'https://digest.example']);
        $this->user = $this->actingAsUser(User::factory()->create(['email_verified_at' => now()]));
    }

    protected function settings(): AppSettings
    {
        return new AppSettings($this->user->fresh());
    }

    protected function values(array $overrides = []): array
    {
        return array_merge([
            'enabled' => true,
            'frequency' => 'weekly',
            'weekday' => 1,
            'hour' => 7,
            'timezone' => 'Europe/Berlin',
            'tags' => [],
            'ai_summary' => false,
        ], $overrides);
    }

    protected function saveDigest(array $overrides = []): TestResponse
    {
        return $this->putJson('/settings/digest', $this->values($overrides));
    }

    protected function setUpAi(): void
    {
        (new AppSettings($this->user))->save(['ai_provider' => 'openai', 'ai_model' => 'gpt-test', 'ai_api_key' => 'sk-1']);
    }

    public function test_defaults(): void
    {
        $settings = $this->settings();

        $this->assertFalse($settings->digestEnabled());
        $this->assertSame('daily', $settings->digestFrequency());
        $this->assertSame(1, $settings->digestWeekday());
        $this->assertSame(7, $settings->digestHour());
        $this->assertSame('UTC', $settings->digestTimezone());
        $this->assertNull($settings->savedDigestTimezone());
        $this->assertSame([], $settings->digestTags());
        $this->assertFalse($settings->digestAiSummary());
    }

    public function test_invalid_saved_values_fall_back_to_the_defaults(): void
    {
        (new AppSettings($this->user))->save([
            'digest_enabled' => 'yes',
            'digest_frequency' => 'hourly',
            'digest_weekday' => '8',
            'digest_hour' => '24',
            'digest_timezone' => 'Mars/Olympus',
            'digest_tags' => '{not json',
            'digest_ai_summary' => 'true',
        ]);
        $settings = $this->settings();

        $this->assertFalse($settings->digestEnabled());
        $this->assertSame('daily', $settings->digestFrequency());
        $this->assertSame(1, $settings->digestWeekday());
        $this->assertSame(7, $settings->digestHour());
        $this->assertSame('UTC', $settings->digestTimezone());
        $this->assertSame([], $settings->digestTags());
        $this->assertFalse($settings->digestAiSummary());
    }

    public function test_saved_values(): void
    {
        UserFeed::factory()->for($this->user)->create(['tags' => ['news', 'tech']]);
        $this->setUpAi();

        $this->saveDigest(['frequency' => 'weekly', 'weekday' => 5, 'hour' => 0, 'tags' => ['news', 'news'], 'ai_summary' => true])->assertNoContent();
        $settings = $this->settings();

        $this->assertTrue($settings->digestEnabled());
        $this->assertSame('weekly', $settings->digestFrequency());
        $this->assertSame(5, $settings->digestWeekday());
        $this->assertSame(0, $settings->digestHour());
        $this->assertSame('Europe/Berlin', $settings->digestTimezone());
        $this->assertSame(['news'], $settings->digestTags());
        $this->assertTrue($settings->digestAiSummary());
    }

    public function test_turning_off_keeps_the_other_settings(): void
    {
        $this->saveDigest(['hour' => 18])->assertNoContent();
        $this->saveDigest(['enabled' => false, 'hour' => 18])->assertNoContent();

        $this->assertFalse($this->settings()->digestEnabled());
        $this->assertSame(18, $this->settings()->digestHour());
    }

    public function test_invalid_values_are_rejected(): void
    {
        UserFeed::factory()->for($this->user)->create(['tags' => ['news']]);

        $this->saveDigest(['frequency' => 'hourly', 'weekday' => 0, 'hour' => 24, 'timezone' => 'Mars/Olympus', 'tags' => ['other']])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['frequency', 'weekday', 'hour', 'timezone' => 'Choose a time zone from the list.', 'tags.0' => 'Choose tags of your feeds.']);
        $this->saveDigest(['tags' => null])->assertUnprocessable()->assertJsonValidationErrors(['tags']);

        $this->assertFalse($this->settings()->digestEnabled());
    }

    public function test_unverified_email_cannot_turn_the_digest_on(): void
    {
        $this->user->forceFill(['email_verified_at' => null])->save();

        $this->saveDigest()->assertUnprocessable()->assertJsonValidationErrors(['enabled' => 'Add and confirm an email address in Account to receive digests.']);
        $this->assertFalse($this->settings()->digestEnabled());

        // Saving with the digest off still works
        $this->saveDigest(['enabled' => false])->assertNoContent();
    }

    public function test_no_email_cannot_turn_the_digest_on(): void
    {
        $this->user->forceFill(['email' => null])->save();

        $this->saveDigest()->assertUnprocessable()->assertJsonValidationErrors(['enabled']);
    }

    public function test_summary_needs_an_ai_provider(): void
    {
        $this->saveDigest(['ai_summary' => true])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['ai_summary' => 'Set up an AI provider in Social Media to include a summary.']);

        $this->setUpAi();
        $this->saveDigest(['ai_summary' => true])->assertNoContent();
        $this->assertTrue($this->settings()->digestAiSummary());
    }

    public function test_menu_values(): void
    {
        UserFeed::factory()->for($this->user)->create(['tags' => ['news', 'tech'], 'position' => 0]);
        UserFeed::factory()->for($this->user)->create(['tags' => ['tech', 'animals'], 'position' => 1]);
        (new AppSettings($this->user))->save(['digest_tags' => json_encode(['tech', 'gone'])]);

        $this->get('/settings/digest')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Settings')
            ->where('section', 'digest')
            ->where('digest.enabled', false)
            ->where('digest.frequency', 'daily')
            ->where('digest.weekday', 1)
            ->where('digest.hour', 7)
            ->where('digest.timezone', null)
            ->where('digest.tags', ['tech'])
            ->where('digest.available_tags', ['news', 'tech', 'animals'])
            ->where('digest.ai_summary', false)
            ->where('digest.ai_ready', false)
            ->where('digest.email_verified', true)
            ->has('digest.timezones', count(\DateTimeZone::listIdentifiers())));
    }

    public function test_menu_shows_an_unverified_email_and_a_set_up_provider(): void
    {
        $this->user->forceFill(['email_verified_at' => null])->save();
        $this->setUpAi();

        $this->get('/settings/digest')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('digest.email_verified', false)
            ->where('digest.ai_ready', true));
    }

    public function test_an_unreadable_key_is_no_provider(): void
    {
        $this->setUpAi();
        $this->useAppKey(self::newAppKey());

        $this->assertFalse($this->settings()->hasAiProvider());
    }

    public function test_a_local_compatible_server_needs_no_key(): void
    {
        (new AppSettings($this->user))->save(['ai_provider' => 'openai_compatible', 'ai_endpoint' => 'http://ollama:11434/v1', 'ai_model' => 'llama3']);

        $this->assertTrue($this->settings()->hasAiProvider());
    }

    public function test_installation_without_digests_has_no_menu(): void
    {
        config(['digest.enabled' => false]);

        $this->get('/settings/digest')->assertNotFound();
        $this->saveDigest()->assertNotFound();
        $this->get('/settings')->assertOk()->assertInertia(fn (Assert $page) => $page->where('digest', null));
        $this->assertFalse($this->settings()->digestEnabled());
    }

    public function test_no_menu_without_mail(): void
    {
        config(['mail.configured' => false]);

        $this->get('/settings/digest')->assertNotFound();
        $this->get('/settings')->assertOk()->assertInertia(fn (Assert $page) => $page->where('digest', null));
    }

    public function test_save_needs_a_csrf_token(): void
    {
        $this->app['env'] = 'production';

        $this->put('/settings/digest', $this->values())->assertStatus(419);
        $this->assertFalse($this->settings()->digestEnabled());
    }
}
