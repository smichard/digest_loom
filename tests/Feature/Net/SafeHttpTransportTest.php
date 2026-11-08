<?php

namespace Tests\Feature\Net;

use App\Net\AddressPolicy;
use App\Net\FetchException;
use App\Net\FetchFailure;
use App\Net\SafeHttp;
use Tests\TestCase;

/**
 * SafeHttp against a real local server instead of Http::fake(), so the HTTP handler that actually
 * sends the request has to honour the pinned address, the size limit and the timeout.
 */
final class SafeHttpTransportTest extends TestCase
{
    /** @var resource|null */
    protected static $server = null;
    protected static int $port = 0;

    public static function setUpBeforeClass(): void
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        self::$port = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
        fclose($socket);

        self::$server = proc_open(
            [PHP_BINARY, '-S', '127.0.0.1:' . self::$port, __DIR__ . '/../../Fakes/transport-server.php'],
            [['pipe', 'r'], ['file', '/dev/null', 'w'], ['file', '/dev/null', 'w']],
            $pipes,
            null,
            ['PHP_CLI_SERVER_WORKERS' => '4'],
        );

        for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', self::$port); $i++) {
            usleep(100_000);
        }
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$server) {
            // The server's workers would outlive their parent and keep the test run's output open
            exec('pkill -P ' . proc_get_status(self::$server)['pid']);
            proc_terminate(self::$server);
            proc_close(self::$server);
        }
    }

    /**
     * SafeHttp that may reach the given host on any port, so the test server's port is allowed.
     */
    protected function safeHttp(string $host, string $ip = '127.0.0.1'): SafeHttp
    {
        $this->dns->hosts[$host] = [$ip];
        $this->app->instance(AddressPolicy::class, new AddressPolicy($host));
        return $this->app->make(SafeHttp::class);
    }

    protected function url(string $host, string $path): string
    {
        return "http://{$host}:" . self::$port . $path;
    }

    protected function failure(callable $call): FetchFailure
    {
        try {
            $call();
        } catch (FetchException $exception) {
            return $exception->failure;
        }
        $this->fail('Expected a FetchException');
    }

    public function test_connects_to_the_checked_address_of_a_name_the_system_cannot_resolve(): void
    {
        $response = $this->safeHttp('pinned.invalid')->get($this->url('pinned.invalid', '/ok'), 1000);

        $this->assertEquals('ok', $response->body());
    }

    public function test_does_not_resolve_the_name_again_when_connecting(): void
    {
        // The system resolves localhost to the test server; nothing listens on the checked address (IPv6)
        $http = $this->safeHttp('localhost', '::1');

        $this->assertSame(FetchFailure::ConnectFailed, $this->failure(fn () => $http->get($this->url('localhost', '/ok'), 1000)));
    }

    public function test_oversized_body_is_refused(): void
    {
        $http = $this->safeHttp('pinned.invalid');

        $this->assertSame(FetchFailure::TooLarge, $this->failure(fn () => $http->get($this->url('pinned.invalid', '/big'), 100_000)));
    }

    public function test_oversized_body_is_truncated_on_request(): void
    {
        $response = $this->safeHttp('pinned.invalid')->get($this->url('pinned.invalid', '/big'), 100_000, truncate: true);

        $this->assertEquals(200, $response->status());
        $this->assertEquals(str_repeat('a', 100_000), $response->body());
    }

    public function test_declared_length_above_the_limit_is_refused_without_waiting_for_the_body(): void
    {
        $http = $this->safeHttp('pinned.invalid');
        $start = microtime(true);

        $this->assertSame(FetchFailure::TooLarge, $this->failure(fn () => $http->get($this->url('pinned.invalid', '/declared'), 1000)));
        $this->assertLessThan(3, microtime(true) - $start);
    }

    public function test_timeout_limits_the_whole_transfer(): void
    {
        $http = $this->safeHttp('pinned.invalid');
        $start = microtime(true);

        $this->assertSame(FetchFailure::Timeout, $this->failure(fn () => $http->get($this->url('pinned.invalid', '/slow'), 1000, timeout: 2)));
        $this->assertLessThan(4, microtime(true) - $start);
    }
}
