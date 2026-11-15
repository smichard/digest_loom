<?php

namespace App\Mcp\Tools;

use App\Models\Digest;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_digests')]
#[Description('List the user\'s email digests with ID (for delete_digest), name, frequency (daily, weekdays or weekly), weekday (weekly digests only, 1 = Monday to 7 = Sunday), hour, tags, whether an AI summary is included and whether the digest is switched on. Hours are read in the account time zone, which is returned too. Works on every plan.')]
#[IsReadOnly]
class ListDigests extends ReaderTool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $digests = $this->user()->digests()->orderBy('id')->get();

        return Response::structured([
            'timezone' => $this->timezone(),
            'max' => Digest::MAX_PER_USER,
            'digests' => $digests->map(fn (Digest $digest) => self::present($digest))->all(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function present(Digest $digest): array
    {
        return [
            'id' => $digest->id,
            'name' => $digest->name,
            'frequency' => $digest->frequency,
            'weekday' => $digest->frequency === 'weekly' ? $digest->weekday : null,
            'hour' => $digest->hour,
            'tags' => $digest->tags,
            'ai_summary' => $digest->ai_summary,
            'enabled' => $digest->enabled,
        ];
    }
}
