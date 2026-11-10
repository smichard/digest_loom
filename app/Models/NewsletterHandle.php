<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * A newsletter's handle, derived from its name: the archive path `/n/<handle>` and, with a newsletter domain, the
 * sender's local part. The current one has no retired_at; a retired one stays reserved for its newsletter for
 * RESERVED_DAYS.
 *
 * @property int $id
 * @property string $handle
 * @property int $newsletter_id
 * @property Carbon|null $retired_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Newsletter $newsletter
 */
class NewsletterHandle extends Model
{
    public const int RESERVED_DAYS = 90;
    public const int MIN = 3;
    public const int MAX = 40;

    /** Handles no newsletter gets: mailbox names that mail providers and readers expect to belong to the operator */
    public const array RESERVED = [
        'postmaster', 'abuse', 'admin', 'administrator', 'hostmaster', 'webmaster', 'root', 'mailer_daemon',
        'noreply', 'no_reply', 'security', 'support', 'info',
    ];

    public const string TAKEN = 'This name is already taken.';
    public const string UNUSABLE = 'This name can\'t be used, choose another one.';
    public const string TOO_SHORT = 'This name can\'t be used, it needs at least ' . self::MIN . ' letters or digits.';

    /**
     * The handle of a name: ASCII, lower-cased, every run of other characters one underscore, at most MAX
     * characters. resources/js/newsletter.js has the same rules for the menu's live preview.
     */
    public static function from(string $name): string
    {
        $handle = trim((string) preg_replace('/[^a-z0-9]+/', '_', strtolower(Str::ascii($name))), '_');

        return rtrim(substr($handle, 0, self::MAX), '_');
    }

    /**
     * Why a handle can't be used, or null when it can. The sender address's local part is reserved too, so no
     * newsletter sends as the installation itself.
     */
    public static function refusal(string $handle): ?string
    {
        if (strlen($handle) < self::MIN) {
            return self::TOO_SHORT;
        }
        $sender = self::from(Str::before((string) config('mail.from.address'), '@'));

        return in_array($handle, [...self::RESERVED, $sender], true) ? self::UNUSABLE : null;
    }

    protected $fillable = ['handle', 'newsletter_id', 'retired_at'];

    protected function casts(): array
    {
        return [
            'retired_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Newsletter, $this>
     */
    public function newsletter(): BelongsTo
    {
        return $this->belongsTo(Newsletter::class);
    }
}
