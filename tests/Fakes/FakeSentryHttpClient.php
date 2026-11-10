<?php

namespace Tests\Fakes;

use Sentry\HttpClient\HttpClientInterface;
use Sentry\HttpClient\Request;
use Sentry\HttpClient\Response;
use Sentry\Options;

/**
 * Stands in for the error tracker: keeps the events the SDK would have sent, as decoded JSON.
 */
class FakeSentryHttpClient implements HttpClientInterface
{
    /** @var array<int, array<string, mixed>> */
    public array $events = [];

    /** @var string[] The raw request bodies */
    public array $bodies = [];

    /**
     * The events as JSON without the source lines of their stack frames, which show the tests' own code.
     */
    public function eventsJson(): string
    {
        $events = $this->events;
        foreach ($events as &$event) {
            foreach ($event['exception']['values'] ?? [] as $i => $exception) {
                foreach ($exception['stacktrace']['frames'] ?? [] as $j => $frame) {
                    unset($event['exception']['values'][$i]['stacktrace']['frames'][$j]['pre_context'], $event['exception']['values'][$i]['stacktrace']['frames'][$j]['context_line'], $event['exception']['values'][$i]['stacktrace']['frames'][$j]['post_context']);
                }
            }
        }

        return (string) json_encode($events, JSON_UNESCAPED_SLASHES);
    }

    public function sendRequest(Request $request, Options $options): Response
    {
        $body = (string) $request->getStringBody();
        $this->bodies[] = $body;

        // An envelope: its header, then an item header and its payload per line
        $lines = explode("\n", $body);
        for ($i = 1; $i + 1 < count($lines); $i += 2) {
            $item = json_decode($lines[$i], true);
            if (($item['type'] ?? null) === 'event') {
                $this->events[] = json_decode($lines[$i + 1], true);
            }
        }

        return new Response(200, [], '');
    }
}
