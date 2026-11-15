<?php

namespace App\Mcp\Tools;

use App\Billing\Entitlements;
use App\Billing\Plan;
use App\Config\AppSettings;
use App\Digest\DigestRules;
use App\Digest\Digests;
use App\Limits\Quota;
use App\Limits\QuotaExceeded;
use App\Mcp\Failure;
use App\Models\Digest;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('create_digest')]
#[Description('Create an email digest: a regular email of the new posts from the user\'s feeds, sent to their confirmed account email. The new digest is switched on. Needs a plan with digests, a confirmed email address, at most ten digests and unique names. The hour is read in the account time zone (see list_digests). An AI summary needs a plan with AI and a provider set up in Settings → AI, and costs one daily AI generation per digest sent.')]
class CreateDigest extends ReaderTool
{
    public function handle(Request $request, Quota $quota, AppSettings $settings): Response|ResponseFactory
    {
        return $this->attempt(function () use ($request, $quota, $settings) {
            $user = $this->user();
            $quota->ensureFeature($user, 'digest');

            $data = $request->validate([
                'name' => ['required', 'string', 'max:50'],
                'frequency' => ['nullable', 'string', Rule::in(AppSettings::DIGEST_FREQUENCIES)],
                'weekday' => ['nullable', 'integer', 'between:1,7'],
                'hour' => ['required', 'integer', 'between:0,23'],
                'tags' => ['nullable', 'array', 'max:100'],
                'tags.*' => ['string', 'max:100'],
                'ai_summary' => ['nullable', 'boolean'],
            ], [
                'frequency.in' => 'The accepted frequencies are ' . implode(', ', AppSettings::DIGEST_FREQUENCIES) . '.',
                'weekday.between' => 'The weekday is a number from 1 (Monday) to 7 (Sunday).',
                'hour.between' => 'The hour is a number from 0 to 23.',
            ]);

            $name = trim($data['name']);
            $frequency = $data['frequency'] ?? 'daily';
            $tags = array_values(array_unique(array_map(fn (string $tag) => ltrim($tag, '#'), $data['tags'] ?? [])));
            $summary = (bool) ($data['ai_summary'] ?? false);
            if ($name === '') {
                throw ValidationException::withMessages(['name' => 'A name is required.']);
            }
            if ($frequency === 'weekly' && !isset($data['weekday'])) {
                throw ValidationException::withMessages(['weekday' => 'A weekly digest needs a weekday, from 1 (Monday) to 7 (Sunday).']);
            }

            if (!Digests::available()) {
                return Response::error('Digests are not available on this installation.');
            }
            $existing = $user->digests()->pluck('name');
            if ($existing->count() >= Digest::MAX_PER_USER) {
                return Failure::response(Failure::LIMIT_REACHED, 'You can have at most ' . Digest::MAX_PER_USER . ' digests. Delete one with delete_digest first.');
            }
            if (!DigestRules::hasVerifiedEmail($user)) {
                return Response::error(DigestRules::NEEDS_EMAIL);
            }
            if ($existing->contains(fn (string $other) => mb_strtolower($other) === mb_strtolower($name))) {
                throw ValidationException::withMessages(['name' => DigestRules::NAME_TAKEN]);
            }
            $known = DigestRules::tagsOf($user);
            foreach ($tags as $tag) {
                if (!in_array($tag, $known, true)) {
                    throw ValidationException::withMessages(['tags' => "Unknown tag \"{$tag}\". " . ($known === [] ? 'None of your feeds has tags.' : 'Your tags: ' . implode(', ', $known) . '.')]);
                }
            }
            if ($summary) {
                if (!Entitlements::for($user)->has('ai')) {
                    throw new QuotaExceeded(Plan::aiMessage(), 'plan');
                }
                if (!$settings->hasAiProvider()) {
                    throw ValidationException::withMessages(['ai_summary' => DigestRules::NEEDS_PROVIDER]);
                }
            }

            $digest = $user->digests()->create([
                'name' => $name,
                'frequency' => $frequency,
                // Only weekly digests use it
                'weekday' => $frequency === 'weekly' ? $data['weekday'] : 1,
                'hour' => $data['hour'],
                'tags' => $tags,
                'ai_summary' => $summary,
                'enabled' => true,
                'schedule_saved_at' => now(),
            ]);

            return Response::structured(['timezone' => $this->timezone(), 'digest' => ListDigests::present($digest)]);
        });
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->min(1)->max(50)->required()->description('A name that no other digest of the user has, 1 to 50 characters.'),
            'frequency' => $schema->string()->enum(AppSettings::DIGEST_FREQUENCIES)->description('daily, weekdays or weekly. Default daily.'),
            'weekday' => $schema->integer()->min(1)->max(7)->description('For weekly digests: 1 = Monday to 7 = Sunday.'),
            'hour' => $schema->integer()->min(0)->max(23)->required()->description('Hour of the day to send at, 0 to 23, in the account time zone.'),
            'tags' => $schema->array()->items($schema->string())->description('Only the feeds with any of these tags (see list_tags). Without tags the digest lists the feeds shown on the home page.'),
            'ai_summary' => $schema->boolean()->description('Add a short AI-written overview at the top. Default false.'),
        ];
    }
}
