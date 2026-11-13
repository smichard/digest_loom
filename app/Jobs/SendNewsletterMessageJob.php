<?php

namespace App\Jobs;

use App\Http\Controllers\NewsletterLinkController;
use App\Mail\NewsletterEditionMail;
use App\Models\NewsletterDelivery;
use App\Models\NewsletterRecipient;
use App\Newsletter\NewsletterRenderer;
use App\Newsletter\Newsletters;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use DateTimeInterface;
use Throwable;

/**
 * Send one message of a newsletter edition. The delivery is claimed from pending to sending first, so a second run
 * of the job (a duplicate or a second worker) sends nothing. A mailer error puts it back to pending for the queue's
 * next attempt; a crash after the claim leaves it at sending, and it is never sent again: at most once, since a
 * duplicate to a recipient is worse than a missing message.
 */
class SendNewsletterMessageJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    /** Mailer errors before the delivery is failed; releases by the rate limiter don't count */
    public int $maxExceptions = 3;

    /** @var int[] Seconds before the second and third attempt */
    public array $backoff = [60, 300];

    /** Below the database queue's retry_after of 90 seconds */
    public int $timeout = 75;

    public function __construct(
        public readonly int $deliveryId,
    ) {
        $this->onQueue('newsletter');
    }

    /**
     * Rate limited releases count as attempts, so the job retries until a deadline instead of a number of tries.
     */
    public function retryUntil(): DateTimeInterface
    {
        return now()->addHours(12);
    }

    /**
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [new RateLimited('newsletter-mail')];
    }

    public function handle(): void
    {
        $claimed = NewsletterDelivery::query()->whereKey($this->deliveryId)->where('status', NewsletterDelivery::PENDING)
            ->update(['status' => NewsletterDelivery::SENDING]);
        if ($claimed === 0) {
            return;
        }

        $delivery = NewsletterDelivery::query()->with(['edition.user', 'recipient'])->find($this->deliveryId);
        // The account was deleted since the claim
        if ($delivery === null) {
            return;
        }

        $recipient = $delivery->recipient;
        if ($recipient === null || $recipient->status !== NewsletterRecipient::CONFIRMED) {
            $delivery->update(['status' => NewsletterDelivery::FAILED, 'error' => $recipient === null ? 'removed' : 'unsubscribed', 'email' => null]);
            return;
        }

        $edition = $delivery->edition;
        $user = $edition->user;
        $unsubscribeUrl = NewsletterLinkController::unsubscribeUrl($recipient);
        $documents = NewsletterRenderer::personalize((string) $edition->html, (string) $edition->text, $unsubscribeUrl);
        // Read for each message, so a rename during a long send switches the address for the remaining ones. Sending
        // needs a name; an edition sent before newsletters had names goes out as it would have then.
        $sender = $user->newsletter !== null
            ? Newsletters::sender($user->newsletter)
            : new Address((string) config('mail.from.address'), (string) ($edition->snapshot['design']['title'] ?? $edition->snapshot['template']['title'] ?? config('app.name')));

        try {
            Mail::to($delivery->email ?? $recipient->email)->sendNow(new NewsletterEditionMail(
                $edition->subject,
                $sender,
                (string) $user->email,
                $documents['html'],
                $documents['text'],
                $unsubscribeUrl,
            ));
        } catch (Throwable $exception) {
            // Not accepted by the mailer: the queue's next attempt may send it
            $delivery->update(['status' => NewsletterDelivery::PENDING]);
            throw $exception;
        }

        $delivery->update(['status' => NewsletterDelivery::SENT, 'sent_at' => now(), 'email' => null]);
    }

    /**
     * Called by the queue once the attempts are used up. The error is cut and has no address.
     */
    public function failed(?Throwable $exception): void
    {
        $delivery = NewsletterDelivery::query()->find($this->deliveryId);
        if ($delivery === null || !in_array($delivery->status, [NewsletterDelivery::PENDING, NewsletterDelivery::SENDING], true)) {
            return;
        }

        $error = (string) $exception?->getMessage();
        if ($delivery->email !== null) {
            $error = str_ireplace($delivery->email, '[address]', $error);
        }
        Log::warning('Newsletter message could not be sent', ['delivery_id' => $delivery->id, 'error' => mb_substr($error, 0, 300)]);
        $delivery->update(['status' => NewsletterDelivery::FAILED, 'error' => mb_substr($error, 0, 300) ?: 'failed', 'email' => null]);
    }
}
