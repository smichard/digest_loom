<?php

namespace App\Auth;

use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Contracts\Session\Session;
use Throwable;

/**
 * A small OpenID Connect relying party: discovery, authorization code flow with PKCE, state and nonce,
 * and ID token validation against the provider's JWKS.
 *
 * Requests go to the operator-configured issuer, not to user-supplied URLs, so they use Laravel's
 * HTTP client directly instead of SafeHttp (an issuer on the LAN, such as Authelia, must stay reachable).
 */
class OidcClient
{
    protected const int CACHE_SECONDS = 3600;
    protected const int TIMEOUT_SECONDS = 10;
    protected const int LEEWAY_SECONDS = 60;

    public function __construct(
        protected Session $session,
    ) {
    }

    public static function isConfigured(): bool
    {
        $oidc = config('rss_auth.oidc');
        return $oidc['issuer'] !== '' && $oidc['client_id'] !== '' && $oidc['client_secret'] !== '';
    }

    /**
     * The provider URL to send the browser to. State, nonce and PKCE verifier are kept in the session.
     * @throws OidcException
     */
    public function authorizationUrl(string $redirectUri): string
    {
        $state = Str::random(40);
        $nonce = Str::random(40);
        $verifier = Str::random(64);
        $this->session->put('oidc', ['state' => $state, 'nonce' => $nonce, 'verifier' => $verifier, 'redirect_uri' => $redirectUri]);

        $query = http_build_query([
            'response_type' => 'code',
            'client_id' => config('rss_auth.oidc.client_id'),
            'redirect_uri' => $redirectUri,
            'scope' => config('rss_auth.oidc.scopes'),
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => $this->base64Url(hash('sha256', $verifier, true)),
            'code_challenge_method' => 'S256',
        ], '', '&', PHP_QUERY_RFC3986);

        $endpoint = $this->discovery()['authorization_endpoint'];
        return $endpoint . (str_contains($endpoint, '?') ? '&' : '?') . $query;
    }

    /**
     * Exchange the callback's code and return the validated claims, completed from the userinfo endpoint.
     * @param array<string, mixed> $query The callback's query parameters
     * @param string|null $idToken Receives the validated ID token, which sign-out sends back as id_token_hint
     * @return array<string, mixed>
     * @throws OidcException
     */
    public function claimsFromCallback(array $query, ?string &$idToken = null): array
    {
        // Single use: a replayed callback finds no state
        $pending = $this->session->pull('oidc');
        if (!is_array($pending) || !is_string($query['state'] ?? null) || !hash_equals($pending['state'], $query['state'])) {
            throw new OidcException('The sign-in request has expired or is invalid. Please try again.', 'state mismatch');
        }
        if (isset($query['error'])) {
            throw new OidcException('The identity provider did not sign you in.', 'provider error: ' . (string) $query['error']);
        }
        if (!is_string($query['code'] ?? null) || $query['code'] === '') {
            throw new OidcException('The identity provider did not sign you in.', 'no code');
        }

        $discovery = $this->discovery();
        $tokens = $this->send(fn () => Http::asForm()->acceptJson()->timeout(self::TIMEOUT_SECONDS)
            ->withBasicAuth(config('rss_auth.oidc.client_id'), config('rss_auth.oidc.client_secret'))
            ->post($discovery['token_endpoint'], [
                'grant_type' => 'authorization_code',
                'code' => $query['code'],
                'redirect_uri' => $pending['redirect_uri'],
                'code_verifier' => $pending['verifier'],
            ]), 'token request')->json();

        if (!is_string($tokens['id_token'] ?? null)) {
            throw new OidcException('The identity provider did not sign you in.', 'token response without id_token');
        }

        $claims = $this->validateIdToken($tokens['id_token'], $pending['nonce'], $discovery);
        $idToken = $tokens['id_token'];

        // Some providers only put profile, email, its verification and groups into the userinfo response
        $groupsClaim = config('rss_auth.oidc.groups_claim');
        if ((!isset($claims['email'], $claims['email_verified'], $claims[$groupsClaim])) && isset($discovery['userinfo_endpoint'], $tokens['access_token'])) {
            $userinfo = $this->send(fn () => Http::acceptJson()->timeout(self::TIMEOUT_SECONDS)->withToken($tokens['access_token'])
                ->get($discovery['userinfo_endpoint']), 'userinfo request')->json();
            if (is_array($userinfo) && ($userinfo['sub'] ?? null) === $claims['sub']) {
                $claims += $userinfo;
            }
        }

        return $claims;
    }

