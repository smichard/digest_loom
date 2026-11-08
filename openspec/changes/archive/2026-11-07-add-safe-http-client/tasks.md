# Tasks

## 1. Client

- [x] 1.1 Add `config/fetch.php` with `allowed_hosts`, `max_feed_bytes`, `max_page_bytes`, `max_image_bytes` and `max_items`, read from the `FETCH_*` variables with the defaults from the proposal. Add them commented to `.env.example`.
- [x] 1.2 Add `DnsResolver`, `SystemDnsResolver` and the container binding (design decision 6). Add `FakeDnsResolver` under `tests/` and bind it by default in `tests/TestCase.php`.

  Verify: the existing test suite passes unchanged.
- [x] 1.3 Add the address check (decision 2) as a small class, e.g. `App\Net\AddressPolicy`, including allowlist parsing (decision 3).

  Verify: unit tests with one case per range:
  - IPv4: `0.0.0.0/8`, `10/8`, `100.64/10`, `127/8`, `169.254/16`, `172.16/12`, `192.0.0/24`, `192.0.2/24`, `192.168/16`, `198.18/15`, `198.51.100/24`, `203.0.113/24`, `224/4` and `240/4`.
  - IPv6: `::`, `::1`, `fc00::/7`, `fe80::/10`, `ff00::/8`, `::ffff:127.0.0.1`, `::ffff:10.0.0.1` and `64:ff9b::a00:1`.
  - Notation: decimal and hex IPv4 notation.
  - Positive cases: `93.184.216.34` and `2606:2800:220:1::` pass.
  - Allowlist: host, `host:port`, CIDR v4 and v6, an invalid entry ignored and logged.
- [x] 1.4 Add `SafeHttp` with `get()` and `post()`, plus `FetchException` with categories (decisions 1 and 4).

  Verify: tests with `Http::fake()` and `FakeDnsResolver` cover:
  - Every scenario in `outbound-requests`.
  - A spy on the options sent asserts `allow_redirects => false`, the `CURLOPT_RESOLVE` entry with the checked IP, and the timeouts.
  - DNS rebinding: the fake resolver returns a public IP on the first call and `127.0.0.1` afterwards. Exactly one resolve happens per hop, and the pinned IP is the public one.
  - A 50 MB fake body is cut after the limit.

## 2. Use it everywhere

- [x] 2.1 `FeedPostFetcher` uses `SafeHttp::get()` with `max_feed_bytes`, and stores only the category message as the fetch error.

  Verify: `FeedPostFetcherTest`: "Could not resolve host" no longer appears in the stored error, the log still has it, and the existing cases still pass.
- [x] 2.2 `PostThumbnailFetcher` and `FeedFaviconFetcher` use `SafeHttp`. Remove `BLOCKED_IP_PATTERNS`, `isSafeUrl()` and `get()` from `PostThumbnailFetcher`. Pages use `max_page_bytes` and images use `max_image_bytes`.

  Verify: `PostThumbnailFetcherTest` and `FeedFaviconFetcherTest` pass, with an added case for an `og:image` pointing at a private address.
- [x] 2.3 `ShareTextGenerator` sends through `SafeHttp::post()` with a 60 s timeout, a 1 MB limit and `followRedirects: false`, keeping the no-redirect rule from `bind-api-key-to-endpoint`. It maps `NotAllowed` to the message in the `ai-provider` delta.

  Verify: `ShareTextGeneratorTest` covers both `ai-provider` scenarios, plus the existing cases. The `bind-api-key-to-endpoint` redirect test still passes, with a 301 reported as "The AI provider returned an error (301)." and only one request recorded.
- [x] 2.4 Item limit in `RssParser` (decision 5).

  Verify: `RssParserTest` with 300 items returns 200.
- [x] 2.5 Make sure nothing in `app/` still calls `Http::` directly except `SafeHttp`.

  Verify: `grep -rn "Http::" app | grep -v app/Net/SafeHttp.php` returns nothing.

## 3. Documentation

- [x] 3.1 README:
  - A new section "Outbound Requests" covering what is fetched, the public-address rule, `FETCH_ALLOWED_HOSTS` with Ollama and LAN examples, the size and item limits, and the proxy note.
  - Examples of a Kubernetes `NetworkPolicy` and an OpenShift `EgressFirewall` that deny `10.0.0.0/8`, `172.16.0.0/12`, `192.168.0.0/16` and `169.254.169.254/32`.
  - An upgrade note for LAN feeds and a local Ollama.
  - Update the Settings → Social Media text for `OpenAI compatible`.
- [x] 3.2 Run `./vendor/bin/phpunit`, `npm test`, `./vendor/bin/phpstan analyse` and `./vendor/bin/php-cs-fixer fix --dry-run`. All pass.
- [x] 3.3 Manual check in a container: a feed `http://169.254.169.254/` shows "Address not allowed". An allowlisted Ollama works. A public feed redirecting to `http://127.0.0.1/` is refused (use a small redirect service or a local test server on a public test IP).
