<?php

namespace Tests\Feature;

use Aws\CommandInterface;
use Aws\Result;
use GuzzleHttp\Promise\Create;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class PublicStorageTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The public disk as config/filesystems.php builds it from the given environment.
     * @param array<string, string> $env
     * @return array<string, mixed>
     */
    protected function diskFor(array $env): array
    {
        $names = ['PUBLIC_STORAGE_DISK', 'PUBLIC_STORAGE_BUCKET', 'PUBLIC_STORAGE_KEY', 'PUBLIC_STORAGE_SECRET', 'PUBLIC_STORAGE_ENDPOINT', 'PUBLIC_STORAGE_URL'];
        $saved = [];
        foreach ($names as $name) {
            $saved[$name] = getenv($name);
            putenv($name);
            unset($_ENV[$name], $_SERVER[$name]);
        }
        foreach ($env as $name => $value) {
            putenv("{$name}={$value}");
            $_ENV[$name] = $_SERVER[$name] = $value;
        }

        try {
            return (require config_path('filesystems.php'))['disks']['public'];
        } finally {
            foreach ($names as $name) {
                putenv($name);
                unset($_ENV[$name], $_SERVER[$name]);
                if ($saved[$name] !== false) {
                    putenv("{$name}={$saved[$name]}");
                    $_ENV[$name] = $_SERVER[$name] = $saved[$name];
                }
            }
        }
    }

    public function test_self_hosted_default_is_the_storage_volume(): void
    {
        $disk = $this->diskFor([]);

        $this->assertSame('local', $disk['driver']);
        $this->assertSame(storage_path('app/public'), $disk['root']);
    }

    public function test_cloud_storage_bucket_with_the_default_address(): void
    {
        $disk = $this->diskFor(['PUBLIC_STORAGE_DISK' => 's3', 'PUBLIC_STORAGE_BUCKET' => 'rss-images', 'PUBLIC_STORAGE_KEY' => 'GOOG1EKEY', 'PUBLIC_STORAGE_SECRET' => 'secret']);

        $this->assertSame('s3', $disk['driver']);
        $this->assertSame(['rss-images', 'GOOG1EKEY', 'secret'], [$disk['bucket'], $disk['key'], $disk['secret']]);
        $this->assertSame('https://storage.googleapis.com', $disk['endpoint']);
        $this->assertTrue($disk['use_path_style_endpoint']);
        $this->assertSame('https://storage.googleapis.com/rss-images', $disk['url']);
        // Uniform bucket access refuses per-object ACLs
        $this->assertArrayNotHasKey('visibility', $disk);
    }

    public function test_own_domain_and_endpoint(): void
    {
        $this->assertSame('https://img.example.com', $this->diskFor(['PUBLIC_STORAGE_DISK' => 's3', 'PUBLIC_STORAGE_BUCKET' => 'rss-images', 'PUBLIC_STORAGE_URL' => 'https://img.example.com'])['url']);
        $this->assertSame('http://s3.local:8333/rss-images', $this->diskFor(['PUBLIC_STORAGE_DISK' => 's3', 'PUBLIC_STORAGE_BUCKET' => 'rss-images', 'PUBLIC_STORAGE_ENDPOINT' => 'http://s3.local:8333/'])['url']);
    }

    public function test_bucket_requests_carry_no_acl(): void
    {
        // Cloud Storage refuses object ACLs on buckets with uniform access
        $disk = Storage::build($this->diskFor(['PUBLIC_STORAGE_DISK' => 's3', 'PUBLIC_STORAGE_BUCKET' => 'rss-images', 'PUBLIC_STORAGE_KEY' => 'k', 'PUBLIC_STORAGE_SECRET' => 's']));
        $sent = [];
        $disk->getClient()->getHandlerList()->setHandler(function (CommandInterface $command) use (&$sent) {
            $sent[$command->getName()] = $command->hasParam('ACL');
            return Create::promiseFor(new Result([]));
        });

        $disk->put('thumbs/4/812.jpg', 'image');
        $disk->copy('thumbs/4/812.jpg', 'starred/1-ab.jpg');

        $this->assertArrayHasKey('PutObject', $sent);
        $this->assertArrayHasKey('CopyObject', $sent);
        $this->assertNotContains(true, $sent);
    }

    public function test_pages_link_the_site_storage_by_default(): void
    {
        $this->actingAsUser();

        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('storageUrl', 'storage'));
    }

    public function test_pages_link_the_bucket(): void
    {
        $this->actingAsUser();
        config(['filesystems.disks.public' => $this->diskFor(['PUBLIC_STORAGE_DISK' => 's3', 'PUBLIC_STORAGE_BUCKET' => 'rss-images', 'PUBLIC_STORAGE_KEY' => 'k', 'PUBLIC_STORAGE_SECRET' => 's'])]);

        // The card view shows thumbs/4/812.jpg from https://storage.googleapis.com/rss-images/thumbs/4/812.jpg (util.test.js)
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('storageUrl', 'https://storage.googleapis.com/rss-images'));

        config(['filesystems.disks.public.url' => 'https://img.example.com/']);
        Storage::forgetDisk('public');
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('storageUrl', 'https://img.example.com'));
    }
}
