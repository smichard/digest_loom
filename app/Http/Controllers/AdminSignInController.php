<?php

namespace App\Http\Controllers;

use App\Auth\OidcClient;
use App\Models\AdminAuditEntry;
use App\Models\SignInCleanup;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Inertia\Response as InertiaResponse;

/**
 * The console's Sign-ins tab: the identity provider users whose accounts were deleted here and that the operator still
 * has to remove at the provider. Only while OIDC is configured, 404 otherwise. Marking an entry as removed deletes it
 * and keeps only its provider user ID in the audit log; the app never calls the provider.
 */
class AdminSignInController extends Controller
{
    /**
     * The tab, oldest first. Entries whose identity has an account again are never listed.
     */
    public function index(): InertiaResponse
    {
        $this->ensureConfigured();

        $entries = self::listed()->orderBy('created_at')->orderBy('id')->get();

        return AdminController::render('sign-ins', [
            'signIns' => [
                'data' => $entries->map(fn (SignInCleanup $entry) => self::entry($entry))->all(),
                'total' => $entries->count(),
            ],
        ]);
    }

    /**
     * The listed entries as CSV: name, email, provider user ID, last sign-in, account deleted, deleted by.
     */
    public function export(): Response
    {
        $this->ensureConfigured();

        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ['Name', 'Email', 'Provider user ID', 'Last sign-in', 'Account deleted', 'Deleted by'], ',', '"', '');
        foreach (self::listed()->orderBy('created_at')->orderBy('id')->get() as $entry) {
            fputcsv($handle, [
                self::cell($entry->name),
                self::cell($entry->email),
                self::cell($entry->provider_user_id),
                self::cell($entry->last_signed_in_at?->toIso8601String()),
                self::cell($entry->created_at?->toIso8601String()),
                self::cell($entry->deleted_by),
            ], ',', '"', '');
        }
        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="sign-ins-to-remove-' . now()->format('Y-m-d') . '.csv"',
            'Cache-Control' => 'no-store',
        ]);
    }

    /**
     * Mark one entry as removed: it is deleted, and the audit log keeps its provider user ID only.
     */
    public function destroy(Request $request, SignInCleanup $cleanup): JsonResponse
    {
        $this->ensureConfigured();
        /** @var User $admin */
        $admin = $request->user();

        DB::transaction(function () use ($request, $admin, $cleanup): void {
            // The guard runs inside the delete too: a re-registration since the page was rendered keeps the entry
            $entry = self::listed()->whereKey($cleanup->id)->first();
            abort_if($entry === null, 404);
            $entry->delete();
            AdminAuditEntry::record($admin, null, AdminAuditEntry::SIGN_IN_REMOVED, [
                'count' => 1,
                'provider_user_ids' => [$entry->provider_user_id],
            ], $request->ip());
        });

        return response()->json(['remaining' => self::remaining()]);
    }

    /**
     * Mark every listed entry as removed; entries for identities that have an account again stay.
     */
    public function destroyAll(Request $request): JsonResponse
    {
        $this->ensureConfigured();
        /** @var User $admin */
        $admin = $request->user();

        DB::transaction(function () use ($request, $admin): void {
            $entries = self::listed()->orderBy('created_at')->orderBy('id')->get();
            if ($entries->isEmpty()) {
                return;
            }
            SignInCleanup::withoutAccount()->whereKey($entries->pluck('id')->all())->delete();
            AdminAuditEntry::record($admin, null, AdminAuditEntry::SIGN_IN_REMOVED, [
                'count' => $entries->count(),
                'provider_user_ids' => $entries->pluck('provider_user_id')->all(),
            ], $request->ip());
        });

        return response()->json(['remaining' => self::remaining()]);
    }

    /**
     * The entries the operator may act on: never one whose identity has an account.
     * @return Builder<SignInCleanup>
     */
    protected static function listed(): Builder
    {
        return SignInCleanup::withoutAccount();
    }

    protected static function remaining(): int
    {
        return self::listed()->count();
    }

    /**
     * One entry for the tab.
     * @return array<string, mixed>
     */
    protected static function entry(SignInCleanup $entry): array
    {
        return [
            'id' => $entry->id,
            'name' => $entry->name,
            'email' => $entry->email,
            'provider_user_id' => $entry->provider_user_id,
            'last_signed_in_at' => $entry->last_signed_in_at?->toIso8601String(),
            'created_at' => $entry->created_at?->toIso8601String(),
            'deleted_by' => $entry->deleted_by,
        ];
    }

    /**
     * A CSV cell no spreadsheet treats as a formula: an email or name starting with =, +, - or @ gets an apostrophe.
     */
    protected static function cell(?string $value): string
    {
        $value ??= '';

        return $value !== '' && in_array($value[0], ['=', '+', '-', '@'], true) ? "'" . $value : $value;
    }

    protected static function ensureConfigured(): void
    {
        abort_unless(OidcClient::isConfigured(), 404);
    }
}
