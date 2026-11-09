<?php

namespace Tests\Feature\Mail;

use Symfony\Component\Process\Process;
use Tests\TestCase;

final class MailConfiguredTest extends TestCase
{
    /**
     * Build the config cache in a separate process with the given environment, as the image does at start.
     * Empty values count as unset and win over a local .env.
     * @param array<string, string> $env
     */
    protected function configuredAfterConfigCache(array $env): bool
    {
        $cache = sys_get_temp_dir() . '/rss-config-cache-' . bin2hex(random_bytes(6)) . '.php';
        $env += ['MAIL_MAILER' => '', 'MAIL_FROM_ADDRESS' => '', 'APP_URL' => ''];

        try {
            (new Process([PHP_BINARY, 'artisan', 'config:cache'], base_path(), $env + ['APP_CONFIG_CACHE' => $cache]))->mustRun();
            return (require $cache)['mail']['configured'];
        } finally {
            @unlink($cache);
        }
    }

    public function test_off_in_tests_without_a_sender(): void
    {
        $this->assertFalse(config('mail.configured'));
    }

    public function test_needs_mailer_sender_and_app_url_also_after_config_cache(): void
    {
        $this->assertFalse($this->configuredAfterConfigCache([]));
        $this->assertFalse($this->configuredAfterConfigCache(['MAIL_MAILER' => 'smtp', 'APP_URL' => 'https://digest.example']));
        $this->assertFalse($this->configuredAfterConfigCache(['MAIL_FROM_ADDRESS' => 'hello@digest.example', 'APP_URL' => 'https://digest.example']));
        $this->assertFalse($this->configuredAfterConfigCache(['MAIL_MAILER' => 'smtp', 'MAIL_FROM_ADDRESS' => 'hello@digest.example']));
        $this->assertTrue($this->configuredAfterConfigCache(['MAIL_MAILER' => 'smtp', 'MAIL_FROM_ADDRESS' => 'hello@digest.example', 'APP_URL' => 'https://digest.example']));
    }
}
