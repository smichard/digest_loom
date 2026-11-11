<?php

namespace Tests\Feature\Migrations;

use App\Models\Digest;
use App\Models\DigestDelivery;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class MoveDigestSettingsMigrationTest extends TestCase
{
    use RefreshDatabase;

    protected function migration(): Migration
    {
        return require database_path('migrations/2026_11_16_000002_move_digest_settings_into_digests.php');
    }

    /**
     * @param array<string, string> $settings
     */
    protected function legacy(User $user, array $settings, string $savedAt = '2026-11-01 10:00:00'): void
    {
        foreach ($settings as $key => $value) {
            DB::table('settings')->insert(['user_id' => $user->id, 'key' => $key, 'value' => $value, 'created_at' => $savedAt, 'updated_at' => $savedAt]);
        }
    }

    protected function delivery(User $user, string $period): void
    {
        DigestDelivery::query()->create(['user_id' => $user->id, 'period_start' => $period, 'status' => DigestDelivery::SENT]);
    }

    protected function setting(User $user, string $key): ?string
    {
        return DB::table('settings')->where('user_id', $user->id)->where('key', $key)->value('value');
    }

    public function test_saved_digest_settings_become_one_digest_with_history_and_account_time_zone(): void
    {
        $weekly = User::factory()->create();
        $this->legacy($weekly, [
            'digest_enabled' => '1', 'digest_frequency' => 'weekly', 'digest_weekday' => '6', 'digest_hour' => '9',
            'digest_timezone' => 'Europe/Berlin', 'digest_tags' => '["news","ai"]', 'digest_ai_summary' => '1',
        ]);
        $this->delivery($weekly, '2026-11-14 08:00:00');
        $off = User::factory()->create();
        $this->legacy($off, ['digest_enabled' => '0', 'digest_hour' => '18']);
        $never = User::factory()->create();
        $zoneOnly = User::factory()->create();
        $this->legacy($zoneOnly, ['digest_timezone' => 'Asia/Tokyo']);

        $this->migration()->up();

        $digest = Digest::query()->where('user_id', $weekly->id)->sole();
        $this->assertSame(['Digest', 'weekly', 6, 9, ['news', 'ai'], true, true], [
            $digest->name, $digest->frequency, $digest->weekday, $digest->hour, $digest->tags, $digest->ai_summary, $digest->enabled,
        ]);
        $this->assertSame('2026-11-01 10:00:00', $digest->schedule_saved_at->toDateTimeString());
        $this->assertSame('Europe/Berlin', $this->setting($weekly, 'timezone'));
        $this->assertSame($digest->id, DigestDelivery::query()->sole()->digest_id);

        $disabled = Digest::query()->where('user_id', $off->id)->sole();
        $this->assertSame([false, 18, 'daily', [], false], [$disabled->enabled, $disabled->hour, $disabled->frequency, $disabled->tags, $disabled->ai_summary]);

        $this->assertSame(0, Digest::query()->where('user_id', $never->id)->count());
        $this->assertSame(0, Digest::query()->where('user_id', $zoneOnly->id)->count());
        $this->assertSame('Asia/Tokyo', $this->setting($zoneOnly, 'timezone'));
        $this->assertSame(0, DB::table('settings')->where('key', 'like', 'digest\_%')->count());
    }

    public function test_running_it_twice_changes_nothing_more(): void
    {
        $user = User::factory()->create();
        $this->legacy($user, ['digest_enabled' => '1', 'digest_hour' => '7']);
        $migration = $this->migration();

        $migration->up();
        $migration->up();

        $this->assertSame(1, Digest::query()->count());
    }

    public function test_down_restores_the_first_digest_and_the_digest_time_zone(): void
    {
        $user = User::factory()->create();
        $this->legacy($user, ['digest_enabled' => '1', 'digest_frequency' => 'weekly', 'digest_weekday' => '3', 'digest_hour' => '5', 'digest_timezone' => 'Europe/Paris', 'digest_tags' => '["a"]']);
        $migration = $this->migration();
        $migration->up();
        $user->digests()->create(['name' => 'Second', 'tags' => []]);

        $migration->down();

        $this->assertSame(['1', 'weekly', '3', '5', '["a"]', '0', 'Europe/Paris'], [
            $this->setting($user, 'digest_enabled'), $this->setting($user, 'digest_frequency'), $this->setting($user, 'digest_weekday'),
            $this->setting($user, 'digest_hour'), $this->setting($user, 'digest_tags'), $this->setting($user, 'digest_ai_summary'),
            $this->setting($user, 'digest_timezone'),
        ]);
        $this->assertNull($this->setting($user, 'timezone'));
    }
}
