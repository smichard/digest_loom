<?php

namespace App\Http\Controllers;

use App\Billing\Billing;
use App\Billing\SubscriptionSync;
use App\Billing\WebhookSignature;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Paddle's webhook. It needs no session and no CSRF token: the signature over the raw body proves it comes from
 * Paddle. Each event is processed once, synchronously; a failure answers 500 so Paddle retries it.
 */
class BillingWebhookController extends Controller
{
    public function __invoke(Request $request, SubscriptionSync $sync): Response
    {
        abort_unless(Billing::active(), 404);

        $body = $request->getContent();
        if (!WebhookSignature::valid($request->header('Paddle-Signature'), $body, (string) config('billing.paddle.webhook_secret'))) {
            return response('Invalid signature', 401);
        }

        $event = json_decode($body, true);
        if (!is_array($event) || !is_string($event['event_id'] ?? null) || !is_string($event['event_type'] ?? null) || !is_string($event['occurred_at'] ?? null)) {
            return response('Malformed event', 400);
        }

        if (DB::table('paddle_events')->where('event_id', $event['event_id'])->exists()) {
            return response('Already processed', 200);
        }

        try {
            DB::transaction(function () use ($event, $sync): void {
                DB::table('paddle_events')->insert([
                    'event_id' => $event['event_id'],
                    'event_type' => $event['event_type'],
                    'occurred_at' => Carbon::parse($event['occurred_at'])->format('Y-m-d H:i:s.u'),
                    'processed_at' => now(),
                ]);

                if (str_starts_with($event['event_type'], 'subscription.')) {
                    $sync->apply($event);
                } else {
                    Log::info('Paddle event acknowledged without processing', ['event_id' => $event['event_id'], 'event_type' => $event['event_type']]);
                }
            });
        } catch (UniqueConstraintViolationException $exception) {
            // A concurrent delivery of the same event inserted it first
            if (DB::table('paddle_events')->where('event_id', $event['event_id'])->exists()) {
                return response('Already processed', 200);
            }
            throw $exception;
        }

        return response('OK', 200);
    }
}
