<?php

namespace Tests\Feature\Billing;

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\InteractsWithBilling;
use Tests\TestCase;

final class SubscriptionTest extends TestCase
{
    use InteractsWithBilling;
    use RefreshDatabase;

    public static function statuses(): array
    {
        return [
            'active' => ['active', true],
            'trialing' => ['trialing', true],
            'past due keeps the plan while Paddle retries' => ['past_due', true],
            'paused' => ['paused', false],
            'canceled' => ['canceled', false],
            'unknown' => ['something_new', false],
        ];
    }

    #[DataProvider('statuses')]
    public function test_status_decides_entitlement(string $status, bool $entitling): void
    {
        $subscription = $this->subscribe(User::factory()->create(), attributes: ['status' => $status]);

        $this->assertSame($entitling, $subscription->isEntitling());
    }

    public function test_scheduled_cancel_entitles_until_its_date(): void
    {
        $subscription = $this->subscribe(User::factory()->create(), attributes: ['scheduled_cancel_at' => Carbon::parse('2027-01-31 12:00:00')]);

        $this->assertTrue($subscription->isEntitling(Carbon::parse('2027-01-31 11:59:59')));
        $this->assertFalse($subscription->isEntitling(Carbon::parse('2027-01-31 12:00:00')));
        $this->assertFalse($subscription->isEntitling(Carbon::parse('2027-02-15')));
    }

    public function test_event_time_keeps_its_microseconds(): void
    {
        $subscription = $this->subscribe(User::factory()->create(), attributes: ['last_event_at' => Carbon::parse('2024-04-12T11:24:55.637846Z')]);

        $this->assertSame('2024-04-12 11:24:55.637846', $subscription->fresh()?->last_event_at->format('Y-m-d H:i:s.u'));
    }

    public function test_deleting_the_user_deletes_the_subscription(): void
    {
        $user = User::factory()->create();
        $this->subscribe($user);

        $user->delete();

        $this->assertSame(0, Subscription::query()->count());
    }
}
