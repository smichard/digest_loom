<?php

namespace App\Newsletter;

use App\Config\PublicStorage;
use App\Mail\MailUrl;
use App\Models\Newsletter;
use Illuminate\Support\Facades\Storage;

/**
 * A newsletter's header image. The upload is checked by size, content and dimensions, never by file name, decoded and
 * re-encoded without metadata into the widths in WIDTHS (none larger than the source), and stored on the public disk as
 * newsletter-headers/<id>/<random>-<width>.<ext>. The random part changes on every upload, so caches never serve an old
 * image.
 */
final class NewsletterHeaderImage
{
    public const int MAX_BYTES = 2 * 1024 * 1024;
    public const int MIN_WIDTH = 400;
    public const int MAX_SIDE = 6000;
    /** @var list<int> */
    public const array WIDTHS = [400, 800, 1200];

    private const array TYPES = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];

    /**
     * Replace the newsletter's header image. Returns why the image was refused, or null when it is stored and the old
     * files are gone.
     */
    public function store(Newsletter $newsletter, string $bytes): ?string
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

        $base = 'newsletter-headers/' . $newsletter->public_id . '/' . bin2hex(random_bytes(8));
        $disk = Storage::disk('public');
        $largest = 0;
        foreach (self::WIDTHS as $target) {
            if ($target > $width) {
                continue;
            }
            $scaled = imagescale($source, $target, (int) round($height * $target / $width));
            $data = $scaled === false ? null : $this->encode($scaled, $ext);
            if ($data === null || !$disk->put($base . '-' . $target . '.' . $ext, $data)) {
                $this->deleteFiles($base, $ext, $largest);

                return 'The image could not be processed.';
            }
            $largest = $target;
        }

        $old = [$newsletter->header_image, $newsletter->header_image_ext, (int) $newsletter->header_image_width];
        $newsletter->update([
            'header_image' => $base,
            'header_image_ext' => $ext,
            'header_image_width' => $largest,
            'header_image_height' => (int) round($height * $largest / $width),
        ]);
        $this->deleteFiles(...$old);

        return null;
    }

    /**
     * Delete the image and its files.
     */
    public function remove(Newsletter $newsletter): void
    {
        $old = [$newsletter->header_image, $newsletter->header_image_ext, (int) $newsletter->header_image_width];
        $newsletter->update(['header_image' => null, 'header_image_ext' => null, 'header_image_width' => null, 'header_image_height' => null]);
        $this->deleteFiles(...$old);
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
    public static function sources(Newsletter $newsletter): ?array
    {
        $largest = (int) $newsletter->header_image_width;
        $paths = self::paths($newsletter->header_image, $newsletter->header_image_ext, $largest);
        if ($paths === []) {
            return null;
        }
        $urls = array_map(fn (string $path) => PublicStorage::bucketUrl($path) ?? MailUrl::to('storage/' . $path), $paths);
        $widths = array_values(array_filter(self::WIDTHS, fn (int $width) => $width <= $largest));

        return [
            'src' => end($urls),
            'srcset' => implode(', ', array_map(fn (string $url, int $width) => $url . ' ' . $width . 'w', $urls, $widths)),
            'width' => $largest,
            'height' => (int) $newsletter->header_image_height,
        ];
    }

    private function deleteFiles(?string $base, ?string $ext, int $largest): void
    {
        $paths = self::paths($base, $ext, $largest);
        if ($paths !== []) {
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
