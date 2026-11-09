<?php

namespace Tests\Feature\Migrations;

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class DigestDeliveriesMigrationTest extends TestCase
{
    use RefreshDatabase;

    protected function migration(): Migration
    {
        return require database_path('migrations/2026_11_10_000000_create_digest_deliveries_table.php');
    }

    public function test_round_trips_with_the_unique_period_per_user(): void
    {
        $migration = $this->migration();

        $migration->down();
        $this->assertFalse(Schema::hasTable('digest_deliveries'));

        $migration->up();
        $this->assertTrue(Schema::hasIndex('digest_deliveries', ['user_id', 'period_start'], 'unique'));

        $user = User::factory()->create();
        $user->digestDeliveries()->create(['period_start' => '2026-11-09 06:00:00', 'status' => 'pending']);
        $this->expectException(UniqueConstraintViolationException::class);
        $user->digestDeliveries()->create(['period_start' => '2026-11-09 06:00:00', 'status' => 'pending']);
    }

    public function test_deliveries_go_with_their_user(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $user->digestDeliveries()->create(['period_start' => '2026-11-09 06:00:00', 'status' => 'sent']);
        $other->digestDeliveries()->create(['period_start' => '2026-11-09 06:00:00', 'status' => 'sent']);

        $user->delete();

        $this->assertSame(0, $user->digestDeliveries()->count());
        $this->assertSame(1, $other->digestDeliveries()->count());
    }
}
