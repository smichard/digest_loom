<?php

namespace App\Net;

use Illuminate\Support\Facades\Log;

/**
 * Decides which addresses and ports outbound requests may reach: public addresses on ports 80 and 443,
 * plus the private targets listed in FETCH_ALLOWED_HOSTS.
 */
class AddressPolicy
{
    protected const array DEFAULT_PORTS = [80, 443];

    /** @var string[] Host names allowed on any port */
    protected array $hosts = [];

    /** @var array<string, int[]> Host names mapped to their allowed ports */
    protected array $hostPorts = [];

    /** @var array<int, array{string, int}> Packed network address and prefix length */
    protected array $ranges = [];

    public function __construct(string $allowedHosts = '')
    {
        foreach (array_filter(array_map('trim', explode(',', strtolower($allowedHosts)))) as $entry) {
            if (!$this->addEntry($entry)) {
                Log::warning('Ignoring invalid FETCH_ALLOWED_HOSTS entry', ['entry' => $entry]);
            }
        }
    }

    /**
     * Whether the address is globally routable. Mapped and NAT64 addresses are judged by their IPv4 part.
     */
    public function isPublic(string $ip): bool
    {
        $packed = @inet_pton($ip);
        if ($packed === false) {
            return false;
        }

        if (strlen($packed) === 16) {
            // ::ffff:a.b.c.d (IPv4-mapped) and 64:ff9b::a.b.c.d (NAT64) reach the embedded IPv4 address
            if (str_starts_with($packed, str_repeat("\0", 10) . "\xff\xff") || str_starts_with($packed, "\x00\x64\xff\x9b" . str_repeat("\0", 8))) {
                return $this->isPublic(inet_ntop(substr($packed, 12)));
            }
            // FILTER_FLAG_GLOBAL_RANGE lets multicast (ff00::/8) through
            if ($packed === str_repeat("\0", 16) || $packed[0] === "\xff") {
                return false;
            }
        } else {
            // 0.0.0.0/8 explicitly, and multicast (224.0.0.0/4), which FILTER_FLAG_GLOBAL_RANGE lets through
            $first = ord($packed[0]);
            if ($first === 0 || ($first & 0xf0) === 0xe0) {
                return false;
            }
        }

        return filter_var(inet_ntop($packed), FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) !== false;
    }

    /**
     * The canonical address when the host is an IP literal in any notation curl accepts
     * (dotted, decimal, hexadecimal or octal IPv4, bracketed IPv6), otherwise null.
     */
    public function literalAddress(string $host): ?string
    {
        $host = trim($host, '[]');
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return inet_ntop(inet_pton($host));
        }

        // inet_aton() forms: 1 to 4 parts, each decimal, 0x hex or 0 octal; the last part fills the remaining bytes
        $parts = explode('.', strtolower($host));
        if (count($parts) > 4 || !preg_match('/^(0x[0-9a-f]+|[0-9]+)(\.(0x[0-9a-f]+|[0-9]+))*$/', strtolower($host))) {
            return null;
        }

        $values = [];
        foreach ($parts as $part) {
            $values[] = match (true) {
                str_starts_with($part, '0x') => hexdec(substr($part, 2)),
                strlen($part) > 1 && $part[0] === '0' => octdec($part),
                default => (int) $part,
            };
        }

        $last = array_pop($values);
        if ($last >= 256 ** (4 - count($values))) {
            return null;
        }
        $number = $last;
        foreach ($values as $i => $value) {
            if ($value > 255) {
                return null;
            }
            $number += $value * 256 ** (3 - $i);
        }

        return long2ip((int) $number);
    }

    public function isPortAllowed(string $host, int $port): bool
    {
        $host = strtolower($host);
        return in_array($port, self::DEFAULT_PORTS, true)
            || in_array($host, $this->hosts, true)
            || in_array($port, $this->hostPorts[$host] ?? [], true);
    }

    /**
     * Whether a request to the host on the port may connect to the address.
     */
    public function isAddressAllowed(string $host, int $port, string $ip): bool
    {
        $host = strtolower($host);
        if (in_array($host, $this->hosts, true) || in_array($port, $this->hostPorts[$host] ?? [], true)) {
            return true;
        }

        return $this->inAllowedRange($ip) || $this->isPublic($ip);
    }

    protected function inAllowedRange(string $ip): bool
    {
        $packed = @inet_pton($ip);
        if ($packed === false) {
            return false;
        }

        foreach ($this->ranges as [$network, $prefix]) {
            if (strlen($network) === strlen($packed) && $this->prefixMatches($packed, $network, $prefix)) {
                return true;
            }
        }

        return false;
    }

    protected function prefixMatches(string $packed, string $network, int $prefix): bool
    {
        $bytes = intdiv($prefix, 8);
        if (substr($packed, 0, $bytes) !== substr($network, 0, $bytes)) {
            return false;
        }

        $bits = $prefix % 8;
        if ($bits === 0) {
            return true;
        }

        $mask = (0xff << (8 - $bits)) & 0xff;
        return (ord($packed[$bytes]) & $mask) === (ord($network[$bytes]) & $mask);
    }

    protected function addEntry(string $entry): bool
    {
        // CIDR range
        if (preg_match('/^([0-9a-f:.]+)\/(\d{1,3})$/', $entry, $match)) {
            $network = @inet_pton($match[1]);
            $prefix = (int) $match[2];
            if ($network === false || $prefix > strlen($network) * 8) {
                return false;
            }
            $this->ranges[] = [$network, $prefix];
            return true;
        }

        // Single IP
        if (filter_var(trim($entry, '[]'), FILTER_VALIDATE_IP) !== false) {
            $network = inet_pton(trim($entry, '[]'));
            $this->ranges[] = [$network, strlen($network) * 8];
            return true;
        }

        // host:port, including [ipv6]:port
        if (preg_match('/^(\[[0-9a-f:.]+\]|[a-z0-9.-]+):(\d{1,5})$/', $entry, $match) && (int) $match[2] <= 65535) {
            $this->hostPorts[$match[1]][] = (int) $match[2];
            return true;
        }

        // Host name
        if (preg_match('/^[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)*$/', $entry)) {
            $this->hosts[] = $entry;
            return true;
        }

        return false;
    }
}
