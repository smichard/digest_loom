<?php

namespace App\Http\Controllers;

use App\Billing\Billing;
use App\Billing\BillingException;
use App\Billing\Entitlements;
use App\Billing\PaddleClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Contracts\View\View;

/**
 * Checkout through Paddle: the Upgrade links of the Plan menu, and the page Paddle's checkout opens on.
 */
class BillingController extends Controller
{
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
        // A subscriber switches plans on the existing subscription instead of buying a second one
        if (Entitlements::for($user)->isPaid()) {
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
}
