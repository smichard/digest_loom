<?php

namespace Tests\Feature;

use App\Config\AppSettings;
use App\Models\User;
use App\Share\Network;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class AppSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->actingAsUser();
    }

    protected function settings(): AppSettings
    {
        return app(AppSettings::class);
    }

    public function test_theme_resolves_saved_then_env_then_default(): void
    {
        config(['app.theme' => null]);
        $this->assertEquals('system', $this->settings()->theme());

        config(['app.theme' => ' Dark ']);
        $this->assertEquals('dark', $this->settings()->theme());

        $this->settings()->save(['theme' => 'light']);
        $this->assertEquals('light', $this->settings()->theme());

        $this->user->settings()->where('key', 'theme')->update(['value' => 'blue']);
        $this->assertEquals('dark', $this->settings()->theme());
    }

    public function test_dark_background_resolves_saved_then_env_then_default(): void
    {
        config(['app.dark_background' => null]);
        $this->assertNull($this->settings()->darkBackground());

        config(['app.dark_background' => '123ABC']);
        $this->assertEquals('#123abc', $this->settings()->darkBackground());
        $this->assertNull($this->settings()->savedDarkBackground());

        $this->settings()->save(['dark_background' => '#000']);
        $this->assertEquals('#000', $this->settings()->darkBackground());
        $this->assertEquals('#000', $this->settings()->savedDarkBackground());

        $this->user->settings()->where('key', 'dark_background')->update(['value' => 'red']);
        $this->assertEquals('#123abc', $this->settings()->darkBackground());

        $this->settings()->save(['dark_background' => null]);
        $this->assertEquals(0, $this->user->settings()->count());
        $this->assertEquals('#123abc', $this->settings()->darkBackground());
    }

    public function test_autoplay_defaults_to_off_with_thirty_seconds(): void
    {
        $this->assertFalse($this->settings()->autoplayEnabled());
        $this->assertEquals(30, $this->settings()->autoplayInterval());
        $this->assertNull($this->settings()->autoplaySeconds());

        $this->settings()->save(['autoplay_enabled' => '1', 'autoplay_seconds' => '15']);
        $this->assertTrue($this->settings()->autoplayEnabled());
        $this->assertEquals(15, $this->settings()->autoplaySeconds());

        $this->user->settings()->where('key', 'autoplay_seconds')->update(['value' => '7']);
        $this->assertEquals(30, $this->settings()->autoplaySeconds());

        $this->settings()->save(['autoplay_enabled' => '0']);
        $this->assertNull($this->settings()->autoplaySeconds());
        $this->assertEquals(30, $this->settings()->autoplayInterval());
    }

    public function test_ai_settings_default_to_openai_without_key(): void
    {
        $this->assertEquals('openai', $this->settings()->aiProvider());
        $this->assertEquals('https://api.openai.com/v1', $this->settings()->aiEndpoint());
        $this->assertEquals('gpt-5-mini', $this->settings()->aiModel());
        $this->assertFalse($this->settings()->hasAiApiKey());
        $this->assertEquals(AppSettings::DEFAULT_AI_SYSTEM_PROMPT, $this->settings()->aiSystemPrompt(Network::LinkedIn));
    }

    public function test_effective_endpoint_is_fixed_or_the_trimmed_entered_endpoint(): void
    {
        $this->assertEquals('https://api.openai.com/v1', AppSettings::effectiveEndpoint('openai', 'https://evil.example/v1'));
        $this->assertEquals('https://api.anthropic.com/v1', AppSettings::effectiveEndpoint('anthropic', null));
        $this->assertEquals('http://ollama:11434/v1', AppSettings::effectiveEndpoint('openai_compatible', 'http://ollama:11434/v1/'));
        $this->assertEquals('', AppSettings::effectiveEndpoint('openai_compatible', null));
    }

    public function test_ai_endpoint_is_fixed_except_for_compatible_providers(): void
    {
        $this->settings()->save(['ai_provider' => 'anthropic', 'ai_endpoint' => 'http://localhost:11434/v1']);
        $this->assertEquals('https://api.anthropic.com/v1', $this->settings()->aiEndpoint());
        $this->assertEquals('claude-sonnet-5-5', $this->settings()->aiModel());

        $this->settings()->save(['ai_provider' => 'openai_compatible']);
        $this->assertEquals('http://localhost:11434/v1', $this->settings()->aiEndpoint());
        $this->assertEquals('', $this->settings()->aiModel());

        $this->settings()->save(['ai_provider' => 'unknown']);
        $this->assertEquals('openai', $this->settings()->aiProvider());
    }

    public function test_saved_ai_values_win_over_defaults(): void
    {
        $this->settings()->save(['ai_model' => 'gpt-test', 'ai_api_key' => 'sk-1', 'ai_system_prompt' => 'Be brief.']);

        $this->assertEquals('gpt-test', $this->settings()->aiModel());
        $this->assertEquals('sk-1', $this->settings()->aiApiKey());
        $this->assertTrue($this->settings()->hasAiApiKey());
        $this->assertEquals('Be brief.', $this->settings()->aiSystemPrompt(Network::LinkedIn));
        $this->assertEquals(AppSettings::DEFAULT_THREADS_SYSTEM_PROMPT, $this->settings()->aiSystemPrompt(Network::Threads));
    }

    public function test_share_networks_default_to_linkedin(): void
    {
        $this->assertEquals([Network::LinkedIn], $this->settings()->shareNetworks());

        $this->settings()->save(['share_networks' => 'threads,x,bluesky']);
        $this->assertEquals([Network::Bluesky, Network::Threads], $this->settings()->shareNetworks());

        $this->settings()->save(['share_networks' => 'x']);
        $this->assertEquals([Network::LinkedIn], $this->settings()->shareNetworks());
    }

    public function test_generate_on_add_is_on_unless_saved_off(): void
    {
        $this->assertTrue($this->settings()->generateOnAdd());

        $this->settings()->save(['share_generate_on_add' => '0']);
        $this->assertFalse($this->settings()->generateOnAdd());

        $this->settings()->save(['share_generate_on_add' => '1']);
        $this->assertTrue($this->settings()->generateOnAdd());
    }

    public function test_network_prompts(): void
    {
        $this->assertEquals([Network::Bluesky, Network::LinkedIn, Network::Mastodon, Network::Threads], Network::cases());
        $this->assertEquals('ai_system_prompt', Network::LinkedIn->promptKey());
        $this->assertEquals('ai_system_prompt_bluesky', Network::Bluesky->promptKey());
        $this->assertStringContainsString('at most 300 characters', Network::Bluesky->defaultPrompt());
        $this->assertStringContainsString('at most 500 characters', Network::Mastodon->defaultPrompt());
        $this->assertStringContainsString('at most 500 characters', Network::Threads->defaultPrompt());

        $this->settings()->save(['ai_system_prompt_threads' => 'Threads style.']);
        $this->assertEquals('Threads style.', $this->settings()->aiSystemPrompt(Network::Threads));
        $this->assertEquals(AppSettings::DEFAULT_AI_SYSTEM_PROMPT, $this->settings()->aiSystemPrompt(Network::LinkedIn));
    }

    public function test_mastodon_instance_is_normalized(): void
    {
        $this->assertEquals('', $this->settings()->mastodonInstance());
        $this->assertEquals('https://mastodon.social', AppSettings::normalizeMastodonInstance(' https://Mastodon.social/ '));
        $this->assertEquals('https://social.example:8443', AppSettings::normalizeMastodonInstance('https://social.example:8443'));
        $this->assertNull(AppSettings::normalizeMastodonInstance('http://mastodon.social'));
        $this->assertNull(AppSettings::normalizeMastodonInstance('https://mastodon.social/share'));
        $this->assertNull(AppSettings::normalizeMastodonInstance('https://mastodon.social//'));
    }

    public function test_theme_and_ai_key_are_isolated_between_users(): void
    {
        config(['app.theme' => 'light']);
        $this->settings()->save(['theme' => 'Dark', 'ai_api_key' => 'key-a']);

        $other = User::factory()->create();
        $this->actingAs($other);
        $this->assertEquals('light', $this->settings()->theme());
        $this->assertEquals('', $this->settings()->aiApiKey());
        $this->settings()->save(['ai_api_key' => 'key-b']);

        $this->assertEquals('dark', (new AppSettings($this->user))->theme());
        $this->assertEquals('key-a', (new AppSettings($this->user))->aiApiKey());
        $this->assertEquals('key-b', (new AppSettings($other))->aiApiKey());
    }

    public function test_missing_table_falls_back_to_env(): void
    {
        Schema::drop('settings');
        config(['app.theme' => 'dark', 'app.dark_background' => '#111']);

        $this->assertEquals('dark', $this->settings()->theme());
        $this->assertEquals('#111', $this->settings()->darkBackground());
        $this->assertNull($this->settings()->autoplaySeconds());
    }

    public function test_api_key_is_stored_encrypted(): void
    {
        $this->settings()->save(['ai_api_key' => 'sk-secret-123']);

        $raw = $this->user->settings()->where('key', 'ai_api_key')->value('value');
        $this->assertNotEquals('sk-secret-123', $raw);
        $this->assertStringNotContainsString('sk-secret-123', $raw);
        $this->assertEquals('sk-secret-123', $this->settings()->aiApiKey());
        $this->assertTrue($this->settings()->hasAiApiKey());
        $this->assertFalse($this->settings()->hasUnreadableAiApiKey());
    }

    public function test_api_key_saved_with_another_app_key_is_unreadable(): void
    {
        $this->settings()->save(['ai_api_key' => 'sk-secret-123']);
        $this->useAppKey(self::newAppKey());
        Log::spy();

        $settings = $this->settings();
        $this->assertEquals('', $settings->aiApiKey());
        $this->assertFalse($settings->hasAiApiKey());
        $this->assertTrue($settings->hasUnreadableAiApiKey());

        Log::shouldHaveReceived('warning')->once()->withArgs(fn (string $message, array $context) => $message === 'Stored secret could not be decrypted'
            && $context === ['user_id' => $this->user->id, 'key' => 'ai_api_key']
            && !str_contains(json_encode($context), 'sk-secret-123'));
    }

    public function test_api_key_decrypts_with_a_previous_app_key(): void
    {
        $old = config('app.key');
        $this->settings()->save(['ai_api_key' => 'sk-secret-123']);

        $this->useAppKey(self::newAppKey(), [$old]);

        $this->assertEquals('sk-secret-123', $this->settings()->aiApiKey());
        $this->assertFalse($this->settings()->hasUnreadableAiApiKey());
    }

    public function test_other_settings_stay_plain(): void
    {
        $this->settings()->save(['ai_model' => 'gpt-test', 'theme' => 'dark']);

        $this->assertEquals('gpt-test', $this->user->settings()->where('key', 'ai_model')->value('value'));
        $this->assertEquals('dark', $this->user->settings()->where('key', 'theme')->value('value'));
    }
}
