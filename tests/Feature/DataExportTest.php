<?php

namespace Tests\Feature;

use App\Config\AppSettings;
use App\Models\CustomLink;
use App\Models\Feed;
use App\Models\ShareText;
use App\Models\User;
use App\Models\UserFeed;
use App\Share\Network;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class DataExportTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function star(User $user, string $url, int $starredAt = 1796126400): void
    {
        $user->starredPosts()->create([
            'url' => $url,
            'title' => "Title of {$url}",
            'description' => 'About it',
            'published_at' => 1796036000,
            'thumbnail' => "starred/{$user->id}-" . sha1($url) . '.jpeg',
            'source' => 'Example',
            'feed' => ['name' => 'Tech News', 'color' => '', 'url' => 'https://example.com/feed.xml', 'tags' => ['tech'], 'favicon' => 'favicons/1.png'],
            'feeds' => [],
            'starred_at' => $starredAt,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function export(): array
    {
        $response = $this->get('/settings/account/export')->assertOk();

        return json_decode((string) $response->getContent(), true, flags: JSON_THROW_ON_ERROR);
    }

    public function test_download_is_a_json_attachment_named_after_app_and_date(): void
    {
        Carbon::setTestNow('2026-12-01 09:30:00');
        $this->actingAsUser();

        $response = $this->get('/settings/account/export')->assertOk();

        $this->assertStringStartsWith('application/json', (string) $response->headers->get('Content-Type'));
        $this->assertEquals('attachment; filename="rss-export-2026-12-01.json"', $response->headers->get('Content-Disposition'));
        $response->assertJson(['format' => 'rss-export', 'version' => 1, 'exported_at' => '2026-12-01T09:30:00+00:00']);
    }

    public function test_file_name_follows_the_app_name(): void
    {
        config(['app.name' => 'Digest Loom']);
        Carbon::setTestNow('2026-12-01 09:30:00');
        $this->actingAsUser();

        $this->get('/settings/account/export')->assertHeader('Content-Disposition', 'attachment; filename="digest-loom-export-2026-12-01.json"');
    }

    public function test_not_signed_in(): void
    {
        $this->getJson('/settings/account/export')->assertUnauthorized()->assertJsonMissingPath('format');
    }

    public function test_account_details(): void
    {
        Carbon::setTestNow('2026-11-01 08:00:00');
        $user = User::factory()->email()->create(['name' => 'dana', 'email' => 'dana@example.org']);
        Carbon::setTestNow('2026-12-01 09:30:00');
        $this->actingAsUser($user);

        $this->assertEquals([
            'name' => 'dana',
            'email' => 'dana@example.org',
            'email_verified' => true,
            'sign_in_method' => 'email',
            'created_at' => '2026-11-01T08:00:00+00:00',
        ], $this->export()['account']);
    }

    public function test_only_own_data(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();
        $this->star($a, 'https://example.com/a');
        $this->star($b, 'https://example.com/b');
        (new AppSettings($b))->save(['theme' => 'dark']);
        UserFeed::factory()->for($b)->create(['name' => 'B feed']);
        $this->actingAsUser($a);

        $export = $this->export();

        $this->assertEquals(['https://example.com/a'], array_column($export['starred_posts'], 'url'));
        $this->assertEquals([], $export['feeds']);
        $this->assertEquals([], $export['settings']);
        $this->assertEquals([], $export['share_list']);
    }

    public function test_feeds_in_order_and_stars(): void
    {
        $user = $this->actingAsUser();
        $second = Feed::factory()->create(['url' => 'https://example.com/second.xml']);
        $first = Feed::factory()->create(['url' => 'https://example.com/first.xml']);
        UserFeed::factory()->for($user)->for($second)->create(['name' => 'Second', 'tags' => ['news'], 'position' => 1, 'hidden' => true]);
        UserFeed::factory()->for($user)->for($first)->create(['name' => 'First', 'tags' => ['tech', 'ai'], 'position' => 0, 'color' => '#ff0000', 'site' => 'https://www.example.com']);
        $this->star($user, 'https://example.com/post');

        $export = $this->export();

        $this->assertEquals([
            ['title' => 'First', 'url' => 'https://example.com/first.xml', 'tags' => ['tech', 'ai'], 'color' => '#ff0000', 'hidden' => false, 'picture_origin' => 'https://www.example.com'],
            ['title' => 'Second', 'url' => 'https://example.com/second.xml', 'tags' => ['news'], 'color' => '', 'hidden' => true, 'picture_origin' => ''],
        ], $export['feeds']);
        $this->assertEquals([[
            'url' => 'https://example.com/post',
            'title' => 'Title of https://example.com/post',
            'description' => 'About it',
            'published_at' => '2026-11-30T10:53:20+00:00',
            'source' => 'Example',
            'feed' => 'Tech News',
            'starred_at' => '2026-12-01T12:00:00+00:00',
        ]], $export['starred_posts']);
    }

    public function test_share_list_with_texts_and_statuses(): void
    {
        $user = $this->actingAsUser();
        $post = $user->sharedPosts()->create([
            'url' => 'https://example.com/shared',
            'title' => 'Shared post',
            'description' => '',
            'published_at' => 0,
            'thumbnail' => '',
            'source' => '',
            'feed' => [],
            'feeds' => [],
            'shared_at' => 1796126400,
        ]);
        $post->texts()->create(['network' => Network::LinkedIn, 'text' => 'A generated post', 'status' => ShareText::READY]);
        $post->texts()->create(['network' => Network::Bluesky, 'status' => ShareText::FAILED, 'error' => 'The provider refused the request.']);

        $entry = $this->export()['share_list'][0];

        $this->assertEquals('https://example.com/shared', $entry['url']);
        $this->assertEquals('Shared post', $entry['title']);
        $this->assertNull($entry['published_at']);
        $this->assertEquals('2026-12-01T12:00:00+00:00', $entry['shared_at']);
        $this->assertEqualsCanonicalizing([
            ['network' => 'linkedin', 'text' => 'A generated post', 'status' => 'ready', 'error' => null],
            ['network' => 'bluesky', 'text' => null, 'status' => 'failed', 'error' => 'The provider refused the request.'],
        ], $entry['texts']);
    }

    public function test_custom_links_are_listed_per_post(): void
    {
        $user = $this->actingAsUser();
        CustomLink::query()->create([
            'user_id' => $user->id,
            'post_url' => 'https://example.com/a',
            'post_hash' => sha1('https://example.com/a'),
            'url' => 'https://web.archive.org/web/2026/https://example.com/a',
            'label' => 'Archive',
            'position' => 1,
        ]);
        CustomLink::query()->create([
            'user_id' => $user->id,
            'post_url' => 'https://example.com/a',
            'post_hash' => sha1('https://example.com/a'),
            'url' => 'https://www.example.org/related',
            'label' => null,
            'position' => 2,
        ]);
        CustomLink::query()->create([
            'user_id' => $user->id,
            'post_url' => 'https://example.com/b',
            'post_hash' => sha1('https://example.com/b'),
            'url' => 'https://example.com/b-archive',
            'label' => 'Second post',
            'position' => 1,
        ]);
        $addedAt = $user->customLinks()->first()->created_at->toIso8601String();

        $this->assertSame([
            ['post_url' => 'https://example.com/a', 'url' => 'https://web.archive.org/web/2026/https://example.com/a', 'label' => 'Archive', 'added_at' => $addedAt],
            ['post_url' => 'https://example.com/a', 'url' => 'https://www.example.org/related', 'label' => null, 'added_at' => $addedAt],
            ['post_url' => 'https://example.com/b', 'url' => 'https://example.com/b-archive', 'label' => 'Second post', 'added_at' => $addedAt],
        ], json_decode((string) $this->get('/settings/account/export')->getContent(), true, flags: JSON_THROW_ON_ERROR)['custom_links']);
    }

    public function test_secrets_and_images_stay_out(): void
    {
        $user = $this->actingAsUser();
        $settings = new AppSettings($user);
        $settings->save([
            'ai_provider' => 'openai_compatible',
            'ai_endpoint' => 'http://ollama:11434/v1',
            'ai_model' => 'llama3',
            'ai_api_key' => 'sk-very-secret-key-12345',
            Network::LinkedIn->promptKey() => 'Write briefly.',
        ]);
        $encryptedKey = $user->settings()->where('key', 'ai_api_key')->value('value');
        $this->star($user, 'https://example.com/post');

        $body = (string) $this->get('/settings/account/export')->getContent();
        $export = json_decode($body, true, flags: JSON_THROW_ON_ERROR);

        $this->assertEquals([
            'ai_endpoint' => 'http://ollama:11434/v1',
            'ai_model' => 'llama3',
            'ai_provider' => 'openai_compatible',
            Network::LinkedIn->promptKey() => 'Write briefly.',
        ], $export['settings']);
        $this->assertStringNotContainsString('sk-very-secret-key-12345', $body);
        $this->assertStringNotContainsString((string) $encryptedKey, $body);
        $this->assertStringNotContainsString('ai_api_key', $body);
        $this->assertStringNotContainsString($user->feed_token, $body);
        // No thumbnail or favicon, neither as a path nor as data
        $this->assertStringNotContainsString('starred/', $body);
        $this->assertStringNotContainsString('favicons/', $body);
        $this->assertStringNotContainsString('base64', $body);
        $this->assertStringNotContainsString('thumbnail', $body);
    }

    public function test_account_menu_offers_the_download(): void
    {
        $this->actingAsUser(User::factory()->create(['name' => 'admin']));

        $this->get('/settings/account')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Settings')
            ->where('section', 'account')
            ->where('account.name', 'admin'));
        $this->get('/settings/account/export')->assertOk();
    }

    public function test_digests_time_zone_and_deliveries(): void
    {
        $user = $this->actingAsUser();
        (new AppSettings($user))->save(['timezone' => 'Europe/Berlin']);
        $weekly = $user->digests()->create(['name' => 'Weekly', 'frequency' => 'weekly', 'weekday' => 6, 'hour' => 9, 'tags' => ['news'], 'ai_summary' => true]);
        $daily = $user->digests()->create(['name' => 'Daily', 'hour' => 18, 'tags' => [], 'enabled' => false]);
        $weekly->deliveries()->create(['user_id' => $user->id, 'period_start' => Carbon::parse('2026-11-09 06:00', 'UTC'), 'status' => 'sent', 'item_count' => 12, 'summary_included' => true, 'sent_at' => Carbon::parse('2026-11-09 06:01:30', 'UTC')]);
        $daily->deliveries()->create(['user_id' => $user->id, 'period_start' => Carbon::parse('2026-11-09 06:00', 'UTC'), 'status' => 'skipped_empty']);
        $other = User::factory()->create();
        $other->digests()->create(['name' => 'Other', 'tags' => []])->deliveries()->create(['user_id' => $other->id, 'period_start' => Carbon::parse('2026-11-09 06:00', 'UTC'), 'status' => 'sent']);

        $export = $this->export();

        $this->assertEquals(['timezone' => 'Europe/Berlin'], $export['settings']);
        $this->assertEquals([
            ['name' => 'Weekly', 'frequency' => 'weekly', 'weekday' => 6, 'hour' => 9, 'tags' => ['news'], 'ai_summary' => true, 'enabled' => true],
            ['name' => 'Daily', 'frequency' => 'daily', 'weekday' => 1, 'hour' => 18, 'tags' => [], 'ai_summary' => false, 'enabled' => false],
        ], $export['digests']);
        $this->assertEquals([
            ['digest' => 'Weekly', 'period_start' => '2026-11-09T06:00:00+00:00', 'status' => 'sent', 'item_count' => 12, 'summary_included' => true, 'sent_at' => '2026-11-09T06:01:30+00:00'],
            ['digest' => 'Daily', 'period_start' => '2026-11-09T06:00:00+00:00', 'status' => 'skipped_empty', 'item_count' => 0, 'summary_included' => false, 'sent_at' => null],
        ], $export['digest_deliveries']);
    }

    public function test_a_user_without_digests_exports_empty_lists(): void
    {
        $this->actingAsUser();

        $export = $this->export();

        $this->assertSame([], $export['digests']);
        $this->assertSame([], $export['digest_deliveries']);
    }
}
