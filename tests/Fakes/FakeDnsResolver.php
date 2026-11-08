<?php

namespace Tests\Fakes;

use App\Net\DnsResolver;

/**
 * Resolves hosts from a map instead of DNS. Unknown hosts get a public test address,
 * so tests that fake HTTP responses don't need to care about name resolution.
 */
class FakeDnsResolver implements DnsResolver
{
    public const string DEFAULT_ADDRESS = '93.184.216.34';

    /** @var array<string, int> */
    public array $lookups = [];

    /**
     * @param array<string, string[]|callable(int): string[]> $hosts Addresses per host, or a callable
     *        that gets the lookup count for the host (starting at 1) and returns the addresses
     */
    public function __construct(
        public array $hosts = [],
    ) {
    }

    public function resolve(string $host): array
    {
        $count = $this->lookups[$host] = ($this->lookups[$host] ?? 0) + 1;
        $answer = $this->hosts[$host] ?? [self::DEFAULT_ADDRESS];

        return is_callable($answer) ? $answer($count) : $answer;
    }
}
