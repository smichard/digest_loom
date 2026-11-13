<?php

namespace App\Newsletter;

use App\Config\PublicStorage;
use App\Mail\MailUrl;
use App\Models\Newsletter;
use Illuminate\Support\Facades\Storage;

/**
 * A newsletter owner's profile picture. The upload is checked by size and content, never by file name, cropped to a
 * centred square, re-encoded without metadata into the sizes in SIZES and stored on the public disk as
 * newsletter-authors/<id>/<random>-<size>.<ext>. The random part changes on every upload, so caches never serve an old
 * picture.
 */
final class NewsletterAuthorPicture
{
    public const int MAX_BYTES = 4 * 1024 * 1024;
    public const int MIN_SIDE = 200;
    public const int MAX_SIDE = 6000;
    /** @var list<int> */
    public const array SIZES = [96, 256];

    private const array TYPES = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];

    /**
     * Replace the newsletter's picture. Returns why the picture was refused, or null when it is stored and the old
     * files are gone.
     */
    public function store(Newsletter $newsletter, string $bytes): ?string
    {
        if (strlen($bytes) > self::MAX_BYTES) {
            return 'The picture must be at most 4 MB.';
        }
        $info = @getimagesizefromstring($bytes);
        $ext = $info === false ? null : self::TYPES[$info[2]] ?? null;
        if ($info === false || $ext === null) {
            return 'The profile picture must be a JPEG, PNG or WebP picture.';
        }
        [$width, $height] = $info;
        if ($width > self::MAX_SIDE || $height > self::MAX_SIDE) {
            return 'The picture must be at most ' . self::MAX_SIDE . ' pixels wide and high.';
        }
        if ($width < self::MIN_SIDE || $height < self::MIN_SIDE) {
            return 'The picture must be at least ' . self::MIN_SIDE . ' pixels wide and high.';
        }
        $source = @imagecreatefromstring($bytes);
        if ($source === false) {
            return 'The profile picture must be a JPEG, PNG or WebP picture.';
        }
        $side = min($width, $height);
        $square = imagecrop($source, ['x' => intdiv($width - $side, 2), 'y' => intdiv($height - $side, 2), 'width' => $side, 'height' => $side]);
        if ($square === false) {
            return 'The picture could not be processed.';
        }
        if ($ext !== 'jpg') {
            imagepalettetotruecolor($square);
            imagealphablending($square, false);
            imagesavealpha($square, true);
        }

        $base = 'newsletter-authors/' . $newsletter->public_id . '/' . bin2hex(random_bytes(8));
        $disk = Storage::disk('public');
        foreach (self::SIZES as $size) {
            $scaled = imagescale($square, $size, $size);
            $data = $scaled === false ? null : $this->encode($scaled, $ext);
            if ($data === null || !$disk->put($base . '-' . $size . '.' . $ext, $data)) {
                $this->deleteFiles($base, $ext);

                return 'The picture could not be processed.';
            }
        }

        $old = [$newsletter->author_picture, $newsletter->author_picture_ext];
        $newsletter->update(['author_picture' => $base, 'author_picture_ext' => $ext]);
        $this->deleteFiles(...$old);

        return null;
    }

    /**
     * Delete the picture and its files.
     */
    public function remove(Newsletter $newsletter): void
    {
        $old = [$newsletter->author_picture, $newsletter->author_picture_ext];
        $newsletter->update(['author_picture' => null, 'author_picture_ext' => null]);
        $this->deleteFiles(...$old);
    }

    /**
     * The stored paths of a picture with this base: one per size.
     * @return list<string>
     */
    public static function paths(?string $base, ?string $ext): array
    {
        if ($base === null || $ext === null) {
            return [];
        }

        return array_map(fn (int $size) => $base . '-' . $size . '.' . $ext, self::SIZES);
    }

    /**
     * The address of the largest stored picture, relative to the site, or null without one.
     */
    public static function url(Newsletter $newsletter): ?string
    {
        $path = self::paths($newsletter->author_picture, $newsletter->author_picture_ext)[1] ?? null;

        return $path === null ? null : PublicStorage::bucketUrl($path) ?? asset('storage/' . $path);
    }

    /**
     * The address of the picture for a mail, which needs an absolute one. Null without a picture.
     */
    public static function mailUrl(Newsletter $newsletter): ?string
    {
        $path = self::paths($newsletter->author_picture, $newsletter->author_picture_ext)[1] ?? null;

        return $path === null ? null : PublicStorage::bucketUrl($path) ?? MailUrl::to('storage/' . $path);
    }

    private function deleteFiles(?string $base, ?string $ext): void
    {
        $paths = self::paths($base, $ext);
        if ($paths !== []) {
            Storage::disk('public')->delete($paths);
        }
    }

    private function encode(\GdImage $image, string $ext): ?string
    {
        if ($ext === 'jpg') {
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
