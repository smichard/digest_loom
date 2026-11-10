<?php

namespace App\Net;

use App\Version;
use GuzzleHttp\Handler\CurlHandler;
use GuzzleHttp\Psr7\FnStream;
use GuzzleHttp\Psr7\Response as PsrResponse;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use OverflowException;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;

/**
 * The only way the application sends requests to URLs that users control.
 * Every hop is checked against the AddressPolicy, connected to exactly the checked address
 * (so DNS can't change between check and connect), bounded in size and time, and redirects
 * are followed here, one checked hop at a time.
 */
class SafeHttp
{
    public const string USER_AGENT = 'rss/' . Version::NUMBER;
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
            $head = null;
            $body = Utils::streamFor(Utils::tryFopen('php://temp', 'w+'));
            $request = Http::withUserAgent(self::USER_AGENT)
                ->withHeaders($headers)
                ->withOptions([
                    'allow_redirects' => false,
                    'curl' => [CURLOPT_RESOLVE => ["{$resolveHost}:{$port}:{$resolveIp}"]],
                    'connect_timeout' => self::CONNECT_TIMEOUT_SECONDS,
                    'timeout' => $timeout,
                ])
                ->setHandler($this->transport($maxBytes, $truncate, $body, $head));

            try {
                $response = $method === 'POST' ? $request->post($url, $json ?? []) : $request->get($url);
            } catch (ConnectionException $exception) {
                if ($head !== null && $this->cutOff($head, $body, $maxBytes, $truncate)) {
                    // Stopped at the limit: buffered() refuses or truncates it like any oversized response
                    $body->rewind();
                    $response = new Response($head->withBody($body));
                } else {
                    $failure = preg_match('/cURL error 28|timed out/i', $exception->getMessage()) ? FetchFailure::Timeout : FetchFailure::ConnectFailed;
                    throw $this->fail($failure, $url, $ip, $exception->getMessage(), $exception);
                }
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
     * Send through curl, the only Guzzle handler that honours CURLOPT_RESOLVE; Guzzle's default sends streamed
     * requests through PHP streams, which resolve the name again. The body goes to the sink, which takes at most
     * one byte over the limit, so curl stops a larger body instead of downloading it. A declared length over the
     * limit stops the transfer after the headers, unless the response is to be truncated.
     */
    protected function transport(int $maxBytes, bool $truncate, StreamInterface $body, ?ResponseInterface &$head): callable
    {
        return function (RequestInterface $request, array $options) use ($maxBytes, $truncate, $body, &$head) {
            $sink = FnStream::decorate($body, [
                // Accepting less than offered makes curl abort the transfer
                'write' => fn (string $data): int => $body->write(substr($data, 0, max(0, $maxBytes + 1 - (int) $body->getSize()))),
            ]);

            return (new CurlHandler())($request, [
                ...$options,
                'sink' => $sink,
                'on_headers' => function (ResponseInterface $response) use ($maxBytes, $truncate, $body, &$head) {
                    $head = $response;
                    if ($this->cutOff($response, $body, $maxBytes, $truncate)) {
                        throw new OverflowException('Content-Length exceeds the limit');
                    }
                },
            ]);
        };
    }

    /**
     * Whether the transfer was stopped because the response is over the limit.
     */
    protected function cutOff(ResponseInterface $head, StreamInterface $body, int $maxBytes, bool $truncate): bool
    {
        return $body->getSize() > $maxBytes || (!$truncate && (int) $head->getHeaderLine('Content-Length') > $maxBytes);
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
