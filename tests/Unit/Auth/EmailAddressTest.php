<?php

namespace Tests\Unit\Auth;

use App\Auth\EmailAddress;
use PHPUnit\Framework\TestCase;

final class EmailAddressTest extends TestCase
{
    public function test_trimmed_and_lower_cased_only(): void
    {
        $this->assertEquals('dana@example.org', EmailAddress::normalize('  Dana@Example.ORG '));
        $this->assertEquals('first.last+tag@gmail.com', EmailAddress::normalize('First.Last+Tag@Gmail.com'));
        $this->assertEquals('jürgen@exämple.de', EmailAddress::normalize('JÜRGEN@EXÄMPLE.DE'));
    }
}
