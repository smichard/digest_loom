<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * A user's newsletter: its permanent random ID, its name (free text, not unique), the introduction of its public
 * archive and whether that archive is public, and the design its editions are rendered with. Created on the first save in the menu.
 *
 * @property int $id
 * @property int $user_id
 * @property string $public_id
 * @property string $name
 * @property string $introduction
 * @property bool $archive_public
 * @property string $archive_layout
 * @property string|null $header_image
 * @property string|null $header_image_ext
 * @property int|null $header_image_width
 * @property int|null $header_image_height
 * @property string|null $author_name
 * @property string|null $author_linkedin
 * @property string|null $author_picture
 * @property string|null $author_picture_ext
 * @property string $design_template "list", "cards" or "grid"
 * @property list<string>|null $design_blocks The enabled blocks in their order, null for the default
 * @property string|null $design_tagline
 * @property string|null $design_closing
 * @property string|null $design_footer
 * @property string $design_accent "#rrggbb"
 * @property string|null $design_image
 * @property string|null $design_image_ext
 * @property int|null $design_image_width
 * @property int|null $design_image_height
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read User $user
 */
class Newsletter extends Model
{
    public const int MAX_NAME = 60;
    public const int MIN_NAME = 3;
    public const int MAX_INTRODUCTION = 1000;
    public const int MAX_AUTHOR_NAME = 60;
    /** An https address on linkedin.com or a subdomain, with a path of /in/ and a profile name */
    public const string LINKEDIN_PATTERN = '~^https://([a-z0-9-]+\.)*linkedin\.com/in/[^\s]+$~i';
    public const string LAYOUT_LIST = 'list';
    public const string LAYOUT_GALLERY = 'gallery';
    public const int PUBLIC_ID_LENGTH = 12;
    private const string PUBLIC_ID_ALPHABET = 'abcdefghijklmnopqrstuvwxyz0123456789';

    protected $fillable = ['user_id', 'name', 'introduction', 'archive_public', 'archive_layout', 'header_image', 'header_image_ext', 'header_image_width', 'header_image_height', 'author_name', 'author_linkedin', 'author_picture', 'author_picture_ext', 'design_template', 'design_blocks', 'design_tagline', 'design_closing', 'design_footer', 'design_accent', 'design_image', 'design_image_ext', 'design_image_width', 'design_image_height'];

    protected function casts(): array
    {
        return [
            'archive_public' => 'boolean',
            'design_blocks' => 'array',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The name as a path segment: lower-cased, letters reduced to a-z, every run of other characters one hyphen, or
     * "newsletter" when nothing is left. resources/js/newsletter.js has the same rules for the menu's preview.
     */
    public static function urlName(string $name): string
    {
        $segment = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower(Str::ascii($name))), '-');

        return $segment === '' ? 'newsletter' : $segment;
    }

    /**
     * A new random ID: 12 characters of [a-z0-9], valid as the local part of an address.
     */
    public static function newPublicId(): string
    {
        $id = '';
        for ($i = 0; $i < self::PUBLIC_ID_LENGTH; $i++) {
            $id .= self::PUBLIC_ID_ALPHABET[random_int(0, strlen(self::PUBLIC_ID_ALPHABET) - 1)];
        }

        return $id;
    }

    protected static function booted(): void
    {
        // The ID is made when the newsletter is created, retried on the rare conflict by the unique index
        static::creating(function (Newsletter $newsletter) {
            do {
                $newsletter->public_id = self::newPublicId();
            } while (self::query()->where('public_id', $newsletter->public_id)->exists());
        });
        // and never changes afterwards, whatever is saved
        static::updating(function (Newsletter $newsletter) {
            $newsletter->public_id = $newsletter->getOriginal('public_id');
        });
    }
}
