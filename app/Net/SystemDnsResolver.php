<?php

namespace App\Net;

class SystemDnsResolver implements DnsResolver
{
    public function resolve(string $host): array
    {
        $records = @dns_get_record($host, DNS_A | DNS_AAAA) ?: [];
        $addresses = array_values(array_filter(array_map(fn (array $record) => $record['ip'] ?? $record['ipv6'] ?? null, $records)));

        // dns_get_record() doesn't read /etc/hosts, gethostbynamel() does (IPv4 only)
        return $addresses ?: (gethostbynamel($host) ?: []);
    }
}
