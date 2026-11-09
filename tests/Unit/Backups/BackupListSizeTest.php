<?php

namespace Tests\Unit\Backups;

use App\Console\Commands\BackupListCommand;
use PHPUnit\Framework\TestCase;

final class BackupListSizeTest extends TestCase
{
    public function test_sizes_without_intl(): void
    {
        $this->assertEquals('0 B', BackupListCommand::size(0));
        $this->assertEquals('1023 B', BackupListCommand::size(1023));
        $this->assertEquals('4.6 KB', BackupListCommand::size(4679));
        $this->assertEquals('1.5 MB', BackupListCommand::size(1572864));
        $this->assertEquals('2.0 GB', BackupListCommand::size(2 * 1024 ** 3));
    }
}
