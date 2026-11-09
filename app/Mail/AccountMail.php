<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Base of every account email (sign-in links, confirmations, notices). Always queued, so the web request never
 * waits for the mail server and known and unknown addresses take the same time to answer.
 *
 * Encrypted on the queue, so a sign-in link in a pending or failed job isn't readable from the database alone.
 *
 * Subclasses use the views mail.layout (HTML) and mail.layout-text (plain text) and fill their sections
 * "content" and "reason".
 */
abstract class AccountMail extends Mailable implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    /** @var int[] Seconds before the second and third attempt */
    public array $backoff = [60, 300];

    /**
     * Called by the queue once every attempt failed. Logs who should have got which mail, never the content or
     * its link, which may carry a token that is still valid.
     */
    public function failed(Throwable $exception): void
    {
        Log::warning('Account email could not be sent', [
            'mail' => class_basename($this),
            'to' => array_column($this->to, 'address'),
            'error' => $exception::class . ': ' . $exception->getMessage(),
        ]);
    }
}
