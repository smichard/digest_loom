<?php

namespace Tests\Feature\Digest;

use App\Config\AppSettings;
use App\Models\Digest;
use App\Models\DigestDelivery;
use App\Models\User;
use App\Models\UserFeed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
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

    protected function row(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Morning',
            'frequency' => 'weekly',
            'weekday' => 1,
            'hour' => 7,
            'tags' => [],
            'ai_summary' => false,
            'enabled' => true,
        ], $overrides);
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     */
    protected function saveDigests(array $rows): TestResponse
    {
        return $this->putJson('/settings/digest', ['digests' => $rows]);
    }

    protected function setUpAi(): void
    {
        (new AppSettings($this->user))->save(['ai_provider' => 'openai', 'ai_model' => 'gpt-test', 'ai_api_key' => 'sk-1']);
    }

    protected function digest(string $name = 'Morning', array $attributes = []): Digest
    {
        return $this->user->digests()->create(['name' => $name, 'tags' => [], ...$attributes]);
    }

    public function test_rows_are_saved_in_order_with_their_values(): void
    {
        UserFeed::factory()->for($this->user)->create(['tags' => ['news', 'tech']]);
        $this->setUpAi();

        $this->saveDigests([
            $this->row(['frequency' => 'weekly', 'weekday' => 5, 'hour' => 0, 'tags' => ['news', 'news'], 'ai_summary' => true]),
            $this->row(['name' => '  Evening ', 'frequency' => 'daily', 'weekday' => 4, 'hour' => 18, 'enabled' => false]),
        ])->assertNoContent();

        [$first, $second] = $this->user->digests()->get()->all();
        $this->assertSame(['Morning', 'weekly', 5, 0, ['news'], true, true], [$first->name, $first->frequency, $first->weekday, $first->hour, $first->tags, $first->ai_summary, $first->enabled]);
        // The weekday of a daily digest is stored as 1
        $this->assertSame(['Evening', 'daily', 1, 18, [], false, false], [$second->name, $second->frequency, $second->weekday, $second->hour, $second->tags, $second->ai_summary, $second->enabled]);
        $this->assertNotNull($first->schedule_saved_at);
    }

    public function test_a_weekdays_digest_is_saved_without_a_weekday(): void
    {
        $this->saveDigests([$this->row(['frequency' => 'weekdays', 'weekday' => 4, 'hour' => 8])])->assertNoContent();

        $digest = $this->user->digests()->sole();
        // The weekday select is hidden for weekdays, so the default is stored
        $this->assertSame(['weekdays', 1, 8], [$digest->frequency, $digest->weekday, $digest->hour]);
    }

    public function test_zero_rows_are_allowed_and_delete_everything(): void
    {
        $this->digest();

        $this->saveDigests([])->assertNoContent();

        $this->assertSame(0, $this->user->digests()->count());
    }

    public function test_ten_rows_are_saved_and_eleven_are_refused_unchanged(): void
    {
        $rows = fn (int $count) => array_map(fn (int $i) => $this->row(['name' => "Digest {$i}"]), range(1, $count));

        $this->saveDigests($rows(10))->assertNoContent();
        $this->assertSame(10, $this->user->digests()->count());

        $this->saveDigests($rows(11))->assertUnprocessable()->assertJsonValidationErrors(['digests' => 'You can have at most 10 digests.']);
        $this->saveDigests([])->assertNoContent();
        $this->saveDigests($rows(10))->assertNoContent();
        $this->saveDigests($rows(11))->assertUnprocessable();
        $this->assertSame(10, $this->user->digests()->count());
    }

    public function test_names_are_required_short_and_unique_ignoring_case(): void
    {
        $this->saveDigests([
            $this->row(['name' => 'Morning Briefing']),
            $this->row(['name' => 'morning briefing ']),
            $this->row(['name' => '']),
            $this->row(['name' => str_repeat('x', 51)]),
        ])->assertUnprocessable()->assertJsonValidationErrors([
            'digests.0.name' => 'This name is already used.',
            'digests.1.name' => 'This name is already used.',
            'digests.2.name' => 'A name is required.',
            'digests.3.name' => 'The name can have at most 50 characters.',
        ]);

        $this->assertSame(0, $this->user->digests()->count());
    }

    public function test_one_bad_row_saves_nothing(): void
    {
        $kept = $this->digest('Keep', ['hour' => 5]);
        $gone = $this->digest('Gone');

        $this->saveDigests([
            $this->row(['id' => $kept->id, 'name' => 'Keep', 'hour' => 20]),
            $this->row(['name' => 'Dup']),
            $this->row(['name' => 'dup']),
        ])->assertUnprocessable();

        $this->assertSame(['Keep', 'Gone'], $this->user->digests()->pluck('name')->all());
        $this->assertSame(5, $kept->fresh()->hour);
        $this->assertTrue($gone->fresh()->exists);
    }

    public function test_invalid_values_are_refused_per_row(): void
    {
        UserFeed::factory()->for($this->user)->create(['tags' => ['news']]);

        $this->saveDigests([$this->row(['frequency' => 'hourly', 'weekday' => 0, 'hour' => 24, 'tags' => ['other']])])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['digests.0.frequency', 'digests.0.weekday', 'digests.0.hour', 'digests.0.tags.0' => 'Choose tags of your feeds.']);
        $this->saveDigests([$this->row(['tags' => null])])->assertUnprocessable()->assertJsonValidationErrors(['digests.0.tags']);
        $this->putJson('/settings/digest', [])->assertUnprocessable()->assertJsonValidationErrors(['digests']);

        $this->assertSame(0, $this->user->digests()->count());
    }

    public function test_a_renamed_digest_keeps_its_history_and_a_removed_one_loses_it(): void
    {
        $sent = $this->digest('Weekly');
        $removed = $this->digest('Old');
        foreach ([$sent, $removed] as $digest) {
            DigestDelivery::query()->create(['user_id' => $this->user->id, 'digest_id' => $digest->id, 'period_start' => '2026-11-09 07:00:00', 'status' => DigestDelivery::SENT]);
        }

        $this->saveDigests([$this->row(['id' => $sent->id, 'name' => 'Renamed'])])->assertNoContent();

        $this->assertSame('Renamed', $sent->fresh()->name);
        $this->assertSame([$sent->id], DigestDelivery::query()->pluck('digest_id')->all());
    }

    public function test_two_names_can_be_swapped(): void
    {
        $a = $this->digest('A');
        $b = $this->digest('B');

        $this->saveDigests([$this->row(['id' => $a->id, 'name' => 'B']), $this->row(['id' => $b->id, 'name' => 'A'])])->assertNoContent();

        $this->assertSame(['B', 'A'], [$a->fresh()->name, $b->fresh()->name]);
    }

    public function test_an_id_of_another_user_is_a_new_row_and_the_other_digest_is_untouched(): void
    {
        $other = User::factory()->create();
        $theirs = $other->digests()->create(['name' => 'Theirs', 'tags' => []]);

        $this->saveDigests([$this->row(['id' => $theirs->id, 'name' => 'Mine'])])->assertNoContent();

        $this->assertSame('Theirs', $theirs->fresh()->name);
        $this->assertSame(['Mine'], $this->user->digests()->pluck('name')->all());
        $this->assertNotSame($theirs->id, $this->user->digests()->sole()->id);
    }

    public function test_the_save_time_moves_only_when_the_schedule_or_switch_changes(): void
    {
        $digest = $this->digest('Morning', ['hour' => 7, 'schedule_saved_at' => '2026-11-01 00:00:00']);
        $this->saveDigests([$this->row(['id' => $digest->id, 'name' => 'Renamed', 'hour' => 7, 'frequency' => 'daily'])])->assertNoContent();
        $this->assertSame('2026-11-01 00:00:00', $digest->fresh()->schedule_saved_at->toDateTimeString());

        Carbon::setTestNow('2026-11-10 12:00:00');
        $this->saveDigests([$this->row(['id' => $digest->id, 'name' => 'Renamed', 'hour' => 8, 'frequency' => 'daily'])])->assertNoContent();
        $this->assertSame('2026-11-10 12:00:00', $digest->fresh()->schedule_saved_at->toDateTimeString());
        Carbon::setTestNow();
    }

    public function test_an_unverified_email_cannot_turn_a_digest_on(): void
    {
        $this->user->forceFill(['email_verified_at' => null])->save();

        $this->saveDigests([$this->row()])->assertUnprocessable()
            ->assertJsonValidationErrors(['digests.0.enabled' => 'Add and confirm an email address in Account to receive digests.']);
        $this->assertSame(0, $this->user->digests()->count());

        $this->saveDigests([$this->row(['enabled' => false])])->assertNoContent();
    }

    public function test_no_email_cannot_turn_a_digest_on(): void
    {
        $this->user->forceFill(['email' => null])->save();

        $this->saveDigests([$this->row()])->assertUnprocessable()->assertJsonValidationErrors(['digests.0.enabled']);
    }

    public function test_the_summary_needs_an_ai_provider(): void
    {
        $this->saveDigests([$this->row(['ai_summary' => true])])->assertUnprocessable()
            ->assertJsonValidationErrors(['digests.0.ai_summary' => 'Set up an AI provider in AI to include a summary.']);

        $this->setUpAi();
        $this->saveDigests([$this->row(['ai_summary' => true])])->assertNoContent();
        $this->assertTrue($this->user->digests()->sole()->ai_summary);
    }

    public function test_menu_values_with_two_digests(): void
    {
        UserFeed::factory()->for($this->user)->create(['tags' => ['news', 'tech'], 'position' => 0]);
        UserFeed::factory()->for($this->user)->create(['tags' => ['tech', 'animals'], 'position' => 1]);
        $a = $this->digest('Morning', ['tags' => ['tech'], 'hour' => 6]);
        $b = $this->digest('Weekend', ['frequency' => 'weekly', 'weekday' => 6, 'enabled' => false]);
        (new AppSettings($this->user))->save(['timezone' => 'Europe/Berlin']);

        $this->get('/settings/digest')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Settings')
            ->where('section', 'digest')
            ->where('digest.digests', [
                ['id' => $a->id, 'name' => 'Morning', 'frequency' => 'daily', 'weekday' => 1, 'hour' => 6, 'tags' => ['tech'], 'ai_summary' => false, 'enabled' => true],
                ['id' => $b->id, 'name' => 'Weekend', 'frequency' => 'weekly', 'weekday' => 6, 'hour' => 7, 'tags' => [], 'ai_summary' => false, 'enabled' => false],
            ])
            ->where('digest.max', 10)
            ->where('digest.timezone', 'Europe/Berlin')
            ->where('digest.available_tags', ['news', 'tech', 'animals'])
            ->where('digest.ai_ready', false)
            ->where('digest.email_verified', true)
            ->missing('digest.timezones'));
    }

    public function test_menu_values_with_no_digest_and_utc(): void
    {
        $this->get('/settings/digest')->assertInertia(fn (Assert $page) => $page
            ->where('digest.digests', [])
            ->where('digest.timezone', 'UTC'));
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

        $this->assertFalse((new AppSettings($this->user->fresh()))->hasAiProvider());
    }

    public function test_a_local_compatible_server_needs_no_key(): void
    {
        (new AppSettings($this->user))->save(['ai_provider' => 'openai_compatible', 'ai_endpoint' => 'http://ollama:11434/v1', 'ai_model' => 'llama3']);

        $this->assertTrue((new AppSettings($this->user->fresh()))->hasAiProvider());
    }

    public function test_installation_without_digests_has_no_menu(): void
    {
        config(['digest.enabled' => false]);

        $this->get('/settings/digest')->assertNotFound();
        $this->saveDigests([$this->row()])->assertNotFound();
        $this->get('/settings')->assertOk()->assertInertia(fn (Assert $page) => $page->where('digest', null));
        $this->assertSame(0, $this->user->digests()->count());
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

        $this->put('/settings/digest', ['digests' => [$this->row()]])->assertStatus(419);
        $this->assertSame(0, $this->user->digests()->count());
    }

    public function test_a_vanished_tag_leaves_the_digests_and_a_digest_left_without_tags_is_switched_off(): void
    {
        $both = $this->digest('Both', ['tags' => ['news', 'tech']]);
        $only = $this->digest('Only', ['tags' => ['news']]);
        $all = $this->digest('All', ['tags' => []]);
        $off = $this->digest('Off', ['tags' => ['news'], 'enabled' => false]);

        $this->putJson('/settings/feeds', ['rows' => [['title' => 'A', 'tags' => 'tech', 'url' => 'https://a.example/rss']]])->assertNoContent();

        $this->assertSame([['tech'], true], [$both->fresh()->tags, $both->fresh()->enabled]);
        $this->assertSame([[], false], [$only->fresh()->tags, $only->fresh()->enabled]);
        $this->assertSame([[], true], [$all->fresh()->tags, $all->fresh()->enabled]);
        $this->assertSame([[], false], [$off->fresh()->tags, $off->fresh()->enabled]);
    }

    public function test_saving_the_feeds_leaves_other_users_digests_alone(): void
    {
        $other = User::factory()->create();
        $theirs = $other->digests()->create(['name' => 'Theirs', 'tags' => ['news']]);

        $this->putJson('/settings/feeds', ['rows' => [['title' => 'A', 'tags' => 'tech', 'url' => 'https://a.example/rss']]])->assertNoContent();
        $this->putJson('/settings/feeds', ['rows' => []])->assertNoContent();

        $this->assertSame(['news'], $theirs->fresh()->tags);
    }
}
