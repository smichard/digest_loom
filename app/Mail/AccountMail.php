<?php

namespace App\Mail;

use App\Auth\EmailAddress;
use App\Models\User;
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
 * Mail to a suspended account is refused when it would be sent, except for the deletion notice (see
 * $toSuspended).
 *
 * Subclasses use the views mail.layout (HTML) and mail.layout-text (plain text) and fill their sections
 * "content" and "reason". The layout adds the brand header and footer (mail.partials.header and mail.partials.footer),
 * which embed the logo PNGs of resources/images/brand/mail in the message itself, so an account email never loads
 * an image from a server. The newsletter edition (mail.newsletter) has its own layout and is branded separately.
 */
abstract class AccountMail extends Mailable implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;
    use SerializesModels;

    /**
     * Postal address in the footer of every account email, HTML and plain text alike. A placeholder: the go-live
     * bead rss-mx9.2 replaces it with the real one.
     */
    public const string FOOTER_ADDRESS = 'Example Street 1, 12345 Example City, Country';

    public int $tries = 3;

    /** @var int[] Seconds before the second and third attempt */
    public array $backoff = [60, 300];

    /** Whether the mail still goes to a suspended account: only the deletion notice does */
    protected bool $toSuspended = false;

    /**
     * Send the mail unless it is addressed to a suspended account, which gets nothing but the deletion notice. The
     * queue and sendNow() both end up here, so the check applies when the mail actually goes out.
     */
    public function send($mailer)
    {
        if (!$this->toSuspended && $this->addressedToSuspendedAccount()) {
            Log::info('Account email to a suspended account not sent', ['mail' => class_basename($this)]);
            return null;
        }

        return parent::send($mailer);
    }

    /**
     * Whether a recipient's address belongs to a suspended account and to no account in use: addresses aren't
     * unique, and an active account with the same address still gets its mail.
     */
    protected function addressedToSuspendedAccount(): bool
    {
        foreach (array_column($this->to, 'address') as $address) {
            $accounts = User::query()->whereRaw('lower(email) = ?', [EmailAddress::normalize((string) $address)])->get(['id', 'suspended_at']);
            if ($accounts->isNotEmpty() && $accounts->every(fn (User $user) => $user->isSuspended())) {
                return true;
            }
        }

        return false;
    }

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
