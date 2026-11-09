<?php

namespace App\Billing;

use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * The calls to Paddle's Billing API. The host is fixed configuration, not user input, so Laravel's HTTP client is
 * used directly rather than SafeHttp, as for OIDC.
 */
class PaddleClient
{
    protected const int TIMEOUT_SECONDS = 10;
    protected const int PRICE_CACHE_SECONDS = 3600;

    public function baseUrl(): string
    {
        return config('billing.paddle.environment') === 'sandbox' ? 'https://sandbox-api.paddle.com' : 'https://api.paddle.com';
    }

    /**
     * The user's Paddle customer ID, creating the customer from the verified email on first use. When Paddle
     * already has a customer with that email (another account or an earlier attempt), that customer is used.
     * @throws BillingException
     */
    public function ensureCustomer(User $user): string
    {
        if ($user->paddle_customer_id) {
            return $user->paddle_customer_id;
        }
        if ($user->email === null || $user->email_verified_at === null) {
            throw new BillingException('A verified email is needed to create a Paddle customer.');
        }

        try {
            $id = $this->string($this->request('POST', '/customers', ['email' => $user->email]), 'data.id');
        } catch (BillingException $exception) {
            if ($exception->paddleCode !== 'customer_already_exists') {
                throw $exception;
            }
            $id = $this->string($this->request('GET', '/customers', ['email' => $user->email]), 'data.0.id');
        }

        $user->forceFill(['paddle_customer_id' => $id])->save();

        return $id;
    }

    /**
     * A transaction for one unit of the price, linked to the account by custom_data. Returns its checkout URL:
     * the default payment link (/billing/pay) with ?_ptxn=.
     * @throws BillingException
     */
    public function createTransaction(string $customerId, string $priceId, int $userId): string
    {
        return $this->string($this->request('POST', '/transactions', [
            'items' => [['price_id' => $priceId, 'quantity' => 1]],
            'customer_id' => $customerId,
            'collection_mode' => 'automatic',
            'custom_data' => ['user_id' => (string) $userId],
        ]), 'data.checkout.url');
    }

    /**
     * Replace the subscription's price, billing the difference at once. Paddle then sends subscription.updated.
     * @throws BillingException
     */
    public function changePrice(string $subscriptionId, string $priceId): void
    {
        $this->request('PATCH', '/subscriptions/' . rawurlencode($subscriptionId), [
            'items' => [['price_id' => $priceId, 'quantity' => 1]],
            'proration_billing_mode' => 'prorated_immediately',
        ]);
    }

    /**
     * The customer portal's overview URL. Its token is temporary, so it is created for each visit and not stored.
     * @throws BillingException
     */
    public function portalSession(string $customerId): string
    {
        return $this->string($this->request('POST', '/customers/' . rawurlencode($customerId) . '/portal-sessions', []), 'data.urls.general.overview');
    }

    /**
     * Cancel the subscription with immediate effect.
     * @throws BillingException
     */
    public function cancelNow(string $subscriptionId): void
    {
        $this->request('POST', '/subscriptions/' . rawurlencode($subscriptionId) . '/cancel', ['effective_from' => 'immediately']);
    }

    /**
     * A price's amount for display, e.g. ['amount' => '9.00', 'currency' => 'EUR'], cached for an hour. Null when
     * Paddle can't tell; the Plan menu then shows the plan without the amount.
     * @return array{amount: string, currency: string}|null
     */
    public function price(string $priceId): ?array
    {
        $key = 'paddle-price:' . config('billing.paddle.environment') . ':' . $priceId;
        $cached = Cache::get($key);
        if (is_array($cached)) {
            /** @var array{amount: string, currency: string} $cached */
            return $cached;
        }

        try {
            $response = $this->request('GET', '/prices/' . rawurlencode($priceId), []);
        } catch (BillingException $exception) {
            Log::warning('Paddle price could not be loaded', ['price_id' => $priceId, 'error' => $exception->getMessage()]);
            return null;
        }

        $amount = $response->json('data.unit_price.amount');
        $currency = $response->json('data.unit_price.currency_code');
        if (!is_string($amount) || !ctype_digit($amount) || !is_string($currency)) {
            return null;
        }

        // Paddle sends the lowest denomination; two decimals fit every currency the checkout sells in except JPY and
        // KRW, which have none
        $decimals = in_array($currency, ['JPY', 'KRW'], true) ? 0 : 2;
        $price = ['amount' => $decimals === 0 ? $amount : number_format((int) $amount / 100, 2, '.', ''), 'currency' => $currency];
        Cache::put($key, $price, self::PRICE_CACHE_SECONDS);

        return $price;
    }

    /**
     * @param array<string, mixed> $data The JSON body, or the query for GET
     * @throws BillingException
     */
    protected function request(string $method, string $path, array $data): Response
    {
        $request = Http::baseUrl($this->baseUrl())
            ->withToken((string) config('billing.paddle.api_key'))
            ->acceptJson()
            ->timeout(self::TIMEOUT_SECONDS)
            ->connectTimeout(self::TIMEOUT_SECONDS);

        try {
            $response = $method === 'GET' ? $request->get($path, $data) : $request->asJson()->send($method, $path, ['json' => (object) $data]);
        } catch (ConnectionException $exception) {
            throw new BillingException('Paddle could not be reached: ' . $exception->getMessage());
        }

        if ($response->failed()) {
            $code = $response->json('error.code');
            $detail = $response->json('error.detail');
            throw new BillingException(
                'Paddle refused the request: ' . (is_string($detail) ? $detail : 'HTTP ' . $response->status()),
                is_string($code) ? $code : null,
                $response->status(),
            );
        }

        return $response;
    }

    /**
     * @throws BillingException
     */
    protected function string(Response $response, string $key): string
    {
        $value = $response->json($key);
        if (!is_string($value) || $value === '') {
            throw new BillingException("Paddle's response has no {$key}.");
        }

        return $value;
    }
}
