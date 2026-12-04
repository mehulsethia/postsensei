<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Models\Account;
use App\Services\Billing\DodoClient;
use Illuminate\Support\Facades\DB;

/**
 * The account's Dodo Payments customer, created on its first checkout with the owner's
 * name, email and attribution, and kept on `accounts.dodo_customer_id`. The account row is
 * locked meanwhile, so two checkouts started together create one customer.
 */
class EnsureDodoCustomer
{
    public function __construct(private DodoClient $dodo) {}

    public function execute(Account $account): string
    {
        if ($account->hasDodoCustomer()) {
            return (string) $account->dodo_customer_id;
        }

        return DB::transaction(function () use ($account): string {
            $locked = Account::query()->with('owner')->lockForUpdate()->findOrFail($account->id);

            if ($locked->hasDodoCustomer()) {
                return (string) $locked->dodo_customer_id;
            }

            $customer = $this->dodo->createCustomer(
                (string) $locked->owner?->name,
                (string) $locked->owner?->email,
                [
                    ...($locked->owner?->billingMetadata() ?? []),
                    'account_id' => (string) $locked->id,
                ],
            );

            $locked->forceFill(['dodo_customer_id' => data_get($customer, 'customer_id')])->save();
            $account->setAttribute('dodo_customer_id', $locked->dodo_customer_id);

            return (string) $locked->dodo_customer_id;
        });
    }
}
