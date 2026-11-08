<?php

namespace App\Net;

use GuzzleHttp\Psr7\Response as PsrResponse;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * The only way the application sends requests to URLs that users control.
 * Every hop is checked against the AddressPolicy, connected to exactly the checked address
 * (so DNS can't change between check and connect), bounded in size and time, and redirects
 * are followed here, one checked hop at a time.
 */
class SafeHttp
{
    public const string USER_AGENT = 'rss/4.5.6';
    protected const int MAX_REDIRECTS = 5;
    protected const int CONNECT_TIMEOUT_SECONDS = 5;
    protected const int DEFAULT_TIMEOUT_SECONDS = 10;
    protected const int CHUNK_BYTES = 65536;
    protected const array REDIRECT_STATUSES = [301, 302, 303, 307, 308];

    public function __construct(
        protected DnsResolver $dns,
        protected AddressPolicy $policy,
    ) {
    }

    /**
     * With truncate, reading stops at the limit and the part read so far is returned instead of failing,
     * for pages where only the head matters.
     * @param array<string, string> $headers
     * @throws FetchException
     */
    public function get(string $url, int $maxBytes, array $headers = [], int $timeout = self::DEFAULT_TIMEOUT_SECONDS, bool $truncate = false): Response
    {
        return $this->send('GET', $url, null, $headers, $maxBytes, $timeout, true, $truncate);
    }

    /**
     * Without followRedirects a 3xx response is returned as it is.
     * @param array<string, mixed> $json
     * @param array<string, string> $headers
     * @throws FetchException
     */
    public function post(string $url, array $json, array $headers = [], int $maxBytes = 1_000_000, int $timeout = self::DEFAULT_TIMEOUT_SECONDS, bool $followRedirects = true): Response
    {
        return $this->send('POST', $url, $json, $headers, $maxBytes, $timeout, $followRedirects);
    }

    /**
     * @param array<string, mixed>|null $json
     * @param array<string, string> $headers
     */
    protected function send(string $method, string $url, ?array $json, array $headers, int $maxBytes, int $timeout, bool $followRedirects, bool $truncate = false): Response
    {
        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
            [$host, $port, $ip] = $this->checkedTarget($url);

            // Pin the connection to the checked address; TLS still verifies the certificate for the host name
            $resolveHost = trim($host, '[]');
            $resolveIp = str_contains($ip, ':') ? "[{$ip}]" : $ip;
            $request = Http::withUserAgent(self::USER_AGENT)
                ->withHeaders($headers)
                ->withOptions([
                    'allow_redirects' => false,
                    'curl' => [CURLOPT_RESOLVE => ["{$resolveHost}:{$port}:{$resolveIp}"]],
                    'stream' => true,
                    'connect_timeout' => self::CONNECT_TIMEOUT_SECONDS,
                    'timeout' => $timeout,
                ]);

            try {
                $response = $method === 'POST' ? $request->post($url, $json ?? []) : $request->get($url);
            } catch (ConnectionException $exception) {
                $failure = preg_match('/cURL error 28|timed out/i', $exception->getMessage()) ? FetchFailure::Timeout : FetchFailure::ConnectFailed;
                throw $this->fail($failure, $url, $ip, $exception->getMessage(), $exception);
            }

            $location = $response->header('Location');
            if (!$followRedirects || !in_array($response->status(), self::REDIRECT_STATUSES, true) || $location === '') {
                return $this->buffered($response, $maxBytes, $url, $ip, $truncate);
            }

            $url = (string) UriResolver::resolve(new Uri($url), new Uri($location));
            if ($response->status() === 303) {
                // As Guzzle does: 303 continues as a GET without a body
                [$method, $json] = ['GET', null];
            }
        }

        throw $this->fail(FetchFailure::TooManyRedirects, $url, '', 'More than ' . self::MAX_REDIRECTS . ' redirects');
    }

    /**
     * Validate the URL and resolve its host to an address that may be connected to.
     * @return array{string, int, string} host, port and checked address
     */
    protected function checkedTarget(string $url): array
    {
        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower($parts['host'] ?? '');
        if (!in_array($scheme, ['http', 'https'], true) || $host === '' || isset($parts['user']) || isset($parts['pass'])) {
            throw $this->fail(FetchFailure::NotAllowed, $url, '', 'Only http(s) URLs with a host and without credentials are fetched');
        }

        $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);
        if (!$this->policy->isPortAllowed($host, $port)) {
            throw $this->fail(FetchFailure::NotAllowed, $url, '', "Port {$port} is not allowed");
        }

        $literal = $this->policy->literalAddress($host);
        $addresses = $literal !== null ? [$literal] : $this->dns->resolve($host);
        if ($addresses === []) {
            throw $this->fail(FetchFailure::ConnectFailed, $url, '', "Could not resolve host {$host}");
        }

        // Every address must pass, or a name with one public and one private answer would get through
        foreach ($addresses as $address) {
            if (!$this->policy->isAddressAllowed($host, $port, $address)) {
                throw $this->fail(FetchFailure::NotAllowed, $url, $address, "Address {$address} is not allowed");
            }
        }

        return [$host, $port, $addresses[0]];
    }

    /**
     * Read the streamed body up to the limit and return a response holding it.
     */
    protected function buffered(Response $response, int $maxBytes, string $url, string $ip, bool $truncate): Response
    {
        $length = $response->header('Content-Length');
        if (!$truncate && $length !== '' && (int) $length > $maxBytes) {
            throw $this->fail(FetchFailure::TooLarge, $url, $ip, "Content-Length {$length} exceeds {$maxBytes} bytes");
        }

        $stream = $response->toPsrResponse()->getBody();
        $body = '';
        while (!$stream->eof()) {
            $body .= $stream->read(self::CHUNK_BYTES);
            if (strlen($body) > $maxBytes) {
                $stream->close();
                if (!$truncate) {
                    throw $this->fail(FetchFailure::TooLarge, $url, $ip, "Body exceeds {$maxBytes} bytes");
                }
                $body = substr($body, 0, $maxBytes);
                break;
            }
        }

        return new Response(new PsrResponse($response->status(), $response->headers(), $body));
    }

    protected function fail(FetchFailure $failure, string $url, string $ip, string $detail, ?\Throwable $previous = null): FetchException
    {
        Log::warning('Outbound request failed', ['url' => $url, 'address' => $ip, 'reason' => $failure->name, 'detail' => $detail]);
        return new FetchException($failure, $detail, $previous);
    }
}
