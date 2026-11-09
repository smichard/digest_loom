<?php

namespace App\Share;

use App\Config\AppSettings;
use App\Models\SharedPost;
use App\Net\FetchException;
use App\Net\FetchFailure;
use App\Net\SafeHttp;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Log;

/**
 * Asks the configured AI provider for a post about a shared post, written for one network.
 * Anthropic gets its messages API, every other provider the OpenAI chat completions API.
 * The provider, key and the network's prompt are the settings of the user who owns the share list entry.
 */
class ShareTextGenerator
{
    protected const int TIMEOUT_SECONDS = 60;
    protected const int MAX_RESPONSE_BYTES = 1_000_000;
    protected const int MAX_TOKENS = 1024;

    public function __construct(
        protected SafeHttp $http,
    ) {
    }

    /**
     * @throws ShareTextException
     */
    public function generate(SharedPost $post, Network $network): string
    {
        $settings = new AppSettings($post->user);
        $provider = $settings->aiProvider();
        $endpoint = rtrim($settings->aiEndpoint(), '/');
        $model = $settings->aiModel();
        $key = $settings->aiApiKey();

        if ($key === '' && $settings->hasUnreadableAiApiKey()) {
            throw new ShareTextException("Your saved API key can't be read any more. Enter it again in Settings → Social Media.");
        }

        // A local OpenAI compatible server may not need a key, the hosted providers always do
        if ($endpoint === '' || $model === '' || ($key === '' && $provider !== 'openai_compatible')) {
            throw new ShareTextException('Set up an AI provider in Settings → Social Media.');
        }

        $systemPrompt = $settings->aiSystemPrompt($network);
        $text = $provider === 'anthropic'
            ? $this->anthropic($endpoint, $model, $key, $systemPrompt, $post)
            : $this->openAi($endpoint, $model, $key, $systemPrompt, $post);

        $text = trim($text);
        if ($text === '') {
            throw new ShareTextException('The AI provider returned no text.');
        }

        return $text;
    }

    protected function openAi(string $endpoint, string $model, string $key, string $systemPrompt, SharedPost $post): string
    {
        $headers = $key !== '' ? ['Authorization' => "Bearer {$key}"] : [];

        $response = $this->send($endpoint . '/chat/completions', [
            'model' => $model,
            'messages' => [
                ['role' => 'system', 'content' => $systemPrompt],
                ['role' => 'user', 'content' => $this->userMessage($post)],
            ],
        ], $headers, $key);

        return (string) $response->json('choices.0.message.content', '');
    }

    protected function anthropic(string $endpoint, string $model, string $key, string $systemPrompt, SharedPost $post): string
    {
        $response = $this->send($endpoint . '/messages', [
            'model' => $model,
            'max_tokens' => self::MAX_TOKENS,
            'system' => $systemPrompt,
            'messages' => [
                ['role' => 'user', 'content' => $this->userMessage($post)],
            ],
        ], ['x-api-key' => $key, 'anthropic-version' => '2023-06-01'], $key);

        $parts = array_filter((array) $response->json('content', []), fn ($part) => is_array($part) && ($part['type'] ?? '') === 'text');

        return implode("\n", array_map(fn (array $part) => (string) ($part['text'] ?? ''), $parts));
    }

    /**
     * Send the request and turn failures into short messages. The response body goes to the log only, without the key.
     * No redirects: an endpoint must not be able to forward the API key headers to another host.
     * @param array<string, mixed> $json
     * @param array<string, string> $headers
     */
    protected function send(string $url, array $json, array $headers, string $key): Response
    {
        try {
            $response = $this->http->post($url, $json, ['Accept' => 'application/json', ...$headers], self::MAX_RESPONSE_BYTES, self::TIMEOUT_SECONDS, followRedirects: false);
        } catch (FetchException $exception) {
            throw new ShareTextException(match ($exception->failure) {
                FetchFailure::NotAllowed => "The AI endpoint's address is not allowed. Add it to FETCH_ALLOWED_HOSTS to use a local server.",
                FetchFailure::TooLarge => 'The AI provider returned an error (response too large).',
                default => 'The AI provider could not be reached.',
            });
        }

        if ($response->successful()) {
            return $response;
        }

        // A misbehaving server could echo the key back, so it is removed before the body is cut and logged
        $body = $key !== '' ? str_replace($key, '[redacted]', $response->body()) : $response->body();
        Log::warning('AI provider request failed', ['status' => $response->status(), 'body' => mb_substr($body, 0, 2000)]);

        throw new ShareTextException(match (true) {
            in_array($response->status(), [401, 403], true) => "The AI provider rejected the API key ({$response->status()}).",
            $response->status() === 404 => 'The AI provider does not know this endpoint or model (404).',
            $response->status() === 429 => 'The AI provider is rate limiting requests (429). Try again later.',
            default => "The AI provider returned an error ({$response->status()}).",
        });
    }

    protected function userMessage(SharedPost $post): string
    {
        return implode("\n", [
            'Article title: ' . $post->title,
            'Article source: ' . ($post->feed['name'] ?? ''),
            'Article content or summary: ' . $post->description,
            'Article URL: ' . $post->url,
        ]);
    }
}