    /**
     * The provider's RP-initiated logout URL, or null when its discovery document has no end_session_endpoint.
     * Without the ID token (a session restored from a remember cookie) only client_id identifies the application.
     * @throws OidcException
     */
    public function endSessionUrl(?string $idToken, string $returnUri): ?string
    {
        $endpoint = $this->discovery()['end_session_endpoint'] ?? null;
        if (!is_string($endpoint) || $endpoint === '') {
            return null;
        }

        $query = http_build_query(array_filter([
            'id_token_hint' => $idToken,
            'client_id' => config('rss_auth.oidc.client_id'),
            'post_logout_redirect_uri' => $returnUri,
        ]), '', '&', PHP_QUERY_RFC3986);

        return $endpoint . (str_contains($endpoint, '?') ? '&' : '?') . $query;
    }

    /**
     * Signature, expiry, issuer, audience and nonce. Refetches the key set once for an unknown key (rotation).
     * @param array<string, mixed> $discovery
     * @return array<string, mixed>
     */
    protected function validateIdToken(string $idToken, string $nonce, array $discovery): array
    {
        JWT::$leeway = self::LEEWAY_SECONDS;
        try {
            $payload = JWT::decode($idToken, JWK::parseKeySet($this->jwks($discovery['jwks_uri'])));
        } catch (Throwable $first) {
            try {
                $payload = JWT::decode($idToken, JWK::parseKeySet($this->jwks($discovery['jwks_uri'], refresh: true)));
            } catch (Throwable $exception) {
                throw new OidcException('The identity provider did not sign you in.', 'ID token rejected: ' . $exception->getMessage());
            }
        }

        $claims = json_decode(json_encode($payload), true);
        $clientId = config('rss_auth.oidc.client_id');
        $audiences = (array) ($claims['aud'] ?? []);
        $problem = match (true) {
            ($claims['iss'] ?? null) !== $discovery['issuer'] => 'issuer mismatch',
            !in_array($clientId, $audiences, true) => 'audience mismatch',
            count($audiences) > 1 && ($claims['azp'] ?? null) !== $clientId => 'authorized party mismatch',
            !is_string($claims['nonce'] ?? null) || !hash_equals($nonce, $claims['nonce']) => 'nonce mismatch',
            !is_string($claims['sub'] ?? null) || $claims['sub'] === '' => 'no subject',
            default => null,
        };
        if ($problem !== null) {
            throw new OidcException('The identity provider did not sign you in.', "ID token rejected: {$problem}");
        }

        return $claims;
    }

    /**
     * @return array<string, mixed>
     */
    protected function discovery(): array
    {
        $issuer = config('rss_auth.oidc.issuer');
        $discovery = Cache::remember('oidc.discovery.' . sha1($issuer), self::CACHE_SECONDS, fn () => $this->send(
            fn () => Http::acceptJson()->timeout(self::TIMEOUT_SECONDS)->get($issuer . '/.well-known/openid-configuration'),
            'discovery'
        )->json());

        foreach (['issuer', 'authorization_endpoint', 'token_endpoint', 'jwks_uri'] as $key) {
            if (!is_string($discovery[$key] ?? null)) {
                Cache::forget('oidc.discovery.' . sha1($issuer));
                throw new OidcException('Single sign-on is not available right now.', "discovery document without {$key}");
            }
        }
        if (rtrim($discovery['issuer'], '/') !== $issuer) {
            throw new OidcException('Single sign-on is not available right now.', "discovery issuer {$discovery['issuer']} differs from OIDC_ISSUER");
        }

        return $discovery;
    }

    /**
     * @return array<string, mixed>
     */
    protected function jwks(string $uri, bool $refresh = false): array
    {
        $key = 'oidc.jwks.' . sha1($uri);
        if ($refresh) {
            Cache::forget($key);
        }

        return Cache::remember($key, self::CACHE_SECONDS, fn () => $this->send(
            fn () => Http::acceptJson()->timeout(self::TIMEOUT_SECONDS)->get($uri),
            'JWKS request'
        )->json());
    }

    /**
     * @param callable(): Response $send
     */
    protected function send(callable $send, string $what): Response
    {
        try {
            $response = $send();
        } catch (ConnectionException $exception) {
            throw new OidcException('Single sign-on is not available right now.', "{$what} failed: {$exception->getMessage()}");
        }

        if (!$response->successful()) {
            throw new OidcException('The identity provider did not sign you in.', "{$what} returned HTTP {$response->status()}: " . mb_substr($response->body(), 0, 500));
        }

        return $response;
    }

    protected function base64Url(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
