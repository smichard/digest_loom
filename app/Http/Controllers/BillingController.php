<?php

namespace App\Http\Controllers;

use App\Billing\Billing;
use App\Billing\BillingException;
use App\Billing\Entitlements;
use App\Billing\PaddleClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Contracts\View\View;

/**
 * The Plan menu's actions at Paddle: checkout and the page it opens on, switching between the paid plans, and the
 * customer portal.
 */
class BillingController extends Controller
{
    public const string CHANGE_FAILED = 'Your plan could not be changed. Try again in a moment.';

    /**
     * Create a Paddle transaction for the chosen plan and interval and send the browser to its checkout, the
     * /billing/pay page with ?_ptxn=. A plain GET link, so no form-action rule blocks the cross-origin redirect.
     * Problems send the user back to the Plan menu, which explains them.
     */
    public function checkout(Request $request, PaddleClient $paddle): RedirectResponse
    {
        abort_unless(Billing::active(), 404);

        $user = $this->currentUser();
        $priceId = Billing::priceId((string) $request->query('plan'), (string) $request->query('interval'));
        if ($priceId === '' || !in_array($request->query('interval'), Billing::INTERVALS, true)) {
            return redirect('settings/plan');
        }
        if ($user->email === null || $user->email_verified_at === null) {
            return redirect('settings/plan?checkout=email');
        }
        // A subscriber switches plans on the existing subscription instead of buying a second one, also one whose
        // plan a higher complimentary plan covers
        if (Entitlements::for($user)->isPaid() || $user->subscription()->first()?->isEntitling()) {
            return redirect('settings/plan');
        }

        try {
            $url = $paddle->createTransaction($paddle->ensureCustomer($user), $priceId, $user->id);
        } catch (BillingException $exception) {
            Log::warning('Checkout could not be opened', ['user_id' => $user->id, 'error' => $exception->getMessage()]);
            return redirect('settings/plan?checkout=failed');
        }

        return redirect()->away($url);
    }

    /**
     * The page Paddle's checkout opens on (the default payment link). It loads Paddle.js under its own Content
     * Security Policy, set by Caddy for this path only; billing.js reads its settings from data- attributes.
     */
    public function pay(): View
    {
        abort_unless(Billing::active(), 404);
        $this->currentUser();

        return view('billing.pay', [
            'token' => (string) config('billing.paddle.client_token'),
            'environment' => (string) config('billing.paddle.environment'),
            'successUrl' => url('settings/plan') . '?checkout=success',
            'cancelUrl' => url('settings/plan'),
        ]);
    }

    /**
     * Switch an entitling subscription between Pro and Premium by changing its price at Paddle, prorated. The plan
     * changes once Paddle's subscription.updated webhook arrives; the menu waits for it.
     */
    public function change(Request $request, PaddleClient $paddle): JsonResponse
    {
        abort_unless(Billing::active(), 404);

        $data = $request->validate([
            'plan' => ['required', 'string', Rule::in(Billing::PAID_PLANS)],
            'interval' => ['required', 'string', Rule::in(Billing::INTERVALS)],
        ]);
        $user = $this->currentUser();
        $subscription = $user->subscription()->first();
        $current = Entitlements::for($user);
        if ($subscription === null || !$current->isPaid()) {
            throw ValidationException::withMessages(['plan' => 'Choose Upgrade to start a subscription.']);
        }
        if ($current->name === $data['plan']) {
            throw ValidationException::withMessages(['plan' => 'You are already on ' . $current->label() . '.']);
        }

        try {
            $paddle->changePrice($subscription->paddle_subscription_id, Billing::priceId($data['plan'], $data['interval']));
        } catch (BillingException $exception) {
            Log::warning('Plan could not be changed', ['user_id' => $user->id, 'error' => $exception->getMessage()]);
            throw ValidationException::withMessages(['plan' => self::CHANGE_FAILED]);
        }

        return response()->json(['plan' => $data['plan']]);
    }

    /**
     * Open Paddle's customer portal for the account's customer, where it cancels, updates payment details and
     * downloads invoices.
     */
    public function portal(PaddleClient $paddle): RedirectResponse
    {
        abort_unless(Billing::active(), 404);

        $user = $this->currentUser();
        if ($user->paddle_customer_id === null) {
            return redirect('settings/plan');
        }

        try {
            return redirect()->away($paddle->portalSession($user->paddle_customer_id));
        } catch (BillingException $exception) {
            Log::warning('Customer portal could not be opened', ['user_id' => $user->id, 'error' => $exception->getMessage()]);
            return redirect('settings/plan?portal=failed');
        }
    }
}
