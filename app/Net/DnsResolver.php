<?php

namespace App\Net;

interface DnsResolver
{
    /**
     * All A and AAAA addresses of the host, or an empty array when it doesn't resolve.
     * @return string[]
     */
    public function resolve(string $host): array;
}
