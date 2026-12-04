<?php

declare(strict_types=1);

namespace App\Services\Billing;

use App\Exceptions\Billing\DodoException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The Dodo Payments REST API, through Laravel's HTTP client (DECISIONS.md 030: no SDK).
 * Every call the app makes lives here; endpoints and fields follow
 * https://docs.dodopayments.com/api-reference. Bodies come back as Dodo sends them, and the
 * callers read them with `data_get()`, since Dodo adds fields over time.
 */
class DodoClient
{
    private const int TIMEOUT = 20;

    /**
     * @param  array<string, string>  $metadata
     * @return array<string, mixed>
     */
    public function createCustomer(string $name, string $email, array $metadata = []): array
    {
        return $this->send('post', '/customers', ['name' => $name, 'email' => $email, 'metadata' => (object) $metadata]);
    }

    /**
     * A hosted checkout for a subscription (`POST /checkouts`). Its `checkout_url` works once
     * and expires after a day.
     *
     * @param  array<string, mixed>  $session
     * @return array<string, mixed>
     */
    public function createCheckout(array $session): array
    {
        return $this->send('post', '/checkouts', $session);
    }

    /**
     * @return array<string, mixed>
     */
    public function subscription(string $subscriptionId): array
    {
        return $this->send('get', "/subscriptions/{$subscriptionId}");
    }

    /**
     * @param  array<string, mixed>  $change
     * @return array<string, mixed>
     */
    public function changePlan(string $subscriptionId, array $change): array
    {
        return $this->send('post', "/subscriptions/{$subscriptionId}/change-plan", $change);
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    public function updateSubscription(string $subscriptionId, array $fields): array
    {
        return $this->send('patch', "/subscriptions/{$subscriptionId}", $fields);
    }

    /** The customer portal: update the card, cancel, see payments. */
    public function portalLink(string $customerId, string $returnUrl): string
    {
        $response = $this->request('post', "/customers/{$customerId}/customer-portal/session", [], 'application/json', ['return_url' => $returnUrl]);

        return (string) data_get($response->json(), 'link');
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function paymentMethods(string $customerId): array
    {
        return array_values((array) data_get($this->send('get', "/customers/{$customerId}/payment-methods"), 'items', []));
    }

    /**
     * One page of the customer's payments, newest first, from page 0.
     *
     * @return list<array<string, mixed>>
     */
    public function payments(string $customerId, int $page, int $pageSize, ?string $status = null): array
    {
        $query = array_filter([
            'customer_id' => $customerId,
            'status' => $status,
            'page_number' => $page,
            'page_size' => $pageSize,
        ], fn (mixed $value): bool => $value !== null);

        return array_values((array) data_get($this->send('get', '/payments', $query), 'items', []));
    }

    /**
     * @return array<string, mixed>
     */
    public function payment(string $paymentId): array
    {
        return $this->send('get', "/payments/{$paymentId}");
    }

    /** The invoice of a payment, as PDF bytes. */
    public function invoicePdf(string $paymentId): string
    {
        return $this->request('get', "/invoices/payments/{$paymentId}", [], 'application/pdf')->body();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function send(string $method, string $path, array $data = []): array
    {
        return (array) $this->request($method, $path, $data, 'application/json')->json();
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $query
     */
    private function request(string $method, string $path, array $data, string $accept, array $query = []): Response
    {
        try {
            $response = $this->http()->accept($accept)->withQueryParameters($query)->{$method}($path, $data);
        } catch (ConnectionException $exception) {
            Log::warning('Dodo Payments unreachable', ['path' => $path]);

            throw DodoException::unavailable($exception);
        }

        if ($response->failed()) {
            Log::warning('Dodo Payments refused a request', ['path' => $path, 'status' => $response->status(), 'code' => data_get($response->json(), 'code')]);

            throw new DodoException(
                (string) data_get($response->json(), 'code', 'request_failed'),
                (string) data_get($response->json(), 'message', 'Dodo Payments refused the request.'),
                $response->status(),
            );
        }

        return $response;
    }

    private function http(): PendingRequest
    {
        $key = (string) config('services.dodo.api_key');

        if (blank($key)) {
            throw DodoException::notConfigured();
        }

        return Http::baseUrl((string) config('trypost.dodo.api'))
            ->withToken($key)
            ->connectTimeout(5)
            ->timeout(self::TIMEOUT)
            ->retry(2, 500, fn (Throwable $exception): bool => $exception instanceof ConnectionException, throw: false);
    }
}
