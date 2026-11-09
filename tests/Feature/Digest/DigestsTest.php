<?php

namespace Tests\Feature\Digest;

use App\Digest\Digests;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class DigestsTest extends TestCase
{
    public static function combinations(): array
    {
        return [
            'enabled with mail' => [true, true, true],
            'enabled without mail' => [true, false, false],
            'mail without enabling' => [false, true, false],
            'neither' => [false, false, false],
        ];
    }

    #[DataProvider('combinations')]
    public function test_available_only_when_enabled_and_mail_is_configured(bool $enabled, bool $mail, bool $available): void
    {
        config(['digest.enabled' => $enabled, 'mail.configured' => $mail]);

        $this->assertSame($available, Digests::available());
    }

    public function test_off_by_default(): void
    {
        $this->assertFalse(config('digest.enabled'));
    }
}
