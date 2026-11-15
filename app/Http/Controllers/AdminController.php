<?php

namespace App\Http\Controllers;

use App\Admin\AccountSort;
use App\Auth\AccountDeleter;
use App\Auth\OidcClient;
use App\Backups\Backups;
use App\Billing\Billing;
use App\Billing\BillingException;
use App\Billing\Entitlements;
use App\Models\AdminAuditEntry;
use App\Models\SignInCleanup;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The admin console's actions on other accounts. Each writes its audit entry in the same transaction. Only account
 * metadata and counts leave this controller, never the content of feeds, stars, share lists or settings.
 */
class AdminController extends Controller
{
    public const string NOT_YOURSELF = "You can't suspend or delete your own account here.";
    public const string NOT_YOURSELF_CHANGE = "You can't change your own account here.";

    public const int PER_PAGE = 50;

    /**
     * The Accounts tab: newest first unless another column is sorted, searchable by name or email.
     */
    public function index(Request $request): Response
    {
        /** @var User $admin */
        $admin = $request->user();
        $search = trim((string) $request->query('q'));
        $requestedSort = $request->query('sort');
        $requestedDirection = $request->query('direction');
        $sort = AccountSort::key(is_string($requestedSort) ? $requestedSort : null);
        $direction = AccountSort::direction(is_string($requestedDirection) ? $requestedDirection : null);
        $accounts = User::query()
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->tap(fn (Builder $query) => AccountSort::apply($query, $sort, $direction))
            ->withCount(['feeds', 'starredPosts'])
            ->paginate(self::PER_PAGE);

        return $this->render('accounts', [
            'search' => $search,
            // The sorted column and its direction, null for the default order; the headers read both back
            'sort' => $sort,
            'direction' => $sort === null ? null : $direction,
            'accounts' => [
                'data' => $accounts->getCollection()->map(fn (User $user) => self::account($user, $admin))->all(),
                'page' => $accounts->currentPage(),
                'last_page' => $accounts->lastPage(),
                'total' => $accounts->total(),
            ],
        ]);
    }

    /**
     * The Audit log tab, newest first.
     */
    public function audit(): Response
    {
        $entries = AdminAuditEntry::query()->orderByDesc('id')->paginate(self::PER_PAGE);

        return $this->render('audit', [
            'audit' => [
                'data' => $entries->getCollection()->map(fn (AdminAuditEntry $entry) => [
                    'id' => $entry->id,
                    'created_at' => $entry->created_at->toIso8601String(),
                    'admin_name' => $entry->admin_name,
                    'admin_email' => $entry->admin_email,
                    'target_user_id' => $entry->target_user_id,
                    'target_name' => $entry->target_name,
                    'target_email' => $entry->target_email,
                    'action' => $entry->action,
                    'details' => $entry->details,
                    'ip' => $entry->ip,
                ])->all(),
                'page' => $entries->currentPage(),
                'last_page' => $entries->lastPage(),
                'total' => $entries->total(),
            ],
        ]);
    }

    /**
     * The console page with one tab's values.
     * @param array<string, mixed> $props
     */
    public static function render(string $tab, array $props): Response
    {
        return Inertia::render('Admin', [
            'tab' => $tab,
            // Without billing the plan column and the complimentary plan action are hidden
            'billing' => Billing::active(),
            'backups' => Backups::configured(),
            // Without OIDC the Sign-ins tab and its endpoints are hidden
            'oidc' => OidcClient::isConfigured(),
            ...$props,
        ]);
    }

    public function suspend(Request $request, User $user): JsonResponse
    {
        $admin = $this->admin($request, $user, self::NOT_YOURSELF);
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        if ($user->isSuspended()) {
            throw ValidationException::withMessages(['account' => 'This account is already suspended.']);
        }

        DB::transaction(function () use ($request, $admin, $user, $data): void {
            $user->forceFill(['suspended_at' => now(), 'suspension_reason' => $data['reason']])->save();
            AdminAuditEntry::record($admin, $user, AdminAuditEntry::SUSPENDED, ['reason' => $data['reason']], $request->ip());
        });

        return response()->json(['account' => self::account($user, $admin)]);
    }

    public function unsuspend(Request $request, User $user): JsonResponse
    {
        $admin = $this->admin($request, $user, self::NOT_YOURSELF_CHANGE);
        if (!$user->isSuspended()) {
            throw ValidationException::withMessages(['account' => "This account isn't suspended."]);
        }

        DB::transaction(function () use ($request, $admin, $user): void {
            $reason = $user->suspension_reason;
            $user->forceFill(['suspended_at' => null, 'suspension_reason' => null])->save();
            AdminAuditEntry::record($admin, $user, AdminAuditEntry::UNSUSPENDED, ['reason' => $reason], $request->ip());
        });

        return response()->json(['account' => self::account($user, $admin)]);
    }

    /**
     * Grant a complimentary Pro or Premium plan; only while billing is active.
     */
    public function grantComp(Request $request, User $user): JsonResponse
    {
        abort_unless(Billing::active(), 404);
        $admin = $this->admin($request, $user, self::NOT_YOURSELF_CHANGE);
        $data = $request->validate(['plan' => ['required', 'string', Rule::in(Billing::PAID_PLANS)]]);

        DB::transaction(function () use ($request, $admin, $user, $data): void {
            $old = $user->comp_plan;
            $user->forceFill(['comp_plan' => $data['plan']])->save();
            AdminAuditEntry::record($admin, $user, AdminAuditEntry::COMP_GRANTED, ['field' => 'comp_plan', 'old' => $old, 'new' => $data['plan']], $request->ip());
        });

        return response()->json(['account' => self::account($user, $admin)]);
    }

