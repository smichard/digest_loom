<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One of a user's newsletter templates (at most four): the title, header, footer, accent colour and link layout an
 * edition is rendered with.
 *
 * @property int $id
 * @property int $user_id
 * @property int $position
 * @property string $name
 * @property string $title
 * @property string $header
 * @property string $footer
 * @property string $accent_color "#rrggbb"
 * @property string $layout "list" or "cards"
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class NewsletterTemplate extends Model
{
    public const string LIST = 'list';
    public const string CARDS = 'cards';
    public const array LAYOUTS = [self::LIST, self::CARDS];

    public const int MAX = 4;

    /** The values used until the user saves a template of their own */
    public const array DEFAULT = [
        'name' => 'Default',
        'title' => 'Newsletter',
        'header' => '',
        'footer' => '',
        'accent_color' => '#2563eb',
        'layout' => self::LIST,
    ];

    protected $fillable = ['user_id', 'position', 'name', 'title', 'header', 'footer', 'accent_color', 'layout'];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The values an edition is rendered with.
     * @return array{name: string, title: string, header: string, footer: string, accent_color: string, layout: string}
     */
    public function values(): array
    {
        return [
            'name' => $this->name,
            'title' => $this->title,
            'header' => $this->header,
            'footer' => $this->footer,
            'accent_color' => $this->accent_color,
            'layout' => $this->layout,
        ];
    }
}
