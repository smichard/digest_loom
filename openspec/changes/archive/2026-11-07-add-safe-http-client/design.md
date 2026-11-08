# Design

## Context

- **`FeedPostFetcher::fetchForFeed()`:**
  - Calls `Http::timeout(10)->withUserAgent('rss/4.5.6')->get($feed->url)`.
  - Passes `ConnectionException::getMessage()` or `HTTP <status>` as the failure reason, which `RefreshFeedJob` stores in `feeds.last_fetch_error`. The sidebar shows it on hover.
  - Hands the full body to `RssParser::parseRssDataToPosts()`.
- **`PostThumbnailFetcher`:**
  - Has `BLOCKED_IP_PATTERNS` (string prefixes) and `isSafeUrl()` (`gethostbyname()`, IPv4 only).
  - `get()` follows up to 5 redirects with an `on_redirect` check, which runs the same `isSafeUrl()` but doesn't pin the address.
  - `downloadImageFromUrl()` checks the size after downloading.
  - `getThumbLinkFromUrl()` downloads the full page and then cuts it to 1 MB.
- **`FeedFaviconFetcher`:** uses `PostThumbnailFetcher::isSafeUrl()`, `get()` and `downloadImageFromUrl()`.
- **`ShareTextGenerator::request()`:** `Http::acceptJson()->asJson()->timeout(60)`. After `bind-api-key-to-endpoint` it also calls `withoutRedirecting()`.
- **`RssParser`:** `iterator_to_array()` over all `item`/`entry` elements, with no limit.
- **Tests:** `FeedPostFetcherTest`, `PostThumbnailFetcherTest`, `FeedFaviconFetcherTest` and `ShareTextGeneratorTest` use `Http::fake()`, which never resolves DNS.

## Goals / Non-Goals

**Goals:**
- No server-side request reaches a non-public address unless an operator allowlists it.
- The check can't be bypassed through DNS rebinding, redirects, IPv6 or alternative IP notations.
- Response sizes and item counts are bounded before they reach memory or the database.
- Users learn that a fetch failed and roughly why, but not details about the internal network.

**Non-Goals:**
- Polite fetching (conditional requests, backoff, per-host limits).
- Replacing a network-level egress policy. This is the application layer of a two-layer defence.

## Decisions

### 1. `SafeHttp` wraps Laravel's `Http`, it doesn't replace it

```php
$response = $safeHttp->get($url, maxBytes: config('fetch.max_feed_bytes'));
$response = $safeHttp->post($url, $json, headers: [...], maxBytes: 1_000_000, timeout: 60, followRedirects: false);
```

`followRedirects` defaults to `true`. With `false`, a 3xx response is returned as is (no hop is followed), which `ShareTextGenerator` needs to keep the no-redirect rule from `bind-api-key-to-endpoint`.

Each call:
1. **Validate the URL:** scheme `http`/`https`, a host, no user info (`user:pass@`), and port 80 or 443 unless allowlisted (decision 3).
2. **Resolve the host** through `DnsResolver::resolve(string $host): array`, which returns all A and AAAA addresses. A literal IP host is used as is, after normalising it with `inet_pton`/`inet_ntop` so that `0x7f.1`, `2130706433` or `[::ffff:127.0.0.1]` can't hide a loopback address. An empty result counts as "Could not connect".
3. **Check every address** (decision 2). If any address is not allowed, the request is refused. Checking only the first address would let a name with mixed answers through.
4. **Send the request** with `Http::withOptions(['allow_redirects' => false, 'curl' => [CURLOPT_RESOLVE => ["$host:$port:$ip"]], 'stream' => true, 'connect_timeout' => 5, 'timeout' => $timeout])`. TLS still verifies the certificate against the host name, because only resolution is pinned.
5. **Read the body** from the stream in 64 KB chunks. Stop and throw `FetchException(TooLarge)` once `maxBytes` is exceeded. A `Content-Length` above the limit is refused before reading.
6. **Handle redirects:** on a 301, 302, 303, 307 or 308, resolve `Location` against the current URL and repeat from step 1, at most 5 times. 303 changes POST to GET as Guzzle does. Otherwise the response is returned as a buffered response with the read body.

`SafeHttp` is the only place that sets the `User-Agent` (`rss/<version>`), replacing the duplicated `'rss/4.5.6'` strings.

