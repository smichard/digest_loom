<?php

namespace App\Jobs;

use App\Models\DigestDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Prepare and send one digest delivery. Only a pending delivery is worked on, so a job that runs again (a retry or
 * a second worker) never sends a period twice.
 */
class SendDigestJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 3;

    /** @var int[] Seconds before the second and third attempt */
    public array $backoff = [60, 300];

    /**
     * Below the database queue's retry_after of 90 seconds, so a slow attempt is never picked up a second time
     * while it still runs.
     */
    public int $timeout = 75;

    public function __construct(
        public readonly int $deliveryId,
    ) {
    }

    public function handle(): void
    {
        $delivery = $this->pendingDelivery();
        if ($delivery === null) {
            return;
        }
    }

    /**
     * Called by the queue once every attempt failed.
     */
    public function failed(?Throwable $exception): void
    {
        Log::warning('Digest could not be sent', ['delivery_id' => $this->deliveryId, 'error' => $exception?->getMessage()]);
        DigestDelivery::query()->whereKey($this->deliveryId)->where('status', DigestDelivery::PENDING)->update(['status' => DigestDelivery::FAILED]);
    }

    protected function pendingDelivery(): ?DigestDelivery
    {
        return DigestDelivery::query()->with('user')->whereKey($this->deliveryId)->where('status', DigestDelivery::PENDING)->first();
    }
}
