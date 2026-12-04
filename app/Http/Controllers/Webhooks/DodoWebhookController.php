<?php

declare(strict_types=1);

namespace App\Http\Controllers\Webhooks;

use App\Actions\Billing\SyncDodoSubscription;
use App\Enums\PostHog\InvoiceEvent;
use App\Http\Controllers\Controller;
use App\Jobs\PostHog\CaptureAccountEvent;
use App\Models\Account;
use App\Services\Billing\DodoClient;
use App\Services\PostHogService;
use App\Support\Billing\DodoWebhookSignature;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Dodo Payments webhooks (https://docs.dodopayments.com/developer-resources/webhooks).
 * A delivery is taken once its signature checks out; a repeated `webhook-id` is answered and
 * ignored. A subscription event re-reads the subscription from Dodo before syncing it, so a
 * late delivery can never write an older state. A failure answers 500, and Dodo retries.
 */
class DodoWebhookController extends Controller
{
    public function __invoke(Request $request, DodoClient $dodo): Response
    {
        if (! DodoWebhookSignature::verify($request, (string) config('services.dodo.webhook_secret'))) {
            return response()->noContent(Response::HTTP_UNAUTHORIZED);
        }

        $deliveryKey = "billing:dodo_webhook:{$request->header('webhook-id')}";

        if (Cache::has($deliveryKey)) {
            return response()->noContent();
        }

        $type = (string) $request->input('type');
        $data = (array) $request->input('data', []);

        if (Str::startsWith($type, 'subscription.')) {
            $this->syncSubscription($data, $dodo);
        }

        if (Str::startsWith($type, 'payment.')) {
            $this->handlePayment($type, $data);
        }

        Cache::put($deliveryKey, true, now()->addDays(3));

        return response()->noContent();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function syncSubscription(array $data, DodoClient $dodo): void
    {
        $subscriptionId = data_get($data, 'subscription_id');
        $account = $this->account($data);

        if (blank($subscriptionId) || blank($account)) {
            return;
        }

        SyncDodoSubscription::execute($account, $dodo->subscription((string) $subscriptionId));
    }

    /**
     * A successful charge of a subscription records the first payment; a failed one is a
     * billing signal for PostHog.
     *
     * @param  array<string, mixed>  $data
     */
    private function handlePayment(string $type, array $data): void
    {
        $account = $this->account($data);

        if (blank($account) || blank(data_get($data, 'subscription_id'))) {
            return;
        }

        if ($type === 'payment.succeeded' && (int) data_get($data, 'total_amount', 0) > 0) {
            SyncDodoSubscription::recordPayment($account);
        }

        CaptureAccountEvent::dispatchIf(
            $type === 'payment.failed' && PostHogService::shouldTrack() && filled($account->owner_id),
            (string) $account->owner_id,
            (string) $account->id,
            InvoiceEvent::PaymentFailed,
            ['plan_name' => $account->plan?->name],
        );
    }

    /**
     * The account by its Dodo customer, which checkout always creates and saves first
     * (`EnsureDodoCustomer`).
     *
     * @param  array<string, mixed>  $data
     */
    private function account(array $data): ?Account
    {
        $customerId = data_get($data, 'customer.customer_id');

        if (blank($customerId)) {
            return null;
        }

        return Account::query()->where('dodo_customer_id', $customerId)->first();
    }
}
