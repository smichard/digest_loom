<?php

namespace Tests\Unit\Newsletter;

use App\Models\Newsletter;
use App\Models\User;
use App\Newsletter\NewsletterHeaderImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class NewsletterHeaderImageTest extends TestCase
{
    use RefreshDatabase;

    protected Newsletter $newsletter;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->newsletter = User::factory()->create()->newsletter()->create(['name' => 'Running On Clouds', 'introduction' => '']);
    }

    protected function image(int $width, int $height, string $type = 'jpg'): string
    {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, (int) imagecolorallocate($image, 200, 60, 20));
        ob_start();
        match ($type) {
            'png' => imagepng($image),
            'webp' => imagewebp($image),
            'gif' => imagegif($image),
            default => imagejpeg($image),
        };

        return (string) ob_get_clean();
    }

    /**
     * @return list<string>
     */
    protected function files(): array
    {
        return Storage::disk('public')->allFiles('newsletter-headers');
    }

    public function test_a_large_image_is_stored_in_three_widths(): void
    {
        $this->assertNull((new NewsletterHeaderImage())->store($this->newsletter, $this->image(2400, 1200)));

        $newsletter = $this->newsletter->fresh();
        $this->assertSame('jpg', $newsletter->header_image_ext);
        $this->assertSame(1200, $newsletter->header_image_width);
        $this->assertSame(600, $newsletter->header_image_height);
        $this->assertMatchesRegularExpression('#^newsletter-headers/' . $newsletter->public_id . '/[0-9a-f]{16}$#', $newsletter->header_image);
        foreach ([400 => 200, 800 => 400, 1200 => 600] as $width => $height) {
            $size = getimagesizefromstring(Storage::disk('public')->get($newsletter->header_image . '-' . $width . '.jpg'));
            $this->assertSame([$width, $height], [$size[0], $size[1]]);
        }
        $this->assertCount(3, $this->files());
    }

    public function test_a_smaller_image_is_never_enlarged(): void
    {
        $this->assertNull((new NewsletterHeaderImage())->store($this->newsletter, $this->image(900, 300)));

        $newsletter = $this->newsletter->fresh();
        $this->assertSame([800, 267], [$newsletter->header_image_width, $newsletter->header_image_height]);
        $this->assertCount(2, $this->files());

        $this->assertNull((new NewsletterHeaderImage())->store($this->newsletter, $this->image(400, 100, 'png')));
        $this->assertSame('png', $this->newsletter->fresh()->header_image_ext);
        $this->assertCount(1, $this->files());
    }

    public function test_png_and_webp_keep_their_type(): void
    {
        foreach (['png', 'webp'] as $type) {
            $this->assertNull((new NewsletterHeaderImage())->store($this->newsletter, $this->image(800, 400, $type)));
            $this->assertSame($type, $this->newsletter->fresh()->header_image_ext);
            $this->assertCount(2, $this->files());
        }
    }

    public function test_metadata_is_not_kept(): void
    {
        $jpeg = $this->image(800, 400);
        $exif = "Exif\0\0" . 'MM' . str_repeat('SECRET-GPS-POSITION', 10);
        $withExif = substr($jpeg, 0, 2) . "\xFF\xE1" . pack('n', strlen($exif) + 2) . $exif . substr($jpeg, 2);
        $this->assertStringContainsString('SECRET-GPS-POSITION', $withExif);

        $this->assertNull((new NewsletterHeaderImage())->store($this->newsletter, $withExif));

        foreach ($this->files() as $file) {
            $this->assertStringNotContainsString('SECRET-GPS-POSITION', Storage::disk('public')->get($file));
            $this->assertStringNotContainsString('Exif', Storage::disk('public')->get($file));
        }
    }

    public function test_refused_files_change_nothing(): void
    {
        $service = new NewsletterHeaderImage();

        $this->assertNotNull($service->store($this->newsletter, $this->image(399, 200)));
        $this->assertNotNull($service->store($this->newsletter, $this->image(6001, 10)));
        $this->assertNotNull($service->store($this->newsletter, $this->image(800, 400, 'gif')));
        $this->assertNotNull($service->store($this->newsletter, 'This is not a picture, whatever its name says'));
        $this->assertNotNull($service->store($this->newsletter, $this->image(800, 400) . str_repeat('0', 3 * 1024 * 1024)));
        $this->assertNull($this->newsletter->fresh()->header_image);
        $this->assertSame([], $this->files());
    }

    public function test_replacing_and_removing_delete_the_old_files(): void
    {
        $service = new NewsletterHeaderImage();
        $service->store($this->newsletter, $this->image(1200, 600));
        $first = $this->newsletter->header_image;

        $service->store($this->newsletter, $this->image(1200, 600));
        $this->assertNotSame($first, $this->newsletter->header_image);
        $this->assertCount(3, $this->files());
        Storage::disk('public')->assertMissing($first . '-1200.jpg');

        // A refused replacement keeps the current image
        $current = $this->newsletter->header_image;
        $this->assertNotNull($service->store($this->newsletter, 'nope'));
        $this->assertSame($current, $this->newsletter->fresh()->header_image);
        $this->assertCount(3, $this->files());

        $service->remove($this->newsletter);
        $this->assertNull($this->newsletter->fresh()->header_image);
        $this->assertSame([], $this->files());
    }
}
