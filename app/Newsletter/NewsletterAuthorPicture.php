<?php

namespace App\Newsletter;

use App\Config\PublicStorage;
use App\Mail\MailUrl;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/**
 * An account's profile picture, the byline's picture of its newsletter. The upload is checked by size and content,
 * never by file name, cropped to a centred square, re-encoded without metadata into the sizes in SIZES and stored on
 * the public disk as author-pictures/<user id>/<random>-<size>.<ext>. The random part changes on every upload, so
 * caches never serve an old picture. Pictures uploaded before the details moved to the account are still in
 * newsletter-authors/<newsletter id>/ (the stored base path says where), and are deleted when replaced or removed.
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
     * Replace the account's picture. Returns why the picture was refused, or null when it is stored and the old
     * files are gone.
     */
    public function store(User $user, string $bytes): ?string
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

        $base = 'author-pictures/' . $user->id . '/' . bin2hex(random_bytes(8));
        $disk = Storage::disk('public');
        foreach (self::SIZES as $size) {
            $scaled = imagescale($square, $size, $size);
            $data = $scaled === false ? null : $this->encode($scaled, $ext);
            if ($data === null || !$disk->put($base . '-' . $size . '.' . $ext, $data)) {
                $this->deleteFiles($base, $ext);

                return 'The picture could not be processed.';
            }
        }

        $old = [$user->author_picture, $user->author_picture_ext];
        $user->update(['author_picture' => $base, 'author_picture_ext' => $ext]);
        $this->deleteFiles(...$old);

        return null;
    }

    /**
     * Delete the picture and its files.
     */
    public function remove(User $user): void
    {
        $old = [$user->author_picture, $user->author_picture_ext];
        $user->update(['author_picture' => null, 'author_picture_ext' => null]);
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
    public static function url(User $user): ?string
    {
        $path = self::paths($user->author_picture, $user->author_picture_ext)[1] ?? null;

        return $path === null ? null : PublicStorage::bucketUrl($path) ?? asset('storage/' . $path);
    }

    /**
     * The address of the picture for a mail, which needs an absolute one. Null without a picture.
     */
    public static function mailUrl(User $user): ?string
    {
        $path = self::paths($user->author_picture, $user->author_picture_ext)[1] ?? null;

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
