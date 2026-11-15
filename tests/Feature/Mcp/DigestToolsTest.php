<?php

namespace Tests\Feature\Mcp;

use App\Config\AppSettings;
use App\Mcp\Tools\CreateDigest;
use App\Mcp\Tools\DeleteDigest;
use App\Mcp\Tools\ListDigests;
use App\Models\Digest;
use App\Models\DigestDelivery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class DigestToolsTest extends TestCase
{
    use InteractsWithReader;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['digest.enabled' => true, 'mail.configured' => true]);
    }

    protected function proWithEmail(string $feedSuffix = ''): User
    {
        $user = $this->pro(User::factory()->create(['email_verified_at' => now()]));
        $this->feedFor($user, "Tech feed{$feedSuffix}", ['tech']);
        $this->feedFor($user, "News feed{$feedSuffix}", ['news']);

        return $user;
    }

    protected function makeDigest(User $user, string $name = 'Morning', array $attributes = []): Digest
    {
        return $user->digests()->create(['name' => $name, 'tags' => [], ...$attributes]);
    }

    public function test_create_a_digest_that_the_menu_shows(): void
    {
        $user = $this->proWithEmail();
        (new AppSettings($user))->save(['timezone' => 'Europe/Berlin']);

        $this->callTool($user, CreateDigest::class, ['name' => ' Morning Briefing ', 'hour' => 7, 'tags' => ['tech', '#news']])->assertOk()
            ->assertStructuredContentPath('timezone', 'Europe/Berlin')
            ->assertStructuredContentPaths(['digest.name' => 'Morning Briefing', 'digest.frequency' => 'daily', 'digest.weekday' => null, 'digest.hour' => 7, 'digest.tags' => ['tech', 'news'], 'digest.ai_summary' => false, 'digest.enabled' => true]);

        $digest = $user->digests()->sole();
        $this->assertNotNull($digest->schedule_saved_at);
        $this->actingAs($user)->get('/settings/digest')->assertInertia(fn ($page) => $page
            ->where('digest.digests.0.name', 'Morning Briefing')
            ->where('digest.digests.0.hour', 7)
            ->where('digest.digests.0.enabled', true));
    }

    public function test_a_weekly_digest_needs_a_weekday(): void
    {
        $user = $this->proWithEmail();

        $this->callTool($user, CreateDigest::class, ['name' => 'Weekly', 'frequency' => 'weekly', 'hour' => 8])->assertHasErrors(['A weekly digest needs a weekday']);
        $this->callTool($user, CreateDigest::class, ['name' => 'Weekly', 'frequency' => 'weekly', 'weekday' => 5, 'hour' => 8])
            ->assertStructuredContentPaths(['digest.frequency' => 'weekly', 'digest.weekday' => 5]);
        // A daily digest ignores a weekday
        $this->callTool($user, CreateDigest::class, ['name' => 'Daily', 'weekday' => 5, 'hour' => 8])->assertStructuredContentPath('digest.weekday', null);
        $this->assertSame(1, $user->digests()->where('name', 'Daily')->value('weekday'));
    }

    public function test_a_weekdays_digest_is_created_and_listed(): void
    {
        $user = $this->proWithEmail();

        $this->callTool($user, CreateDigest::class, ['name' => 'Working week', 'frequency' => 'weekdays', 'hour' => 8])
            ->assertStructuredContentPaths(['digest.frequency' => 'weekdays', 'digest.weekday' => null]);

        $this->callTool($user, ListDigests::class, [])
            ->assertStructuredContentPath('digests.0.frequency', 'weekdays');
        $this->assertSame(1, $user->digests()->sole()->weekday);
    }

    public function test_starter_is_refused_with_the_plan_message(): void
    {
        $this->enableBilling();
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->callTool($user, CreateDigest::class, ['name' => 'Morning', 'hour' => 7])
            ->assertHasErrors(['PLAN_UPGRADE_REQUIRED: The digest is part of Pro.']);

        $this->assertSame(0, $user->digests()->count());
    }

    public function test_the_eleventh_digest_is_refused(): void
    {
        $user = $this->proWithEmail();
        for ($i = 1; $i <= 10; $i++) {
            $this->makeDigest($user, "Digest {$i}");
        }

        $this->callTool($user, CreateDigest::class, ['name' => 'One too many', 'hour' => 7])
            ->assertHasErrors(['LIMIT_REACHED: You can have at most 10 digests.'])
            ->assertStructuredContentPath('error.code', 'LIMIT_REACHED');

        $this->assertSame(10, $user->digests()->count());
    }

    public function test_an_unknown_tag_names_it_and_lists_the_users_tags(): void
    {
        $user = $this->proWithEmail();

        $this->callTool($user, CreateDigest::class, ['name' => 'Morning', 'hour' => 7, 'tags' => ['tech', 'sports']])
            ->assertHasErrors(['Unknown tag "sports". Your tags: tech, news.']);

        $this->assertSame(0, $user->digests()->count());
    }

    public function test_a_duplicate_name_is_refused_in_any_case(): void
    {
        $user = $this->proWithEmail();
        $this->makeDigest($user, 'Morning');

        $this->callTool($user, CreateDigest::class, ['name' => 'MORNING', 'hour' => 7])->assertHasErrors(['This name is already used.']);

        $this->assertSame(1, $user->digests()->count());
    }

    public function test_an_unverified_email_is_refused(): void
    {
        $user = $this->pro(User::factory()->create(['email_verified_at' => null]));

        $this->callTool($user, CreateDigest::class, ['name' => 'Morning', 'hour' => 7])
            ->assertHasErrors(['Add and confirm an email address in Account to receive digests.']);

        $this->assertSame(0, $user->digests()->count());
    }

    public function test_an_ai_summary_needs_a_provider_and_the_ai_plan(): void
    {
        $user = $this->proWithEmail();

        $this->callTool($user, CreateDigest::class, ['name' => 'Morning', 'hour' => 7, 'ai_summary' => true])
            ->assertHasErrors(['Set up an AI provider in AI to include a summary.']);
        $this->assertSame(0, $user->digests()->count());

        (new AppSettings($user))->save(['ai_provider' => 'openai', 'ai_model' => 'gpt-test', 'ai_api_key' => 'sk-1']);
        $this->callTool($user, CreateDigest::class, ['name' => 'Morning', 'hour' => 7, 'ai_summary' => true])->assertStructuredContentPath('digest.ai_summary', true);
    }

    public function test_the_input_is_validated_with_messages_that_name_the_field(): void
    {
        $user = $this->proWithEmail();

        $this->callTool($user, CreateDigest::class, ['name' => 'Morning', 'hour' => 24])->assertHasErrors(['The hour is a number from 0 to 23.']);
        $this->callTool($user, CreateDigest::class, ['name' => 'Morning', 'hour' => 7, 'frequency' => 'monthly'])->assertHasErrors(['The accepted frequencies are daily, weekdays, weekly.']);
        $this->callTool($user, CreateDigest::class, ['name' => 'Morning', 'hour' => 7, 'frequency' => 'weekly', 'weekday' => 8])->assertHasErrors(['The weekday is a number from 1 (Monday) to 7 (Sunday).']);
        $this->callTool($user, CreateDigest::class, ['name' => '   ', 'hour' => 7])->assertHasErrors(['The name field is required.']);
        $this->callTool($user, CreateDigest::class, ['name' => str_repeat('a', 51), 'hour' => 7])->assertHasErrors();
        $this->callTool($user, CreateDigest::class, ['hour' => 7])->assertHasErrors();

        $this->assertSame(0, $user->digests()->count());
    }

    public function test_an_installation_without_digests_refuses_creating_one(): void
    {
        config(['digest.enabled' => false]);
        $user = $this->proWithEmail();

        $this->callTool($user, CreateDigest::class, ['name' => 'Morning', 'hour' => 7])->assertHasErrors(['Digests are not available on this installation.']);
    }

    public function test_list_shows_the_digests_and_the_time_zone(): void
    {
        $user = $this->proWithEmail();
        (new AppSettings($user))->save(['timezone' => 'America/New_York']);
        $morning = $this->makeDigest($user, 'Morning', ['frequency' => 'daily', 'hour' => 7, 'tags' => ['tech'], 'enabled' => true]);
        $weekly = $this->makeDigest($user, 'Weekly', ['frequency' => 'weekly', 'weekday' => 5, 'hour' => 18, 'ai_summary' => true, 'enabled' => false]);

        $this->callTool($user, ListDigests::class)->assertOk()
            ->assertStructuredContentPath('timezone', 'America/New_York')
            ->assertStructuredContentPath('max', 10)
            ->assertStructuredContentPath('digests', [
                ['id' => $morning->id, 'name' => 'Morning', 'frequency' => 'daily', 'weekday' => null, 'hour' => 7, 'tags' => ['tech'], 'ai_summary' => false, 'enabled' => true],
                ['id' => $weekly->id, 'name' => 'Weekly', 'frequency' => 'weekly', 'weekday' => 5, 'hour' => 18, 'tags' => [], 'ai_summary' => true, 'enabled' => false],
            ]);
    }

    public function test_list_and_delete_work_on_starter_for_digests_it_still_has(): void
    {
        $this->enableBilling();
        $user = User::factory()->create();
        $digest = $this->makeDigest($user, 'Left over');

        $this->callTool($user, ListDigests::class)->assertStructuredContentPath('digests.0.name', 'Left over');
        $this->callTool($user, DeleteDigest::class, ['id' => $digest->id])->assertOk()->assertStructuredContentPath('deleted', ['id' => $digest->id, 'name' => 'Left over']);

        $this->assertSame(0, $user->digests()->count());
    }

    public function test_delete_removes_the_history_and_keeps_the_others(): void
    {
        $user = $this->proWithEmail();
        $gone = $this->makeDigest($user, 'Gone');
        $kept = $this->makeDigest($user, 'Kept');
        foreach ([$gone, $kept] as $digest) {
            DigestDelivery::query()->create(['user_id' => $user->id, 'digest_id' => $digest->id, 'period_start' => '2026-11-09 07:00:00', 'status' => DigestDelivery::SENT]);
        }

        $this->callTool($user, DeleteDigest::class, ['id' => $gone->id])->assertOk();

        $this->assertSame([$kept->id], $user->digests()->pluck('id')->all());
        $this->assertSame([$kept->id], DigestDelivery::query()->pluck('digest_id')->all());
        $this->actingAs($user)->get('/settings/digest')->assertInertia(fn ($page) => $page->has('digest.digests', 1)->where('digest.digests.0.name', 'Kept'));
    }

    public function test_another_users_digest_is_not_found_and_stays(): void
    {
        $user = $this->proWithEmail();
        $other = $this->proWithEmail(' of the other user');
        $theirs = $this->makeDigest($other, 'Their secret digest');

        $this->callTool($user, DeleteDigest::class, ['id' => $theirs->id])->assertHasErrors(['NOT_FOUND'])->assertDontSee('secret');
        $this->callTool($user, DeleteDigest::class, ['id' => 987654])->assertHasErrors(['NOT_FOUND']);
        $this->callTool($user, ListDigests::class)->assertStructuredContentCount(0, 'digests')->assertDontSee('secret');

        $this->assertSame(1, $other->digests()->count());
    }
}