*Implementation note:* `get()` also takes `truncate: true`, used for article and site pages. Reading still stops at the limit, but the part read so far is returned instead of failing with `TooLarge`, because only the page head (`og:image`, icon links) matters. This keeps thumbnails for pages larger than 1 MB, which the old code also handled by cutting the body. Feeds and images still fail when too large.

### 2. Public address check

An address is allowed when `filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE)` accepts it. That rejects the non-global ranges of RFC 6890: private, loopback, link-local (including `169.254.169.254`), CGNAT `100.64.0.0/10`, documentation, benchmarking, multicast, reserved, `fc00::/7`, `fe80::/10` and so on.

Two additional rules:
- **IPv4-mapped IPv6** (`::ffff:a.b.c.d`) and **NAT64** (`64:ff9b::/96`) addresses are converted to their IPv4 part and checked as IPv4.
- **`0.0.0.0/8` and `::`** are rejected explicitly, so this doesn't depend on the PHP version's interpretation.
- **Multicast** (`224.0.0.0/4`, `ff00::/8`) is rejected explicitly: PHP 8.5's `FILTER_FLAG_GLOBAL_RANGE` accepts both (found while implementing).

Each range gets its own test case (tasks), so a PHP update that changes `FILTER_FLAG_GLOBAL_RANGE` shows up as a failing test.

**Rejected alternative: extend `BLOCKED_IP_PATTERNS`.** String prefixes miss IPv6 notations and ranges that don't align to octets (`100.64.0.0/10`, `172.16.0.0/12` needed 16 entries), and they say nothing about addresses nobody thought of.

### 3. `FETCH_ALLOWED_HOSTS`

Comma-separated entries of three kinds:
- **Host name** (`ollama`, `feeds.lan`): matches the URL's host case-insensitively. Any port is allowed, and the resolved addresses skip the public check.
- **`host:port`** (`ollama:11434`): as above, but only for that port.
- **CIDR range or single IP** (`192.168.1.0/24`, `10.0.0.5`, `fd12::/64`): resolved addresses inside the range skip the public check. Ports 80 and 443 only, unless the same entry also appears as `host:port`.

The allowlist is read from config, so `config:cache` at container start picks it up. Entries are parsed once per process and invalid entries are logged and ignored.

Allowlisted requests are still pinned to the checked address and follow the redirect, size and time rules. A redirect from an allowlisted host to a non-allowlisted private address is refused.

### 4. Error categories

`FetchException` carries one of these categories:

| Category | Message shown |
|---|---|
| `NotAllowed` | Address not allowed |
| `ConnectFailed` | Could not connect |
| `Timeout` | Timed out |
| `TooLarge` | Response too large |
| `TooManyRedirects` | Too many redirects |
| `HttpStatus` | HTTP `<status>` |

`FeedPostFetcher::failure()` stores only the message, plus "Invalid feed content" for parser errors as today. The full exception message, URL and resolved IP are logged with `Log::warning`, as the current `failure()` does.

`ShareTextGenerator::send()` maps `NotAllowed` to "The AI endpoint's address is not allowed. Add it to FETCH_ALLOWED_HOSTS to use a local server." Other categories map to its existing messages.

### 5. Item limit

`RssParser::parseRssDataToPosts()` takes the first `config('fetch.max_items')` items (default 200) after collecting them. Feeds list newest first by convention, and this keeps memory and inserts bounded for feeds that ship thousands of entries.

### 6. Testing without DNS

`DnsResolver` is bound in the container. `SystemDnsResolver` uses `dns_get_record($host, DNS_A | DNS_AAAA)`, with a `gethostbynamel()` fallback for hosts from `/etc/hosts`. Tests bind a `FakeDnsResolver` with a map (`example.com => ['93.184.216.34']`). `tests/TestCase.php` binds it with a default that resolves every host to a public test address, so the existing `Http::fake()` tests keep passing unchanged. `CURLOPT_RESOLVE` is ignored by `Http::fake()`, so tests assert the pinning through a spy on the options passed (tasks).

## Risks / Trade-offs

- **Self-hosters lose LAN feeds and local Ollama until they allowlist them.** That is deliberate (secure default). The README upgrade note and the "Address not allowed" message point to `FETCH_ALLOWED_HOSTS`.
- **Hosts with mixed public and private answers are refused.** That is rare for real sites and the safe choice.
- **`HTTP_PROXY`:** when a proxy is configured, `CURLOPT_RESOLVE` doesn't decide the final connection and the proxy must enforce the rules. Documented, not enforced.
- **Streaming reads** make every response a little slower to consume. Negligible next to network time.
