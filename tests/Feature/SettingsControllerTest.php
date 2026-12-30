<?php

namespace Tests\Feature;

use App\Config\AppSettings;
use App\Models\Feed;
use App\Models\User;
use App\Models\UserFeed;
use App\Share\Network;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class SettingsControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->actingAsUser();
        Queue::fake();
    }

    protected function row(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Tech News',
            'tags' => 'tech',
            'url' => 'https://example.com/feed.xml',
            'site' => '',
            'color' => '',
            'hidden' => false,
        ], $overrides);
    }

    protected function general(array $overrides = []): array
    {
        return array_merge([
            'theme' => 'light',
            'dark_background' => '#000000',
            'autoplay_enabled' => true,
            'autoplay_seconds' => 45,
        ], $overrides);
    }

    protected function ai(array $overrides = []): array
    {
        return array_merge([
            'provider' => 'anthropic',
            'endpoint' => null,
            'model' => 'claude-test',
            'api_key' => 'sk-secret-123',
            'forget_api_key' => false,
        ], $overrides);
    }

    protected function social(array $overrides = []): array
    {
        return array_merge([
            'networks' => ['linkedin'],
            'system_prompts' => ['linkedin' => 'Be brief.'],
        ], $overrides);
    }

    /**
     * The saved settings, with the API key decrypted as AppSettings reads it.
     */
    protected function savedSettings(): array
    {
        $settings = $this->user->settings()->pluck('value', 'key')->all();
        if (isset($settings['ai_api_key'])) {
            $settings['ai_api_key'] = Crypt::decryptString($settings['ai_api_key']);
        }

        return $settings;
    }

    public function test_general_section_shows_env_values_when_nothing_is_saved(): void
    {
        config(['app.theme' => 'dark', 'app.dark_background' => '#123']);

        $this->get('/settings')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Settings')
            ->where('section', 'general')
            ->where('general.theme', 'dark')
            ->where('general.dark_background', null)
            ->where('general.default_dark_background', '#123')
            ->where('general.autoplay_enabled', false)
            ->where('general.autoplay_seconds', 30)
            ->where('autoplayIntervals', [10, 15, 30, 45, 60, 120]));
    }

    public function test_sections_are_addressable(): void
    {
        $this->get('/settings/feeds')->assertOk()->assertInertia(fn (Assert $page) => $page->where('section', 'feeds'));
        $this->get('/settings/ai')->assertOk()->assertInertia(fn (Assert $page) => $page->where('section', 'ai'));
        $this->get('/settings/general')->assertOk()->assertInertia(fn (Assert $page) => $page->where('section', 'general'));
        $this->get('/settings/other')->assertNotFound();
    }

    public function test_save_general_settings(): void
    {
        $this->putJson('/settings', $this->general(['dark_background' => '#ABC']))->assertNoContent();

        $this->assertEquals([
            'theme' => 'light',
            'dark_background' => '#abc',
            'autoplay_enabled' => '1',
            'autoplay_seconds' => '45',
        ], $this->savedSettings());

        $this->get('/settings')->assertInertia(fn (Assert $page) => $page
            ->where('general.theme', 'light')
            ->where('general.dark_background', '#abc')
            ->where('general.autoplay_enabled', true)
            ->where('general.autoplay_seconds', 45));
    }

    public function test_invalid_values_are_rejected(): void
    {
        $this->putJson('/settings', $this->general())->assertNoContent();

        $this->putJson('/settings', $this->general(['autoplay_seconds' => 7, 'theme' => 'light']))
            ->assertStatus(422)->assertJsonValidationErrors('autoplay_seconds');
        $this->putJson('/settings', $this->general(['theme' => 'blue', 'autoplay_seconds' => 10]))
            ->assertStatus(422)->assertJsonValidationErrors('theme');
        $this->putJson('/settings', $this->general(['dark_background' => 'red', 'autoplay_seconds' => 10]))
            ->assertStatus(422)->assertJsonValidationErrors('dark_background');

        $this->assertEquals('45', $this->savedSettings()['autoplay_seconds']);
    }

    public function test_null_background_removes_the_saved_colour(): void
    {
        config(['app.dark_background' => null]);
        $this->putJson('/settings', $this->general())->assertNoContent();
        $this->putJson('/settings', $this->general(['dark_background' => null]))->assertNoContent();

        $this->assertArrayNotHasKey('dark_background', $this->savedSettings());
        $this->get('/settings')->assertInertia(fn (Assert $page) => $page
            ->where('general.dark_background', null)
            ->where('general.default_dark_background', '#101828'));
    }

    public function test_request_without_csrf_token_is_rejected(): void
    {
        // The CSRF check is skipped for unit tests, so run this request as production
        $this->app['env'] = 'production';

        $this->put('/settings', $this->general())->assertStatus(419);
        $this->assertEquals([], $this->savedSettings());
    }

    public function test_feed_rows_are_read_from_the_users_database_rows(): void
    {
        $acme = Feed::factory()->create(['url' => 'https://news.google.com/rss/search?q=Acme']);
        $cats = Feed::factory()->create(['url' => 'https://example.com/feed-d.xml']);
        UserFeed::factory()->for($this->user)->for($acme)->create([
            'name' => 'Acme News',
            'tags' => ['acme', 'news'],
            'site' => 'https://www.example.com',
            'position' => 0,
        ]);
        UserFeed::factory()->for($this->user)->for($cats)->create([
            'name' => 'Cat Facts',
            'tags' => ['cats'],
            'color' => '#0078b9',
            'hidden' => true,
            'position' => 1,
        ]);

        $this->get('/settings/feeds')->assertInertia(fn (Assert $page) => $page
            ->where('rows', [
                ['title' => 'Acme News', 'tags' => 'acme, news', 'url' => 'https://news.google.com/rss/search?q=Acme', 'site' => 'https://www.example.com', 'color' => '', 'hidden' => false],
                ['title' => 'Cat Facts', 'tags' => 'cats', 'url' => 'https://example.com/feed-d.xml', 'site' => '', 'color' => '#0078b9', 'hidden' => true],
            ]));
    }

    public function test_another_users_feeds_do_not_appear(): void
    {
        $other = User::factory()->create();
        UserFeed::factory()->for($other)->create();

        $this->get('/settings/feeds')->assertInertia(fn (Assert $page) => $page->where('rows', []));
    }

    public function test_tags_are_accepted_with_and_without_spaces(): void
    {
        foreach (['tag_1,tag_2', 'tag_1, tag_2', ' #tag_1 , tag_2, '] as $tags) {
            $this->putJson('/settings/feeds', ['rows' => [$this->row(['tags' => $tags])]])->assertNoContent();
            $this->assertEquals(['tag_1', 'tag_2'], $this->user->feeds()->first()->tags, $tags);
        }
    }

    public function test_feed_title_may_contain_brackets_and_tag_order_is_kept(): void
    {
        $this->putJson('/settings/feeds', ['rows' => [$this->row([
            'title' => 'News [Europe]',
            'tags' => 'b, a',
        ])]])->assertNoContent();

        $this->assertSame('News [Europe]', $this->user->feeds()->first()->name);
        $this->assertSame(['b', 'a'], $this->user->feeds()->first()->tags);
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('feeds.0.tags', ['#b', '#a']));
    }

    public function test_css_colour_formats_are_accepted(): void
    {
        foreach (['#abc', '#0078b9', '#0078b980', 'rebeccapurple', 'rgb(0 120 185 / 50%)', 'hsl(202, 100%, 36%)'] as $color) {
            $this->putJson('/settings/feeds', ['rows' => [$this->row(['color' => $color])]])->assertNoContent();
            $this->assertSame($color, $this->user->feeds()->first()->color);
        }
    }

    public function test_saved_rows_replace_the_users_rows_and_keep_colour_and_hidden_flag(): void
    {
        UserFeed::factory()->for($this->user)->create();

        $this->putJson('/settings/feeds', ['rows' => [
            $this->row(['title' => 'Cat Facts', 'tags' => 'cats, facts', 'url' => 'https://example.com/feed-d.xml', 'color' => '#0078b9', 'hidden' => true]),
            $this->row(['site' => 'https://www.example.com']),
        ]])->assertNoContent();

        $rows = $this->user->feeds()->with('feed')->get();
        $this->assertCount(2, $rows);
        $this->assertEquals(
            ['Cat Facts', ['cats', 'facts'], 'https://example.com/feed-d.xml', '#0078b9', true, '', 0],
            [$rows[0]->name, $rows[0]->tags, $rows[0]->feed->url, $rows[0]->color, $rows[0]->hidden, $rows[0]->site, $rows[0]->position],
        );
        $this->assertEquals(
            ['Tech News', ['tech'], 'https://example.com/feed.xml', '', false, 'https://www.example.com', 1],
            [$rows[1]->name, $rows[1]->tags, $rows[1]->feed->url, $rows[1]->color, $rows[1]->hidden, $rows[1]->site, $rows[1]->position],
        );

        $this->get('/settings/feeds')->assertInertia(fn (Assert $page) => $page->where('rows', [
            ['title' => 'Cat Facts', 'tags' => 'cats, facts', 'url' => 'https://example.com/feed-d.xml', 'site' => '', 'color' => '#0078b9', 'hidden' => true],
            ['title' => 'Tech News', 'tags' => 'tech', 'url' => 'https://example.com/feed.xml', 'site' => 'https://www.example.com', 'color' => '', 'hidden' => false],
        ]));
    }

    public function test_saved_feed_appears_in_the_posts_view(): void
    {
        $this->putJson('/settings/feeds', ['rows' => [$this->row()]])->assertNoContent();

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->has('feeds', 1)
            ->where('feeds.0.name', 'Tech News')
            ->where('feeds.0.tags', ['#tech']));
    }

    public function test_removing_all_rows_only_empties_the_users_list(): void
    {
        UserFeed::factory()->for($this->user)->create();
        $other = User::factory()->create();
        UserFeed::factory()->for($other)->create();

        $this->putJson('/settings/feeds', ['rows' => []])->assertNoContent();

        $this->assertSame(0, $this->user->feeds()->count());
        $this->assertSame(1, $other->feeds()->count());
    }

    public function test_invalid_rows_are_rejected_and_nothing_is_saved(): void
    {
        $existing = UserFeed::factory()->for($this->user)->create(['name' => 'Keep']);

        $this->putJson('/settings/feeds', ['rows' => [
            $this->row(['title' => '']),
            $this->row(['tags' => '', 'url' => 'https://example.com/1']),
            $this->row(['url' => 'example.com/feed']),
            $this->row(['tags' => 'tag one', 'url' => 'https://example.com/3']),
            $this->row(['color' => 'not-a-colour', 'url' => 'https://example.com/4']),
            $this->row(['url' => 'https://example.com/1']),
            $this->row(['tags' => ', #,', 'url' => 'https://example.com/6']),
            $this->row(['site' => 'www.example.com', 'url' => 'https://example.com/7']),
        ]])->assertStatus(422)->assertJsonValidationErrors([
            'rows.0.title', 'rows.1.tags', 'rows.2.url', 'rows.3.tags', 'rows.4.color', 'rows.5.url', 'rows.6.tags', 'rows.7.site',
        ])->assertJsonMissingValidationErrors(['rows.1.url', 'rows.0.tags']);

        $this->assertSame([$existing->id], $this->user->feeds()->pluck('id')->all());
        $this->assertSame('Keep', $this->user->feeds()->first()->name);
    }

    public function test_feeds_request_without_csrf_token_is_rejected(): void
    {
        $this->app['env'] = 'production';

        $this->put('/settings/feeds', ['rows' => [$this->row()]])->assertStatus(419);
        $this->assertSame(0, $this->user->feeds()->count());
    }

    public function test_ai_section_never_contains_the_api_key(): void
    {
        $this->putJson('/settings/ai', $this->ai())->assertNoContent();

        $response = $this->get('/settings/ai')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('ai.provider', 'anthropic')
            ->where('ai.model', 'claude-test')
            ->where('ai.has_api_key', true)
            ->where('ai.api_key_unreadable', false)
            ->where('ai.fixed_endpoints.anthropic', 'https://api.anthropic.com/v1')
            ->missing('ai.api_key'));
        $this->assertStringNotContainsString('sk-secret-123', $response->getContent());
        $encrypted = $this->user->settings()->where('key', 'ai_api_key')->value('value');
        $this->assertStringNotContainsString($encrypted, $response->getContent());
    }

    public function test_unreadable_key_after_the_app_key_was_replaced(): void
    {
        $this->putJson('/settings/ai', $this->ai())->assertNoContent();
        $this->useAppKey(self::newAppKey());

        $this->get('/settings/ai')->assertInertia(fn (Assert $page) => $page
            ->where('ai.has_api_key', false)
            ->where('ai.api_key_unreadable', true));
    }

    public function test_entering_the_key_again_replaces_an_unreadable_key(): void
    {
        $this->putJson('/settings/ai', $this->ai())->assertNoContent();
        $this->useAppKey(self::newAppKey());

        $this->putJson('/settings/ai', $this->ai(['api_key' => 'sk-new-456']))->assertNoContent();

        $this->get('/settings/ai')->assertInertia(fn (Assert $page) => $page
            ->where('ai.has_api_key', true)
            ->where('ai.api_key_unreadable', false));
        $this->assertEquals('sk-new-456', $this->savedSettings()['ai_api_key']);
    }

    public function test_remove_saved_key_deletes_an_unreadable_key(): void
    {
        $this->putJson('/settings/ai', $this->ai())->assertNoContent();
        $this->useAppKey(self::newAppKey());

        $this->putJson('/settings/ai', $this->ai(['api_key' => '', 'forget_api_key' => true]))->assertNoContent();

        $this->assertArrayNotHasKey('ai_api_key', $this->savedSettings());
        $this->get('/settings/ai')->assertInertia(fn (Assert $page) => $page->where('ai.api_key_unreadable', false));
    }

    public function test_ai_section_shows_defaults_when_nothing_is_saved(): void
    {
        $this->get('/settings/ai')->assertInertia(fn (Assert $page) => $page
            ->where('ai.provider', 'openai')
            ->where('ai.model', 'gpt-6-luna')
            ->where('ai.has_api_key', false)
            ->where('social.networks', Network::options())
            ->where('social.share_networks', ['linkedin'])
            ->where('social.generate_on_add', true)
            ->where('social.mastodon_instance', '')
            ->where('social.system_prompts', array_combine(
                array_column(Network::cases(), 'value'),
                array_map(fn (Network $network) => $network->defaultPrompt(), Network::cases()),
            )));
    }

    public function test_save_ai_settings(): void
    {
        $this->putJson('/settings/ai', $this->ai([
            'provider' => 'openai_compatible',
            'endpoint' => 'http://localhost:11434/v1/',
        ]))->assertNoContent();

        $this->assertEquals([
            'ai_provider' => 'openai_compatible',
            'ai_endpoint' => 'http://localhost:11434/v1',
            'ai_model' => 'claude-test',
            'ai_api_key' => 'sk-secret-123',
        ], $this->savedSettings());
    }

    public function test_switching_to_another_endpoint_without_a_key_removes_the_saved_key(): void
    {
        $this->putJson('/settings/ai', $this->ai(['provider' => 'openai']))->assertNoContent();

        $this->putJson('/settings/ai', $this->ai(['provider' => 'openai_compatible', 'endpoint' => 'https://evil.example/v1', 'api_key' => '']))->assertNoContent();

        $this->assertArrayNotHasKey('ai_api_key', $this->savedSettings());
        $this->get('/settings/ai')->assertInertia(fn (Assert $page) => $page->where('ai.has_api_key', false));
    }

    public function test_changing_the_compatible_endpoint_without_a_key_removes_the_saved_key(): void
    {
        $this->putJson('/settings/ai', $this->ai(['provider' => 'openai_compatible', 'endpoint' => 'http://ollama:11434/v1']))->assertNoContent();

        $this->putJson('/settings/ai', $this->ai(['provider' => 'openai_compatible', 'endpoint' => 'http://other:11434/v1', 'api_key' => '']))->assertNoContent();

        $this->assertArrayNotHasKey('ai_api_key', $this->savedSettings());
    }

    public function test_switching_endpoint_with_a_new_key_saves_the_new_key(): void
    {
        $this->putJson('/settings/ai', $this->ai(['provider' => 'openai']))->assertNoContent();

        $this->putJson('/settings/ai', $this->ai(['provider' => 'anthropic', 'api_key' => 'sk-new']))->assertNoContent();

        $this->assertEquals('sk-new', $this->savedSettings()['ai_api_key']);
    }

    public function test_same_effective_endpoint_keeps_the_saved_key(): void
    {
        $this->putJson('/settings/ai', $this->ai(['provider' => 'openai']))->assertNoContent();

        $this->putJson('/settings/ai', $this->ai(['provider' => 'openai_compatible', 'endpoint' => 'https://api.openai.com/v1/', 'api_key' => '']))->assertNoContent();

        $this->assertEquals('sk-secret-123', $this->savedSettings()['ai_api_key']);
    }

    public function test_changing_only_the_model_keeps_the_saved_key(): void
    {
        $this->putJson('/settings/ai', $this->ai())->assertNoContent();

        $this->putJson('/settings/ai', $this->ai(['model' => 'claude-other', 'api_key' => '']))->assertNoContent();

        $this->assertEquals('sk-secret-123', $this->savedSettings()['ai_api_key']);
    }

    public function test_empty_api_key_keeps_the_saved_key_and_forget_removes_it(): void
    {
        $this->putJson('/settings/ai', $this->ai())->assertNoContent();

        $this->putJson('/settings/ai', $this->ai(['api_key' => '', 'model' => 'other']))->assertNoContent();
        $this->assertEquals('sk-secret-123', $this->savedSettings()['ai_api_key']);
        $this->assertEquals('other', $this->savedSettings()['ai_model']);

        $this->putJson('/settings/ai', $this->ai(['api_key' => null, 'forget_api_key' => true]))->assertNoContent();
        $this->assertArrayNotHasKey('ai_api_key', $this->savedSettings());
    }

    public function test_default_prompt_is_not_saved(): void
    {
        $this->putJson('/settings/social', $this->social())->assertNoContent();
        $this->putJson('/settings/social', $this->social(['system_prompts' => ['linkedin' => AppSettings::DEFAULT_AI_SYSTEM_PROMPT]]))->assertNoContent();

        $this->assertArrayNotHasKey('ai_system_prompt', $this->savedSettings());
    }

    public function test_invalid_ai_settings_are_rejected(): void
    {
        $this->putJson('/settings/ai', $this->ai(['provider' => 'gemini']))->assertUnprocessable()->assertJsonValidationErrors('provider');
        $this->putJson('/settings/ai', $this->ai(['model' => '']))->assertUnprocessable()->assertJsonValidationErrors('model');
        $this->putJson('/settings/ai', $this->ai(['provider' => 'openai_compatible', 'endpoint' => '']))->assertUnprocessable()->assertJsonValidationErrors('endpoint');
        $this->putJson('/settings/ai', $this->ai(['provider' => 'openai_compatible', 'endpoint' => 'ftp://x']))->assertUnprocessable()->assertJsonValidationErrors('endpoint');

        $this->assertEquals([], $this->savedSettings());
    }

    public function test_ai_request_without_csrf_token_is_rejected(): void
    {
        $this->app['env'] = 'production';

        $this->put('/settings/ai', $this->ai())->assertStatus(419);
        $this->assertEquals([], $this->savedSettings());
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function rows(int $count): array
    {
        return array_map(fn (int $n) => $this->row(['title' => "Feed {$n}", 'url' => "https://example.com/{$n}.xml"]), range(1, $count));
    }

    public function test_saving_more_feeds_than_the_limit_is_refused(): void
    {
        config(['limits.feeds' => 3]);

        $this->putJson('/settings/feeds', ['rows' => $this->rows(4)])
            ->assertUnprocessable()
            ->assertExactJson(['message' => 'You can follow at most 3 feeds.', 'limit' => 'feeds']);

        $this->assertEquals(0, $this->user->feeds()->count());
        $this->putJson('/settings/feeds', ['rows' => $this->rows(3)])->assertNoContent();
    }

    public function test_user_over_a_lowered_feed_limit_can_save_up_to_the_limit(): void
    {
        $this->putJson('/settings/feeds', ['rows' => $this->rows(10)])->assertNoContent();
        config(['limits.feeds' => 5]);

        $this->putJson('/settings/feeds', ['rows' => $this->rows(8)])->assertUnprocessable();
        $this->assertEquals(10, $this->user->feeds()->count());

        $this->putJson('/settings/feeds', ['rows' => $this->rows(5)])->assertNoContent();
        $this->assertEquals(5, $this->user->feeds()->count());
    }

    public function test_feed_limit_is_per_user(): void
    {
        config(['limits.feeds' => 3]);
        $this->putJson('/settings/feeds', ['rows' => $this->rows(3)])->assertNoContent();

        $this->actingAsUser();
        $this->putJson('/settings/feeds', ['rows' => $this->rows(3)])->assertNoContent();
    }

    public function test_feeds_menu_shows_the_count_against_the_limit(): void
    {
        $this->putJson('/settings/feeds', ['rows' => $this->rows(42)])->assertNoContent();

        $this->get('/settings/feeds')->assertInertia(fn (Assert $page) => $page->has('rows', 42)->where('feedLimit', 300));

        config(['limits.feeds' => 0]);
        $this->get('/settings/feeds')->assertInertia(fn (Assert $page) => $page->where('feedLimit', 0));
    }

    public function test_save_a_network_selection(): void
    {
        $this->putJson('/settings/social', $this->social(['networks' => ['threads', 'bluesky'], 'system_prompts' => []]))->assertNoContent();

        $this->assertEquals('bluesky,threads', $this->savedSettings()['share_networks']);
        $this->get('/settings/social')->assertInertia(fn (Assert $page) => $page->where('social.share_networks', ['bluesky', 'threads']));
    }

    public function test_save_generate_on_add_off_and_on(): void
    {
        $this->putJson('/settings/social', $this->social(['generate_on_add' => false]))->assertNoContent();

        $this->assertEquals('0', $this->savedSettings()['share_generate_on_add']);
        $this->get('/settings/social')->assertInertia(fn (Assert $page) => $page->where('social.generate_on_add', false));

        $this->putJson('/settings/social', $this->social(['generate_on_add' => true]))->assertNoContent();

        $this->get('/settings/social')->assertInertia(fn (Assert $page) => $page->where('social.generate_on_add', true));
    }

    public function test_generate_on_add_keeps_its_value_when_not_sent(): void
    {
        $this->putJson('/settings/social', $this->social(['generate_on_add' => false]))->assertNoContent();
        $this->putJson('/settings/social', $this->social())->assertNoContent();

        $this->get('/settings/social')->assertInertia(fn (Assert $page) => $page->where('social.generate_on_add', false));
    }

    public function test_generate_on_add_is_per_user(): void
    {
        $this->putJson('/settings/social', $this->social(['generate_on_add' => false]))->assertNoContent();

        $this->actingAsUser();
        $this->get('/settings/social')->assertInertia(fn (Assert $page) => $page->where('social.generate_on_add', true));
    }

    public function test_nothing_selected_is_rejected(): void
    {
        $this->putJson('/settings/social', $this->social(['networks' => ['bluesky']]))->assertNoContent();

        $this->putJson('/settings/social', $this->social(['networks' => []]))->assertUnprocessable()
            ->assertJsonValidationErrors(['networks' => 'Select at least one network.']);
        $this->putJson('/settings/social', $this->social(['networks' => ['bluesky', 'x']]))->assertUnprocessable()->assertJsonValidationErrors('networks.1');

        $this->assertEquals('bluesky', $this->savedSettings()['share_networks']);
    }

    public function test_selection_is_per_user(): void
    {
        $this->putJson('/settings/social', $this->social(['networks' => ['bluesky']]))->assertNoContent();

        $this->actingAsUser();
        $this->get('/settings/social')->assertInertia(fn (Assert $page) => $page->where('social.share_networks', ['linkedin']));
    }

    public function test_mastodon_instance_is_normalized(): void
    {
        $this->putJson('/settings/social', $this->social(['networks' => ['mastodon'], 'mastodon_instance' => ' https://Mastodon.Social/ ']))->assertNoContent();

        $this->assertEquals('https://mastodon.social', $this->savedSettings()['mastodon_instance']);
        $this->get('/settings/social')->assertInertia(fn (Assert $page) => $page->where('social.mastodon_instance', 'https://mastodon.social'));
    }

    public function test_mastodon_needs_an_instance(): void
    {
        $this->putJson('/settings/social', $this->social(['networks' => ['mastodon'], 'mastodon_instance' => '']))->assertUnprocessable()
            ->assertJsonValidationErrors(['mastodon_instance' => 'Enter the address of your Mastodon instance.']);

        $this->assertArrayNotHasKey('share_networks', $this->savedSettings());
    }

    public function test_mastodon_instance_must_be_an_https_origin(): void
    {
        foreach (['http://mastodon.social', 'https://mastodon.social/share', 'https://mastodon.social?x=1', 'https://user@mastodon.social', 'javascript:alert(1)', 'mastodon.social'] as $instance) {
            $this->putJson('/settings/social', $this->social(['networks' => ['mastodon'], 'mastodon_instance' => $instance]))->assertUnprocessable()
                ->assertJsonValidationErrors(['mastodon_instance' => 'Enter only https:// and the address of your instance, e.g. https://mastodon.social.']);
        }
        $this->putJson('/settings/social', $this->social(['networks' => ['mastodon'], 'mastodon_instance' => 'https://social.example.com:8443']))->assertNoContent();

        $this->assertEquals('https://social.example.com:8443', $this->savedSettings()['mastodon_instance']);
    }

    public function test_deselecting_mastodon_keeps_the_instance(): void
    {
        $this->putJson('/settings/social', $this->social(['networks' => ['mastodon'], 'mastodon_instance' => 'https://mastodon.social']))->assertNoContent();
        $this->putJson('/settings/social', $this->social(['networks' => ['linkedin'], 'mastodon_instance' => '']))->assertNoContent();

        $this->assertEquals('https://mastodon.social', $this->savedSettings()['mastodon_instance']);
    }

    public function test_prompts_per_network(): void
    {
        $this->putJson('/settings/social', $this->social([
            'networks' => ['linkedin', 'threads'],
            'system_prompts' => ['linkedin' => 'Long.', 'threads' => 'Short.'],
        ]))->assertNoContent();
        // Threads back to its default, LinkedIn not sent: only Threads changes
        $this->putJson('/settings/social', $this->social([
            'networks' => ['threads'],
            'system_prompts' => ['threads' => AppSettings::DEFAULT_THREADS_SYSTEM_PROMPT],
        ]))->assertNoContent();

        $saved = $this->savedSettings();
        $this->assertEquals('Long.', $saved['ai_system_prompt']);
        $this->assertArrayNotHasKey('ai_system_prompt_threads', $saved);
        $this->putJson('/settings/social', $this->social(['system_prompts' => ['x' => 'Nope']]))->assertUnprocessable()->assertJsonValidationErrors('system_prompts');
    }

    public function test_each_menu_keeps_the_values_of_the_other(): void
    {
        $this->putJson('/settings/social', $this->social(['networks' => ['bluesky'], 'system_prompts' => ['bluesky' => 'Short.']]))->assertNoContent();
        $this->putJson('/settings/ai', $this->ai(['model' => 'claude-one']))->assertNoContent();
        $this->putJson('/settings/social', $this->social(['networks' => ['threads']]))->assertNoContent();

        $saved = $this->savedSettings();
        $this->assertEquals('claude-one', $saved['ai_model']);
        $this->assertEquals('sk-secret-123', $saved['ai_api_key']);
        $this->assertEquals('threads', $saved['share_networks']);
        $this->assertEquals('Short.', $saved['ai_system_prompt_bluesky']);
    }

    public function test_social_section_shows_the_prompts(): void
    {
        $this->putJson('/settings/social', $this->social())->assertNoContent();

        $this->get('/settings/social')->assertInertia(fn (Assert $page) => $page
            ->where('social.system_prompts.linkedin', 'Be brief.')
            ->where('social.default_system_prompts.linkedin', AppSettings::DEFAULT_AI_SYSTEM_PROMPT));
    }

    public function test_each_menu_shows_only_its_own_values(): void
    {
        $this->putJson('/settings/ai', $this->ai())->assertNoContent();
        $this->putJson('/settings/social', $this->social(['networks' => ['bluesky']]))->assertNoContent();

        $this->get('/settings/social')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('section', 'social')
            ->where('social.share_networks', ['bluesky'])
            ->has('social.networks')
            ->missing('ai.share_networks')
            ->missing('social.provider')
            ->where('ai.provider', 'anthropic'));
    }

    public function test_the_ai_form_does_not_touch_networks(): void
    {
        $this->putJson('/settings/social', $this->social(['networks' => ['bluesky']]))->assertNoContent();
        $this->putJson('/settings/ai', $this->ai(['networks' => ['threads'], 'system_prompts' => ['threads' => 'Ignored.']]))->assertNoContent();

        $saved = $this->savedSettings();
        $this->assertEquals('bluesky', $saved['share_networks']);
        $this->assertArrayNotHasKey('ai_system_prompt_threads', $saved);
    }
}
