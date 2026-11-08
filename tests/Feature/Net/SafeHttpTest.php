<?php

namespace Tests\Feature\Net;

use App\Net\AddressPolicy;
use App\Net\FetchException;
use App\Net\FetchFailure;
use App\Net\SafeHttp;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

final class SafeHttpTest extends TestCase
{
    /** @var array<int, array{string, array}> URL and Guzzle options of every request sent */
    protected array $sent = [];

    protected function safeHttp(string $allowedHosts = ''): SafeHttp
    {
        $this->app->instance(AddressPolicy::class, new AddressPolicy($allowedHosts));
        return $this->app->make(SafeHttp::class);
    }

    /**
     * Fake responses by URL prefix and record the options of every request.
     * @param array<string, \GuzzleHttp\Promise\PromiseInterface|callable> $responses
     */
    protected function fake(array $responses): void
    {
        Http::fake(function (Request $request, array $options) use ($responses) {
            $this->sent[] = [$request->url(), $options];
            foreach ($responses as $prefix => $response) {
                if (str_starts_with($request->url(), $prefix)) {
                    return is_callable($response) ? $response($request) : $response;
                }
            }
            return Http::response('not faked', 500);
        });
    }

    protected function assertFails(FetchFailure $failure, callable $call): void
    {
        try {
            $call();
            $this->fail("Expected {$failure->name}");
        } catch (FetchException $exception) {
            $this->assertSame($failure, $exception->failure);
            $this->assertEquals($failure->message(), $exception->getMessage());
        }
    }

    public function test_public_url_is_fetched_with_pinned_address_and_limits(): void
    {
        $this->dns->hosts['example.com'] = ['93.184.216.34', '2606:2800:220:1::'];
        $this->fake(['https://example.com/' => Http::response('<rss/>')]);

        $response = $this->safeHttp()->get('https://example.com/feed.xml', 1000);

        $this->assertEquals('<rss/>', $response->body());
        [, $options] = $this->sent[0];
        $this->assertFalse($options['allow_redirects']);
        $this->assertEquals(['example.com:443:93.184.216.34'], $options['curl'][CURLOPT_RESOLVE]);
        $this->assertEquals(5, $options['connect_timeout']);
        $this->assertEquals(10, $options['timeout']);
        Http::assertSent(fn (Request $request) => $request->header('User-Agent') === ['rss/4.5.6']);
    }

    public function test_metadata_address_is_not_requested(): void
    {
        $this->fake([]);
        $this->assertFails(FetchFailure::NotAllowed, fn () => $this->safeHttp()->get('http://169.254.169.254/latest/meta-data/', 1000));
        $this->assertCount(0, $this->sent);
    }

    public function test_private_address_behind_a_public_name_is_not_requested(): void
    {
        $this->dns->hosts['feeds.example'] = ['10.0.0.5'];
        $this->fake([]);
        $this->assertFails(FetchFailure::NotAllowed, fn () => $this->safeHttp()->get('https://feeds.example/rss', 1000));
        $this->assertCount(0, $this->sent);
    }

    public function test_mixed_public_and_private_answers_are_refused(): void
    {
        $this->dns->hosts['mixed.example'] = ['93.184.216.34', '127.0.0.1'];
        $this->fake([]);
        $this->assertFails(FetchFailure::NotAllowed, fn () => $this->safeHttp()->get('https://mixed.example/', 1000));
        $this->assertCount(0, $this->sent);
    }

    public function test_hidden_loopback_notations_are_not_requested(): void
    {
        $this->fake([]);
        foreach (['http://2130706433/', 'http://0x7f.1/', 'http://[::ffff:127.0.0.1]/'] as $url) {
            $this->assertFails(FetchFailure::NotAllowed, fn () => $this->safeHttp()->get($url, 1000));
        }
        $this->assertCount(0, $this->sent);
    }

    public function test_non_standard_port_credentials_and_schemes_are_refused(): void
    {
        $this->fake([]);
        foreach (['https://example.com:8443/feed.xml', 'https://user:pass@example.com/feed.xml', 'ftp://example.com/feed.xml', 'file:///etc/passwd'] as $url) {
            $this->assertFails(FetchFailure::NotAllowed, fn () => $this->safeHttp()->get($url, 1000));
        }
        $this->assertCount(0, $this->sent);
    }

    public function test_dns_rebinding_connects_to_the_checked_address(): void
    {
        $this->dns->hosts['rebind.example'] = fn (int $lookup) => $lookup === 1 ? ['93.184.216.34'] : ['127.0.0.1'];
        $this->fake(['http://rebind.example/' => Http::response('ok')]);

        $this->safeHttp()->get('http://rebind.example/', 1000);

        $this->assertEquals(1, $this->dns->lookups['rebind.example']);
        $this->assertEquals(['rebind.example:80:93.184.216.34'], $this->sent[0][1]['curl'][CURLOPT_RESOLVE]);
    }

