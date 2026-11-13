<?php

namespace App\Newsletter;

use App\Models\Newsletter;
use App\Models\User;
use Illuminate\Validation\Rule;

/**
 * The design every edition of a newsletter is rendered with: one of three predefined templates, which only sets how
 * links are shown, the enabled content blocks in their order, the texts of the title, closing and footer blocks and
 * the accent colour. Until the newsletter exists, DEFAULT applies.
 */
final class NewsletterDesign
{
    public const string LIST = 'list';
    public const string CARDS = 'cards';
    public const string GRID = 'grid';
    /** @var list<string> */
    public const array TEMPLATES = [self::LIST, self::CARDS, self::GRID];

    public const string HEADER_IMAGE = 'header_image';
    public const string TITLE = 'title';
    public const string BODY = 'body';
    public const string LINKS = 'links';
    public const string CLOSING = 'closing';
    public const string FOOTER = 'footer';
    /** @var list<string> */
    public const array BLOCKS = [self::HEADER_IMAGE, self::TITLE, self::BODY, self::LINKS, self::CLOSING, self::FOOTER];

    public const int MAX_TEXT = 2000;
    public const string ACCENT_PATTERN = '/^#[0-9a-fA-F]{6}$/';

    public const string BLOCKS_MESSAGE = 'The blocks must include Links, each block at most once.';
    public const string ACCENT_MESSAGE = 'The accent colour must be a colour like #2563eb.';

    /** The design until the owner saves one */
    public const array DEFAULT = [
        'template' => self::LIST,
        'blocks' => [self::TITLE, self::BODY, self::LINKS, self::FOOTER],
        'tagline' => '',
        'closing' => '',
        'footer' => '',
        'accent' => '#2563eb',
    ];

    /**
     * The newsletter's design, or the default without a newsletter.
     * @return array{template: string, blocks: list<string>, tagline: string, closing: string, footer: string, accent: string}
     */
    public static function of(?Newsletter $newsletter): array
    {
        if ($newsletter === null) {
            return self::DEFAULT;
        }

        // A newsletter created in this request has no column defaults loaded
        return [
            'template' => $newsletter->design_template ?? self::DEFAULT['template'],
            'blocks' => $newsletter->design_blocks ?? self::DEFAULT['blocks'],
            'tagline' => $newsletter->design_tagline ?? '',
            'closing' => $newsletter->design_closing ?? '',
            'footer' => $newsletter->design_footer ?? '',
            'accent' => $newsletter->design_accent ?? self::DEFAULT['accent'],
        ];
    }

    /**
     * The menu's view of the design, with the address of the largest stored header image or null.
     * @return array{template: string, blocks: list<string>, tagline: string, closing: string, footer: string, accent: string, image: string|null}
     */
    public static function props(User $user): array
    {
        $newsletter = $user->newsletter;

        return [
            ...self::of($newsletter),
            'image' => $newsletter === null ? null : NewsletterHeaderImage::sources($newsletter, NewsletterHeaderImage::DESIGN)['src'] ?? null,
        ];
    }

    /**
     * What the menu needs to check a design before saving it.
     * @return array{templates: list<string>, blocks: list<string>, max_text: int, image_max_bytes: int, image_min_width: int}
     */
    public static function limits(): array
    {
        return [
            'templates' => self::TEMPLATES,
            'blocks' => self::BLOCKS,
            'max_text' => self::MAX_TEXT,
            'image_max_bytes' => NewsletterHeaderImage::MAX_BYTES,
            'image_min_width' => NewsletterHeaderImage::MIN_WIDTH,
        ];
    }

    /**
     * Why a block list can't be saved, or null when it can: it names only known blocks, each at most once, and Links.
     */
    public static function blocksError(mixed $blocks): ?string
    {
        if (!is_array($blocks) || !array_is_list($blocks)) {
            return self::BLOCKS_MESSAGE;
        }
        foreach ($blocks as $block) {
            if (!is_string($block) || !in_array($block, self::BLOCKS, true)) {
                return self::BLOCKS_MESSAGE;
            }
        }
        if (count(array_unique($blocks)) !== count($blocks) || !in_array(self::LINKS, $blocks, true)) {
            return self::BLOCKS_MESSAGE;
        }

        return null;
    }

    /**
     * The rules a design save is validated with.
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'template' => ['required', 'string', Rule::in(self::TEMPLATES)],
            'blocks' => ['required', 'array', function (string $attribute, mixed $value, \Closure $fail) {
                $error = self::blocksError($value);
                if ($error !== null) {
                    $fail($error);
                }
            }],
            'tagline' => ['nullable', 'string', 'max:' . self::MAX_TEXT],
            'closing' => ['nullable', 'string', 'max:' . self::MAX_TEXT],
            'footer' => ['nullable', 'string', 'max:' . self::MAX_TEXT],
            'accent' => ['required', 'string', 'regex:' . self::ACCENT_PATTERN],
        ];
    }

    /**
     * The messages of the rules.
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'tagline.max' => 'The tagline can have at most ' . self::MAX_TEXT . ' characters.',
            'closing.max' => 'The closing text can have at most ' . self::MAX_TEXT . ' characters.',
            'footer.max' => 'The footer can have at most ' . self::MAX_TEXT . ' characters.',
            'accent.regex' => self::ACCENT_MESSAGE,
        ];
    }
}
