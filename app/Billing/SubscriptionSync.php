<?php

namespace App\Billing;

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Applies a Paddle subscription.* webhook event to the account's subscription row.
 */
class SubscriptionSync
{
    /**
     * Store the subscription's reported state, unless the event is older than the last one applied to the same
     * subscription, or it belongs to an older subscription that has ended while the account has an entitling one.
     * Events of unknown accounts are logged and otherwise ignored.
     * @param array<string, mixed> $event
     */
    public function apply(array $event): void
    {
        $data = is_array($event['data'] ?? null) ? $event['data'] : [];
        $subscriptionId = $data['id'] ?? null;
        if (!is_string($subscriptionId) || $subscriptionId === '') {
            Log::warning('Paddle subscription event without a subscription ID', ['event_id' => $event['event_id'] ?? null]);
            return;
        }

        $customerId = is_string($data['customer_id'] ?? null) ? $data['customer_id'] : null;
        $user = $this->user($data, $customerId);
        if ($user === null) {
            Log::info('Paddle subscription event for no known account', ['event_id' => $event['event_id'] ?? null, 'subscription_id' => $subscriptionId]);
            return;
        }
        if ($customerId !== null && $user->paddle_customer_id === null) {
            $user->forceFill(['paddle_customer_id' => $customerId])->save();
        }

        $occurredAt = Carbon::parse((string) $event['occurred_at']);
        $values = [
            'user_id' => $user->id,
            'paddle_subscription_id' => $subscriptionId,
            'status' => is_string($data['status'] ?? null) ? $data['status'] : Subscription::CANCELED,
            'price_id' => $this->priceId($data),
            'current_period_ends_at' => $this->time($data['current_billing_period']['ends_at'] ?? null),
            'scheduled_cancel_at' => ($data['scheduled_change']['action'] ?? null) === 'cancel' ? $this->time($data['scheduled_change']['effective_at'] ?? null) : null,
            'last_event_at' => $occurredAt,
        ];
        $incoming = new Subscription($values);

        $existing = Subscription::query()->where('user_id', $user->id)->first();
        if ($existing !== null) {
            if ($existing->paddle_subscription_id === $subscriptionId && $occurredAt->lessThan($existing->last_event_at)) {
                Log::info('Older Paddle event ignored', ['event_id' => $event['event_id'] ?? null, 'subscription_id' => $subscriptionId]);
                return;
            }
            if ($existing->paddle_subscription_id !== $subscriptionId && $existing->isEntitling() && !$incoming->isEntitling()) {
                Log::info('Event of an ended subscription ignored, the account has an entitling one', ['event_id' => $event['event_id'] ?? null, 'subscription_id' => $subscriptionId]);
                return;
            }
        }

        // Keep the known price when an event doesn't name one
        if ($values['price_id'] === null && $existing?->paddle_subscription_id === $subscriptionId) {
            unset($values['price_id']);
        }
        ($existing ?? new Subscription())->fill($values)->save();
    }

    /**
     * The account from custom_data.user_id, set at checkout, or else the only account with the Paddle customer.
     * @param array<string, mixed> $data
     */
    protected function user(array $data, ?string $customerId): ?User
    {
        $userId = $data['custom_data']['user_id'] ?? null;
        if ((is_string($userId) && ctype_digit($userId)) || is_int($userId)) {
            $user = User::query()->find((int) $userId);
            if ($user !== null) {
                return $user;
            }
        }

        if ($customerId === null) {
            return null;
        }
        $users = User::query()->where('paddle_customer_id', $customerId);

        return $users->count() === 1 ? $users->first() : null;
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function priceId(array $data): ?string
    {
        $price = $data['items'][0]['price']['id'] ?? null;
        return is_string($price) && $price !== '' ? $price : null;
    }

    protected function time(mixed $value): ?Carbon
    {
        return is_string($value) && $value !== '' ? Carbon::parse($value) : null;
    }
}
