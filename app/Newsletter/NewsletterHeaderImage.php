<?php

namespace App\Newsletter;

use App\Config\PublicStorage;
use App\Mail\MailUrl;
use App\Models\Newsletter;
use App\Models\NewsletterEdition;
use Illuminate\Support\Facades\Storage;

/**
 * One of two header images, both in header_image* columns: the newsletter's, shown on its public page, or an
 * edition's, shown in its mail. The upload is checked by size, content and dimensions,
 * never by file name, decoded and re-encoded without metadata into the widths in WIDTHS (none larger than the source),
 * and stored on the public disk as <folder>/<id>/<random>-<width>.<ext> (an edition's: <folder>/<id>/<number>-<random>-<width>.<ext>). The random part changes on every upload, so
 * caches never serve an old image. Files a sent edition's stored HTML names are kept when the image is replaced or
 * removed, so sent mails and archive pages keep showing it; account deletion removes the whole folder.
 */
final class NewsletterHeaderImage
{
    /** The storage folder of the newsletter's image and of the editions' images */
    public const string NEWSLETTER_FOLDER = 'newsletter-headers';
    public const string EDITION_FOLDER = 'newsletter-designs';

    public const int MAX_BYTES = 2 * 1024 * 1024;
    public const int MIN_WIDTH = 400;
    public const int MAX_SIDE = 6000;
    /** @var list<int> */
    public const array WIDTHS = [400, 800, 1200];

    private const array TYPES = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];

    /**
     * Replace the image. Returns why the image was refused, or null when it is stored and the old
     * files are gone.
     */
    public function store(Newsletter|NewsletterEdition $owner, string $bytes): ?string
    {
        if (strlen($bytes) > self::MAX_BYTES) {
            return 'The image must be at most 2 MB.';
        }
        $info = @getimagesizefromstring($bytes);
        $ext = $info === false ? null : self::TYPES[$info[2]] ?? null;
        if ($info === false || $ext === null) {
            return 'The header image must be a JPEG, PNG or WebP picture.';
        }
        [$width, $height] = $info;
        if ($width > self::MAX_SIDE || $height > self::MAX_SIDE) {
            return 'The image must be at most ' . self::MAX_SIDE . ' pixels wide and high.';
        }
        if ($width < self::MIN_WIDTH) {
            return 'The image must be at least ' . self::MIN_WIDTH . ' pixels wide.';
        }
        $source = @imagecreatefromstring($bytes);
        if ($source === false) {
            return 'The header image must be a JPEG, PNG or WebP picture.';
        }

        if ($ext !== 'jpg') {
            imagepalettetotruecolor($source);
            imagealphablending($source, false);
            imagesavealpha($source, true);
        }

        $base = ($owner instanceof NewsletterEdition ? self::EDITION_FOLDER : self::NEWSLETTER_FOLDER) . '/' . $this->folderId($owner) . '/' . ($owner instanceof NewsletterEdition ? $owner->number . '-' : '') . bin2hex(random_bytes(8));
        $disk = Storage::disk('public');
        $largest = 0;
        foreach (self::WIDTHS as $target) {
            if ($target > $width) {
                continue;
            }
            $scaled = imagescale($source, $target, (int) round($height * $target / $width));
            $data = $scaled === false ? null : $this->encode($scaled, $ext);
            if ($data === null || !$disk->put($base . '-' . $target . '.' . $ext, $data)) {
                $this->deleteFiles($owner, $base, $ext, $largest);

                return 'The image could not be processed.';
            }
            $largest = $target;
        }

        $old = $this->current($owner);
        $owner->update([
            'header_image' => $base,
            'header_image_ext' => $ext,
            'header_image_width' => $largest,
            'header_image_height' => (int) round($height * $largest / $width),
        ]);
        $this->deleteFiles($owner, ...$old);

        return null;
    }

    /**
     * Delete the image and its files.
     */
    public function remove(Newsletter|NewsletterEdition $owner): void
    {
        $old = $this->current($owner);
        $owner->update(['header_image' => null, 'header_image_ext' => null, 'header_image_width' => null, 'header_image_height' => null]);
        $this->deleteFiles($owner, ...$old);
    }

    /**
     * The stored paths of an image with this base: every width up to the largest one.
     * @return list<string>
     */
    public static function paths(?string $base, ?string $ext, int $largest): array
    {
        if ($base === null || $ext === null) {
            return [];
        }

        return array_map(fn (int $width) => $base . '-' . $width . '.' . $ext, array_values(array_filter(self::WIDTHS, fn (int $width) => $width <= $largest)));
    }

    /**
     * What a page needs to show the image: the largest file's absolute address, the responsive set, and the size of the
     * largest file. Null without an image.
     * @return array{src: string, srcset: string, width: int, height: int}|null
     */
    public static function sources(Newsletter|NewsletterEdition $owner): ?array
    {
        $largest = (int) $owner->getAttribute('header_image_width');
        $paths = self::paths($owner->getAttribute('header_image'), $owner->getAttribute('header_image_ext'), $largest);
        if ($paths === []) {
            return null;
        }
        $urls = array_map(fn (string $path) => PublicStorage::bucketUrl($path) ?? MailUrl::to('storage/' . $path), $paths);
        $widths = array_values(array_filter(self::WIDTHS, fn (int $width) => $width <= $largest));

        return [
            'src' => end($urls),
            'srcset' => implode(', ', array_map(fn (string $url, int $width) => $url . ' ' . $width . 'w', $urls, $widths)),
            'width' => $largest,
            'height' => (int) $owner->getAttribute('header_image_height'),
        ];
    }

    /**
     * The stored image's base, type and largest width.
     * @return array{0: string|null, 1: string|null, 2: int}
     */
    private function current(Newsletter|NewsletterEdition $owner): array
    {
        return [$owner->getAttribute('header_image'), $owner->getAttribute('header_image_ext'), (int) $owner->getAttribute('header_image_width')];
    }

    /**
     * The public id of the newsletter whose folder holds the image.
     */
    private function folderId(Newsletter|NewsletterEdition $owner): string
    {
        $newsletter = $owner instanceof Newsletter ? $owner : $owner->user->newsletter;

        return (string) $newsletter?->public_id;
    }

    /**
     * Delete an image's files, unless a sent edition's stored HTML names them.
     */
    private function deleteFiles(Newsletter|NewsletterEdition $owner, ?string $base, ?string $ext, int $largest): void
    {
        $paths = self::paths($base, $ext, $largest);
        if ($paths === []) {
            return;
        }
        $sent = NewsletterEdition::query()
            ->where('user_id', $owner->user_id)
            ->where('status', NewsletterEdition::SENT)
            ->where('html', 'like', '%' . $base . '%')
            ->exists();
        if (!$sent) {
            Storage::disk('public')->delete($paths);
        }
    }

    private function encode(\GdImage $image, string $ext): ?string
    {
        if ($ext === 'jpg') {
            // JPEG has no alpha: a transparent source can't reach here, its type is PNG or WebP
            $encoded = fn () => imagejpeg($image, null, 85);
        } elseif ($ext === 'png') {
            imagesavealpha($image, true);
            $encoded = fn () => imagepng($image, null, 6);
        } else {
            imagesavealpha($image, true);
            $encoded = fn () => imagewebp($image, null, 85);
        }
        ob_start();
        $ok = $encoded();
        $data = (string) ob_get_clean();

        return $ok && $data !== '' ? $data : null;
    }
}
