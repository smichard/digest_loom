<?php

namespace Tests\Feature\Net;

use App\Net\AddressPolicy;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class AddressPolicyTest extends TestCase
{
    public static function blockedAddresses(): array
    {
        return [
            'this network 0.0.0.0/8' => ['0.1.2.3'],
            'private 10/8' => ['10.0.0.5'],
            'CGNAT 100.64/10' => ['100.64.0.1'],
            'loopback 127/8' => ['127.0.0.1'],
            'link-local 169.254/16 (metadata)' => ['169.254.169.254'],
            'private 172.16/12' => ['172.20.1.1'],
            'IETF 192.0.0/24' => ['192.0.0.8'],
            'TEST-NET-1 192.0.2/24' => ['192.0.2.1'],
            'private 192.168/16' => ['192.168.1.1'],
            'benchmarking 198.18/15' => ['198.19.0.1'],
            'TEST-NET-2 198.51.100/24' => ['198.51.100.7'],
            'TEST-NET-3 203.0.113/24' => ['203.0.113.9'],
            'multicast 224/4' => ['224.0.0.1'],
            'reserved 240/4' => ['240.0.0.1'],
            'IPv6 unspecified ::' => ['::'],
            'IPv6 loopback ::1' => ['::1'],
            'IPv6 unique local fc00::/7' => ['fd12:3456::1'],
            'IPv6 link-local fe80::/10' => ['fe80::1'],
            'IPv6 multicast ff00::/8' => ['ff02::1'],
            'IPv4-mapped loopback' => ['::ffff:127.0.0.1'],
            'IPv4-mapped private' => ['::ffff:10.0.0.1'],
            'NAT64 private' => ['64:ff9b::a00:1'],
        ];
    }

    #[DataProvider('blockedAddresses')]
    public function test_non_public_addresses_are_blocked(string $ip): void
    {
        $this->assertFalse((new AddressPolicy())->isPublic($ip));
        $this->assertFalse((new AddressPolicy())->isAddressAllowed('example.com', 443, $ip));
    }

    public function test_public_addresses_pass(): void
    {
        $policy = new AddressPolicy();
        $this->assertTrue($policy->isPublic('93.184.216.34'));
        $this->assertTrue($policy->isPublic('2606:2800:220:1::'));
        $this->assertTrue($policy->isPublic('64:ff9b::5db8:d822'), 'NAT64 of a public address');
    }

    public function test_alternative_ipv4_notations_are_normalised(): void
    {
        $policy = new AddressPolicy();
        $this->assertEquals('127.0.0.1', $policy->literalAddress('2130706433'));
        $this->assertEquals('127.0.0.1', $policy->literalAddress('0x7f.1'));
        $this->assertEquals('127.0.0.1', $policy->literalAddress('0177.0.0.1'));
        $this->assertEquals('10.0.0.1', $policy->literalAddress('0x0a000001'));
        $this->assertEquals('::ffff:127.0.0.1', $policy->literalAddress('[::ffff:127.0.0.1]'));
        $this->assertNull($policy->literalAddress('example.com'));
        $this->assertNull($policy->literalAddress('256.1.1.1.1'));
    }

    public function test_host_entry_allows_any_port_and_any_address(): void
    {
        $policy = new AddressPolicy('ollama');
        $this->assertTrue($policy->isPortAllowed('ollama', 11434));
        $this->assertTrue($policy->isAddressAllowed('ollama', 11434, '172.18.0.3'));
        $this->assertFalse($policy->isAddressAllowed('other', 80, '172.18.0.3'));
    }

    public function test_host_port_entry_allows_only_that_port(): void
    {
        $policy = new AddressPolicy('ollama:11434');
        $this->assertTrue($policy->isPortAllowed('ollama', 11434));
        $this->assertTrue($policy->isAddressAllowed('ollama', 11434, '172.18.0.3'));
        $this->assertFalse($policy->isPortAllowed('ollama', 8080));
        $this->assertFalse($policy->isAddressAllowed('ollama', 80, '172.18.0.3'));
    }

    public function test_cidr_entries_allow_addresses_on_default_ports(): void
    {
        $policy = new AddressPolicy('192.168.1.0/24, fd12::/64, 10.0.0.5');
        $this->assertTrue($policy->isAddressAllowed('feeds.lan', 80, '192.168.1.20'));
        $this->assertFalse($policy->isAddressAllowed('feeds.lan', 80, '192.168.2.20'));
        $this->assertTrue($policy->isAddressAllowed('v6.lan', 443, 'fd12::9'));
        $this->assertFalse($policy->isAddressAllowed('v6.lan', 443, 'fd13::9'));
        $this->assertTrue($policy->isAddressAllowed('one.lan', 80, '10.0.0.5'));
        $this->assertFalse($policy->isPortAllowed('feeds.lan', 8080));
    }

    public function test_invalid_entries_are_ignored_and_logged(): void
    {
        Log::spy();

        $policy = new AddressPolicy('not a host, 10.0.0.0/99, ollama:99999, ollama:11434');

        $this->assertTrue($policy->isPortAllowed('ollama', 11434));
        Log::shouldHaveReceived('warning')->times(3);
    }
}