    public function test_redirects_are_checked_and_pinned_hop_by_hop(): void
    {
        $this->dns->hosts['b.example'] = ['8.8.4.4'];
        $this->fake([
            'https://a.example/' => Http::response('', 302, ['Location' => 'https://b.example/final']),
            'https://b.example/' => Http::response('done'),
        ]);

        $this->assertEquals('done', $this->safeHttp()->get('https://a.example/start', 1000)->body());
        $this->assertEquals(['b.example:443:8.8.4.4'], $this->sent[1][1]['curl'][CURLOPT_RESOLVE]);
    }

    public function test_redirect_to_an_internal_address_is_not_followed(): void
    {
        $this->fake(['https://a.example/' => Http::response('', 301, ['Location' => 'http://192.168.1.1/admin'])]);

        $this->assertFails(FetchFailure::NotAllowed, fn () => $this->safeHttp()->get('https://a.example/', 1000));
        $this->assertCount(1, $this->sent);
    }

    public function test_redirect_loop_stops_after_five_redirects(): void
    {
        $this->fake(['https://loop.example/' => Http::response('', 302, ['Location' => '/again'])]);

        $this->assertFails(FetchFailure::TooManyRedirects, fn () => $this->safeHttp()->get('https://loop.example/', 1000));
        $this->assertCount(6, $this->sent);
    }

    public function test_redirect_is_returned_as_is_without_following(): void
    {
        $this->fake(['https://api.example/' => Http::response('', 301, ['Location' => 'https://other.example/'])]);

        $response = $this->safeHttp()->post('https://api.example/v1', ['a' => 1], followRedirects: false);

        $this->assertEquals(301, $response->status());
        $this->assertCount(1, $this->sent);
    }

    public function test_allowlisted_local_endpoint_is_reached_on_its_port(): void
    {
        $this->dns->hosts['ollama'] = ['172.18.0.3'];
        $this->fake(['http://ollama:11434/' => Http::response(['ok' => true])]);

        $response = $this->safeHttp('ollama:11434')->post('http://ollama:11434/v1/chat/completions', ['model' => 'x'], timeout: 60);

        $this->assertTrue($response->json('ok'));
        $this->assertEquals(['ollama:11434:172.18.0.3'], $this->sent[0][1]['curl'][CURLOPT_RESOLVE]);
        $this->assertEquals(60, $this->sent[0][1]['timeout']);
    }

    public function test_allowlisted_lan_range_is_fetched(): void
    {
        $this->dns->hosts['feeds.lan'] = ['192.168.1.20'];
        $this->fake(['http://feeds.lan/' => Http::response('<rss/>')]);

        $this->assertEquals('<rss/>', $this->safeHttp('192.168.1.0/24')->get('http://feeds.lan/rss', 1000)->body());
    }

    public function test_redirect_out_of_the_allowlist_is_not_followed(): void
    {
        $this->dns->hosts['feeds.lan'] = ['192.168.1.20'];
        $this->fake(['http://feeds.lan/' => Http::response('', 302, ['Location' => 'http://10.0.0.9/'])]);

        $this->assertFails(FetchFailure::NotAllowed, fn () => $this->safeHttp('192.168.1.0/24')->get('http://feeds.lan/rss', 1000));
        $this->assertCount(1, $this->sent);
    }

    public function test_oversized_body_is_cut_after_the_limit(): void
    {
        $this->fake(['https://big.example/' => Http::response(str_repeat('a', 50_000_000))]);

        $this->assertFails(FetchFailure::TooLarge, fn () => $this->safeHttp()->get('https://big.example/feed', 5_000_000));
    }

    public function test_content_length_above_the_limit_is_refused_before_reading(): void
    {
        $this->fake(['https://big.example/' => Http::response('small', 200, ['Content-Length' => '9999999'])]);

        $this->assertFails(FetchFailure::TooLarge, fn () => $this->safeHttp()->get('https://big.example/feed', 1000));
    }

    public function test_slow_server_times_out(): void
    {
        $this->fake(['https://slow.example/' => fn () => throw new ConnectionException('cURL error 28: Operation timed out after 10001 milliseconds')]);

        $this->assertFails(FetchFailure::Timeout, fn () => $this->safeHttp()->get('https://slow.example/', 1000));
    }

    public function test_refused_connection_shows_a_category_and_logs_the_detail(): void
    {
        Log::spy();
        $this->dns->hosts['ollama'] = ['172.18.0.3'];
        $this->fake(['http://ollama:11434/' => fn () => throw new ConnectionException('cURL error 7: Failed to connect to ollama port 11434 after 0 ms: Connection refused')]);

        $this->assertFails(FetchFailure::ConnectFailed, fn () => $this->safeHttp('ollama:11434')->get('http://ollama:11434/', 1000));
        Log::shouldHaveReceived('warning')->withArgs(fn ($message, $context) => $context['address'] === '172.18.0.3' && str_contains($context['detail'], 'port 11434'));
    }

    public function test_unresolvable_host_cannot_connect(): void
    {
        $this->dns->hosts['nowhere.example'] = [];
        $this->fake([]);

        $this->assertFails(FetchFailure::ConnectFailed, fn () => $this->safeHttp()->get('https://nowhere.example/', 1000));
    }
}
