<?php

namespace App\Auth;

use App\Models\User;

/**
 * Who is an administrator: the local account, an OIDC account whose last OIDC sign-in reported a group of
 * OIDC_ADMIN_GROUPS, and an account whose verified email is in ADMIN_EMAILS. Asked on every request through the
 * "admin" gate; the list is parsed once per process, so a changed ADMIN_EMAILS takes effect on restart.
 */
final class Admins
{
    /** @var string[] Normalized addresses of ADMIN_EMAILS */
    protected array $emails;

    public function __construct(string $emails)
    {
        $this->emails = self::list($emails, EmailAddress::normalize(...));
    }

    public function is(User $user): bool
    {
        if ($user->auth_provider === User::LOCAL || ($user->auth_provider === User::OIDC && $user->oidc_admin)) {
            return true;
        }

        return $user->email !== null && $user->email_verified_at !== null
            && in_array(EmailAddress::normalize($user->email), $this->emails, true);
    }

    /**
     * The normalized addresses of ADMIN_EMAILS, for the console's SQL ranking of administrators.
     * @return string[]
     */
    public function emails(): array
    {
        return $this->emails;
    }

    /**
     * Whether the OIDC groups claim names a group of OIDC_ADMIN_GROUPS.
     * @param string[] $groups
     */
    public static function inAdminGroup(array $groups): bool
    {
        return array_intersect(self::list((string) config('rss_auth.oidc.admin_groups'), trim(...)), $groups) !== [];
    }

    /**
     * @param callable(string): string $normalize
     * @return string[]
     */
    protected static function list(string $value, callable $normalize): array
    {
        return array_values(array_filter(array_map($normalize, explode(',', $value)), fn (string $item) => $item !== ''));
    }
}
