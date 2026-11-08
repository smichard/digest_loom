# Proposal

## Why

The application fetches URLs that users control: feed URLs, the article pages behind posts (for Open Graph images), images, favicon origins (`site=`), and the `OpenAI compatible` AI endpoint. Only part of this is guarded today:

- `FeedPostFetcher::fetchForFeed()` calls `Http::get($feed->url)` with no address check, follows redirects, and reads the whole body without a size limit. A feed URL like `http://169.254.169.254/latest/meta-data/` or `http://10.0.0.5:6379/` is fetched from inside the network.
- The fetch error shown next to a failing feed is the raw connection message (e.g. "Failed to connect to 10.0.0.5 port 22: Connection refused"). This turns the feed list into a port scanner.
- `PostThumbnailFetcher::isSafeUrl()` checks a hostname with `gethostbyname()`, and Guzzle then resolves it again when connecting. A DNS name that answers with a public address first and a private one second (DNS rebinding) gets past the check. `gethostbyname()` only returns IPv4. The check is a list of blocked prefixes, which is easy to get wrong.
- Images and pages are downloaded in full before the 1 MB limit is checked.
- `ShareTextGenerator` POSTs to whatever `OpenAI compatible` endpoint is saved.

With several users (`add-per-user-data`), and certainly in a hosted service, every user can make the server send requests into its own network.

## What Changes

- **One safe HTTP client for all outbound requests:** `App\Net\SafeHttp` is used by `FeedPostFetcher`, `PostThumbnailFetcher`, `FeedFaviconFetcher` and `ShareTextGenerator`. It does the following:
  - Allows only `http` and `https`, on ports 80 and 443.
  - Resolves the host once (A and AAAA records) and allows the request only if every address is a public address.
  - Connects to exactly the checked address (`CURLOPT_RESOLVE`), so the DNS answer can't change between check and connect.
  - Follows up to 5 redirects itself, checking and pinning every hop.
  - Stops reading once a size limit is reached. The defaults are feeds 5 MB, pages 1 MB and images 1 MB.
  - Uses a connect timeout of 5 s and a total timeout of 10 s.
- **Allowlist for private targets:** `FETCH_ALLOWED_HOSTS` (comma-separated host names, `host:port` entries or CIDR ranges) lets self-hosters reach internal feeds or a local Ollama, e.g. `FETCH_ALLOWED_HOSTS=ollama:11434,192.168.1.0/24`. Allowlisted entries may also use other ports.
- **Generic fetch errors:** users see short categories ("Address not allowed", "Could not connect", "Timed out", "HTTP 404", "Response too large", "Invalid feed content"). The detailed reason goes to the log only.
- **Item limit per fetch:** at most `FETCH_MAX_ITEMS` (default 200) items are taken from one feed response.
- **README:** a section on outbound requests, `FETCH_ALLOWED_HOSTS`, and the recommendation to add a network egress policy (Kubernetes NetworkPolicy, OpenShift EgressFirewall) that blocks private ranges and the metadata address as a second layer.

## Capabilities

### New Capabilities
- `outbound-requests`: the rules every server-side request follows: allowed schemes, ports and addresses, the allowlist, DNS pinning, redirects, size and time limits, item limit and error messages.

### Modified Capabilities
- `ai-provider`: requests to the AI provider go through the safe client. An `OpenAI compatible` endpoint on a private address needs an allowlist entry.

## Out of Scope

- Polite fetching: conditional requests (`ETag`, `If-Modified-Since`), `Retry-After`, backoff and per-host rate limits. That is worth its own change.
- An egress proxy (e.g. Smokescreen). If `HTTP_PROXY`/`HTTPS_PROXY` is set, the proxy decides where requests go and must enforce the same rules. The README says so.

## Impact

- **New:** `app/Net/SafeHttp.php`, `app/Net/DnsResolver.php` (interface plus a system implementation, replaceable in tests), `app/Net/FetchException.php` (with the error category), and the config entries `fetch.allowed_hosts`, `fetch.max_feed_bytes`, `fetch.max_page_bytes`, `fetch.max_image_bytes` and `fetch.max_items`.
- **Changed:** `FeedPostFetcher`, `PostThumbnailFetcher` (the `BLOCKED_IP_PATTERNS`, `isSafeUrl()` and `get()` code is removed), `FeedFaviconFetcher`, `ShareTextGenerator` and `RssParser` (item limit).
- **Tests:** existing `Http::fake()` tests keep working with a fake `DnsResolver` that maps test hosts to public addresses. New tests cover each blocked range, the allowlist, redirects, size limits and error categories.
- **BREAKING for self-hosters:** feeds on private addresses (e.g. a LAN service) and a local Ollama stop working until they are added to `FETCH_ALLOWED_HOSTS`. The README upgrade note says so.
- **No new dependencies.** `CURLOPT_RESOLVE` is passed through Guzzle's `curl` option, and the address check uses PHP's `FILTER_FLAG_GLOBAL_RANGE` (PHP 8.2 and later).
