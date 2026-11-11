<?php

namespace App\Digest;

use App\Models\User;
use App\Models\UserFeed;

/**
 * Rules of creating a digest that the Digest menu and the MCP tools share, so the two cannot drift apart.
 */
final class DigestRules
{
    public const string NEEDS_EMAIL = 'Add and confirm an email address in Account to receive digests.';
    public const string NEEDS_PROVIDER = 'Set up an AI provider in AI to include a summary.';
    public const string NAME_TAKEN = 'This name is already used.';
    public const string TAGS_OF_FEEDS = 'Choose tags of your feeds.';

    /**
     * Digests go to the account email, which must be confirmed.
     */
    public static function hasVerifiedEmail(User $user): bool
    {
        return $user->email !== null && $user->email_verified_at !== null;
    }

    /**
     * The distinct tags of the user's feeds, in feed order, without "#".
     * @return string[]
     */
    public static function tagsOf(User $user): array
    {
        return array_values(array_unique($user->feeds()->get()->flatMap(fn (UserFeed $userFeed) => $userFeed->tags)->all()));
    }
}
