<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Models\Account;
use App\Services\Billing\DodoClient;
use App\Support\Billing\DodoAmount;
use Illuminate\Pagination\Paginator;

class ListAccountInvoices
{
    public const string PAGE_NAME = 'invoices_page';

    /**
     * One page of the account's paid charges at Dodo, newest first, for the billing page's
     * scroll (config page size). Dodo pages by number and sends no total, so there is
     * another page while this one is full.
     */
    public static function execute(Account $account, int $page): Paginator
    {
        $perPage = (int) config('app.pagination.default');

        if (! $account->hasDodoCustomer()) {
            return new Paginator([], $perPage, $page, ['pageName' => self::PAGE_NAME]);
        }

        $payments = app(DodoClient::class)->payments((string) $account->dodo_customer_id, $page - 1, $perPage, 'succeeded');

        $invoices = collect($payments)->map(fn (array $payment): array => [
            'id' => (string) data_get($payment, 'payment_id'),
            'date' => (string) data_get($payment, 'created_at'),
            'total' => DodoAmount::format((int) data_get($payment, 'total_amount', 0), (string) data_get($payment, 'currency', 'USD')),
            'status' => 'paid',
            'invoice_pdf' => route('app.billing.invoices.show', ['payment' => data_get($payment, 'payment_id')]),
        ]);

        return (new Paginator($invoices, $perPage, $page, ['pageName' => self::PAGE_NAME, 'path' => route('app.billing.index')]))
            ->hasMorePagesWhen(count($payments) === $perPage);
    }
}
