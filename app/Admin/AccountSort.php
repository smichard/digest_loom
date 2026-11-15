<?php

namespace App\Admin;

use App\Auth\Admins;
use App\Billing\Billing;
use App\Billing\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * The order of the console's account list by one of its columns, from the page's sort and direction parameters.
 * Ties are always broken by users.id ascending, so pages neither overlap nor skip rows, and accounts without an email
 * or without a sign-in come last in both directions. The order follows the value the table shows, so the SQL repeats
 * what Entitlements (the plan), Admins (who is an administrator) and the JS label maps decide; the console tests keep
 * the two sides checked against each other.
 */
final class AccountSort
{
    /** The sortable columns, in the order the table shows them */
    public const array KEYS = ['name', 'email', 'sign_in', 'plan', 'created_at', 'last_login_at', 'last_login_days', 'feeds', 'stars', 'status'];

    /** The direction of a column sorted for the first time */
    public const string DEFAULT_DIRECTION = 'asc';

    /**
     * The sortable column the page asked for, or null for the default order: an unknown column, or the plan without
     * billing, which has no column to show.
     */
    public static function key(?string $sort): ?string
    {
        $sort = trim((string) $sort);
        if (!in_array($sort, self::KEYS, true)) {
            return null;
        }

        return $sort === 'plan' && !Billing::active() ? null : $sort;
    }

    /**
     * The requested direction, "asc" unless descending was asked for.
     */
    public static function direction(?string $direction): string
    {
        return trim((string) $direction) === 'desc' ? 'desc' : self::DEFAULT_DIRECTION;
    }

    /**
     * Order the accounts, newest first when no column is sorted.
     * @param Builder<User> $query
     */
    public static function apply(Builder $query, ?string $key, string $direction): void
    {
        $direction = self::direction($direction);

        match ($key) {
            'name' => self::orderByColumn($query, 'lower(users.name)', $direction),
            'email' => self::orderByEmail($query, $direction),
            'sign_in' => self::orderByColumn($query, 'users.auth_provider', $direction),
            'plan' => self::orderByPlan($query, $direction),
            'created_at' => self::orderByColumn($query, 'users.created_at', $direction),
            'last_login_at', 'last_login_days' => self::orderByLastLogin($query, $direction),
            'feeds' => self::orderByColumn($query, 'feeds_count', $direction),
            'stars' => self::orderByColumn($query, 'starred_posts_count', $direction),
            'status' => self::orderByStatus($query, $direction),
            default => $query->orderByDesc('users.created_at')->orderByDesc('users.id'),
        };
    }

    /**
     * @param Builder<User> $query
     */
    private static function orderByColumn(Builder $query, string $column, string $direction): void
    {
        $query->orderByRaw("{$column} {$direction}")->orderBy('users.id');
    }

    /**
     * Alphabetical, ignoring case, accounts without an email last.
     * @param Builder<User> $query
     */
    private static function orderByEmail(Builder $query, string $direction): void
    {
        $query->orderByRaw('case when users.email is null then 1 else 0 end')
            ->orderByRaw("lower(trim(users.email)) {$direction}")
            ->orderBy('users.id');
    }

    /**
     * Chronological; the days ago column follows its sign-in. Accounts that never signed in come last.
     * @param Builder<User> $query
     */
    private static function orderByLastLogin(Builder $query, string $direction): void
    {
        $query->orderByRaw('case when users.last_login_at is null then 1 else 0 end')
            ->orderByRaw("users.last_login_at {$direction}")
            ->orderBy('users.id');
    }

    /**
     * From free over Pro to Premium, whichever is higher of the complimentary plan and the subscription.
     * @param Builder<User> $query
     */
    private static function orderByPlan(Builder $query, string $direction): void
    {
        // A unique subscription row per account, so the join neither duplicates nor drops a row
        $query->leftJoin('subscriptions', 'subscriptions.user_id', '=', 'users.id')->select('users.*');
        [$sql, $bindings] = self::planOrder();
        $query->orderByRaw("{$sql} {$direction}", $bindings)->orderBy('users.id');
    }

    /**
     * Active, then administrators, then suspended, as the status column shows them.
     * @param Builder<User> $query
     */
    private static function orderByStatus(Builder $query, string $direction): void
    {
        [$sql, $bindings] = self::statusOrder();
        $query->orderByRaw("{$sql} {$direction}", $bindings)->orderBy('users.id');
    }

    /**
     * The rank of the plan the row shows, for the sort's case expression.
     * @return array{0: string, 1: list<mixed>}
     */
    private static function planOrder(): array
    {
        [$entitling, $entitlingBindings] = self::entitling();
        $premiumPrices = array_values(array_filter([Billing::priceId(Plan::PREMIUM, 'monthly'), Billing::priceId(Plan::PREMIUM, 'yearly')]));

        $sql = 'case when users.comp_plan = ? then 2';
        $bindings = [Plan::PREMIUM];
        if ($premiumPrices !== []) {
            $sql .= " when {$entitling} and subscriptions.price_id in (" . self::placeholders(count($premiumPrices)) . ') then 2';
            array_push($bindings, ...$entitlingBindings, ...$premiumPrices);
        }
        // Any paid complimentary plan below Premium, and an entitling subscription of any price: an unconfigured
        // price counts as Pro, as Entitlements treats it
        $sql .= ' when users.comp_plan in (' . self::placeholders(count(Billing::PAID_PLANS)) . ') then 1';
        array_push($bindings, ...Billing::PAID_PLANS);
        $sql .= " when {$entitling} then 1 else 0 end";
        array_push($bindings, ...$entitlingBindings);

        return [$sql, $bindings];
    }

    /**
     * The rank of the status the row shows: suspended wins over admin, as in the JS accountStatus.
     * @return array{0: string, 1: list<mixed>}
     */
    private static function statusOrder(): array
    {
        // The three conditions of Admins::is(), repeated here so the database can rank them
        $emails = app(Admins::class)->emails();
        $sql = 'case when users.suspended_at is not null then 2'
            . ' when users.auth_provider = ? then 1'
            . ' when users.auth_provider = ? and users.oidc_admin = true then 1';
        $bindings = [User::LOCAL, User::OIDC];
        if ($emails !== []) {
            $sql .= ' when users.email is not null and users.email_verified_at is not null and lower(trim(users.email)) in ('
                . self::placeholders(count($emails)) . ') then 1';
            array_push($bindings, ...$emails);
        }

        return [$sql . ' else 0 end', $bindings];
    }

    /**
     * A subscription that still entitles its plan: active, trialing or past due, and not past a scheduled cancel.
     * @return array{0: string, 1: list<mixed>}
     */
    private static function entitling(): array
    {
        $sql = 'subscriptions.status in (' . self::placeholders(count(Subscription::ENTITLING)) . ')'
            . ' and (subscriptions.scheduled_cancel_at is null or subscriptions.scheduled_cancel_at > ?)';

        return [$sql, [...Subscription::ENTITLING, now()->format('Y-m-d H:i:s.u')]];
    }

    /**
     * As many comma-separated placeholders as the values to bind.
     */
    private static function placeholders(int $count): string
    {
        return implode(', ', array_fill(0, $count, '?'));
    }
}
