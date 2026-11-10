<?php

namespace App\Monitoring\Health;

interface HealthCheck
{
    /**
     * The results by check name; a check may report several (an empty array: not applicable here).
     * @return array<string, CheckResult>
     */
    public function run(): array;
}
