<?php

namespace Tests\Feature\Digest;

use App\Models\Digest;
use App\Models\DigestDelivery;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class DigestModelTest extends TestCase
{
    use RefreshDatabase;

    protected function digest(User $user, string $name = 'Morning'): Digest
    {
        return $user->digests()->create(['name' => $name, 'tags' => ['news']]);
    }

    protected function delivery(Digest $digest, string $period = '2026-11-16 07:00:00'): DigestDelivery
    {
        return DigestDelivery::query()->create([
            'user_id' => $digest->user_id,
            'digest_id' => $digest->id,
            'period_start' => $period,
            'status' => DigestDelivery::PENDING,
        ]);
    }

    public function test_a_digest_has_defaults_and_casts(): void
    {
        $digest = $this->digest(User::factory()->create())->fresh();

        $this->assertSame(['daily', 1, 7, ['news'], false, true, null], [
            $digest->frequency, $digest->weekday, $digest->hour, $digest->tags, $digest->ai_summary, $digest->enabled, $digest->schedule_saved_at,
        ]);
    }

    public function test_a_user_cannot_have_two_digests_with_one_name_but_two_users_can(): void
    {
        $user = User::factory()->create();
        $this->digest($user);
        $this->digest(User::factory()->create());

        $this->expectException(QueryException::class);
        $this->digest($user);
    }

    public function test_deleting_the_user_deletes_the_digests_and_their_deliveries(): void
    {
        $user = User::factory()->create();
        $this->delivery($this->digest($user));

        $user->delete();

        $this->assertSame(0, Digest::query()->count());
        $this->assertSame(0, DigestDelivery::query()->count());
    }

    public function test_two_digests_can_have_deliveries_for_one_period_but_one_digest_cannot(): void
    {
        $user = User::factory()->create();
        $morning = $this->digest($user);
        $this->delivery($morning);
        $this->delivery($this->digest($user, 'Evening'));

        $this->assertSame(2, DigestDelivery::query()->count());
        $this->expectException(QueryException::class);
        $this->delivery($morning);
    }

    public function test_deleting_a_digest_deletes_its_deliveries(): void
    {
        $digest = $this->digest(User::factory()->create());
        $this->delivery($digest);

        $digest->delete();

        $this->assertSame(0, DigestDelivery::query()->count());
    }
}