    public function removeComp(Request $request, User $user): JsonResponse
    {
        abort_unless(Billing::active(), 404);
        $admin = $this->admin($request, $user, self::NOT_YOURSELF_CHANGE);
        if ($user->comp_plan === null) {
            throw ValidationException::withMessages(['plan' => 'This account has no complimentary plan.']);
        }

        DB::transaction(function () use ($request, $admin, $user): void {
            $old = $user->comp_plan;
            $user->forceFill(['comp_plan' => null])->save();
            AdminAuditEntry::record($admin, $user, AdminAuditEntry::COMP_REMOVED, ['field' => 'comp_plan', 'old' => $old, 'new' => null], $request->ip());
        });

        return response()->json(['account' => self::account($user, $admin)]);
    }

    /**
     * Override one limit of the account's plan (0 = unlimited).
     */
    public function setLimit(Request $request, User $user, string $limit): JsonResponse
    {
        $admin = $this->admin($request, $user, self::NOT_YOURSELF_CHANGE);
        $data = $request->validate(['value' => ['required', 'integer', 'min:0', 'max:1000000']]);

        return $this->changeLimit($request, $admin, $user, $limit, (int) $data['value']);
    }

    /**
     * Clear an override, so the plan's limit applies again; nothing saved is removed.
     */
    public function clearLimit(Request $request, User $user, string $limit): JsonResponse
    {
        $admin = $this->admin($request, $user, self::NOT_YOURSELF_CHANGE);
        if ($user->{User::LIMIT_OVERRIDES[$limit]} === null) {
            throw ValidationException::withMessages(['value' => 'This limit has no override.']);
        }

        return $this->changeLimit($request, $admin, $user, $limit, null);
    }

    protected function changeLimit(Request $request, User $admin, User $user, string $limit, ?int $value): JsonResponse
    {
        $column = User::LIMIT_OVERRIDES[$limit];
        DB::transaction(function () use ($request, $admin, $user, $limit, $column, $value): void {
            $old = $user->{$column};
            $user->forceFill([$column => $value])->save();
            AdminAuditEntry::record($admin, $user, $value === null ? AdminAuditEntry::LIMIT_CLEARED : AdminAuditEntry::LIMIT_SET, ['field' => $limit, 'old' => $old, 'new' => $value], $request->ip());
        });

        return response()->json(['account' => self::account($user, $admin)]);
    }

    /**
     * Delete the account as on self-deletion, once its name was typed to confirm.
     */
    public function destroy(Request $request, User $user, AccountDeleter $deleter): JsonResponse
    {
        $admin = $this->admin($request, $user, self::NOT_YOURSELF);
        if ($request->input('confirm') !== $user->name) {
            throw ValidationException::withMessages(['confirm' => 'Type the account name to confirm.']);
        }

        try {
            $deleter->delete($user, fn () => AdminAuditEntry::record($admin, $user, AdminAuditEntry::DELETED, [], $request->ip()), SignInCleanup::BY_ADMIN);
        } catch (BillingException $exception) {
            Log::warning('Account not deleted by admin: its subscription could not be cancelled', ['user_id' => $user->id, 'error' => $exception->getMessage()]);
            throw ValidationException::withMessages(['subscription' => AccountController::CANCEL_FAILED]);
        }

        return response()->json(['deleted' => $user->id]);
    }

    /**
     * The signing-in admin, refusing an action on their own account.
     */
    protected function admin(Request $request, User $target, string $message): User
    {
        /** @var User $admin */
        $admin = $request->user();
        if ($target->is($admin)) {
            throw ValidationException::withMessages(['account' => $message]);
        }

        return $admin;
    }

    /**
     * An account's metadata and counts for the console: nothing of what it reads, stars, shares or set.
     * @return array<string, mixed>
     */
    public static function account(User $user, User $admin): array
    {
        if ($user->feeds_count === null || $user->starred_posts_count === null) {
            $user->loadCount(['feeds', 'starredPosts']);
        }
        $billing = Billing::active();

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'email_verified' => $user->email !== null && $user->email_verified_at !== null,
            'sign_in' => $user->auth_provider,
            'plan' => $billing ? Entitlements::for($user)->label() : null,
            'comp_plan' => $billing ? $user->comp_plan : null,
            'limits' => array_map(fn (string $column) => $user->{$column}, User::LIMIT_OVERRIDES),
            'created_at' => $user->created_at->toIso8601String(),
            'last_login_at' => $user->last_login_at?->toIso8601String(),
            'last_login_days' => self::lastLoginDays($user->last_login_at),
            'feeds' => $user->feeds_count,
            'stars' => $user->starred_posts_count,
            'suspended_at' => $user->suspended_at?->toIso8601String(),
            'suspension_reason' => $user->suspension_reason,
            'admin' => Gate::forUser($user)->allows('admin'),
            'self' => $user->is($admin),
        ];
    }

    /**
     * Whole calendar days since the last sign-in, in UTC: 0 today, 1 yesterday, null when it never signed in. A
     * timestamp in the future counts as today. Calendar days, not 24-hour spans: 23:59 shows 0 a minute later.
     */
    protected static function lastLoginDays(?Carbon $lastLoginAt): ?int
    {
        if ($lastLoginAt === null) {
            return null;
        }

        return max(0, (int) $lastLoginAt->copy()->utc()->startOfDay()->diffInDays(now()->utc()->startOfDay()));
    }
}
