<?php

namespace App\Http\Controllers;

use App\Auth\AccountDeleter;
use App\Billing\Billing;
use App\Billing\BillingException;
use App\Billing\Entitlements;
use App\Models\AdminAuditEntry;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The admin console's actions on other accounts. Each writes its audit entry in the same transaction. Only account
 * metadata and counts leave this controller, never the content of feeds, stars, share lists or settings.
 */
class AdminController extends Controller
{
    public const string NOT_YOURSELF = "You can't suspend or delete your own account here.";
    public const string NOT_YOURSELF_CHANGE = "You can't change your own account here.";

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
            $deleter->delete($user, fn () => AdminAuditEntry::record($admin, $user, AdminAuditEntry::DELETED, [], $request->ip()));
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
        $user->loadCount(['feeds', 'starredPosts']);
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
            'feeds' => $user->feeds_count,
            'stars' => $user->starred_posts_count,
            'suspended_at' => $user->suspended_at?->toIso8601String(),
            'suspension_reason' => $user->suspension_reason,
            'admin' => Gate::forUser($user)->allows('admin'),
            'self' => $user->is($admin),
        ];
    }
}
