<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Billing moves from Stripe (Laravel Cashier) to Dodo Payments (DECISIONS.md 030). No account
 * ever paid through Stripe on PostSensei, so Cashier's subscription rows are dropped, not moved.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('subscription_items');
        Schema::dropIfExists('subscriptions');

        Schema::table('accounts', function (Blueprint $table): void {
            $table->dropIndex(['stripe_id']);
            $table->dropColumn(['stripe_id', 'pm_type', 'pm_last_four']);
        });

        Schema::table('accounts', function (Blueprint $table): void {
            $table->string('dodo_customer_id')->nullable()->unique();
        });

        Schema::table('plans', function (Blueprint $table): void {
            $table->dropColumn(['stripe_monthly_price_id', 'stripe_yearly_price_id']);
        });

        Schema::table('plans', function (Blueprint $table): void {
            $table->string('dodo_monthly_product_id')->nullable();
            $table->string('dodo_yearly_product_id')->nullable();
        });

        Schema::table('offers', function (Blueprint $table): void {
            $table->dropColumn('stripe_coupon_id');
        });

        Schema::table('offers', function (Blueprint $table): void {
            $table->string('dodo_discount_code')->nullable();
        });

        Schema::create('subscriptions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('account_id')->constrained()->cascadeOnDelete();
            $table->string('dodo_subscription_id')->unique();
            $table->string('dodo_product_id');
            $table->string('status');
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('next_billing_at')->nullable();
            $table->boolean('cancel_at_next_billing_date')->default(false);
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();

            $table->index(['account_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');

        Schema::table('offers', function (Blueprint $table): void {
            $table->dropColumn('dodo_discount_code');
        });

        Schema::table('offers', function (Blueprint $table): void {
            $table->string('stripe_coupon_id')->nullable();
        });

        Schema::table('plans', function (Blueprint $table): void {
            $table->dropColumn(['dodo_monthly_product_id', 'dodo_yearly_product_id']);
        });

        Schema::table('plans', function (Blueprint $table): void {
            $table->string('stripe_monthly_price_id')->nullable();
            $table->string('stripe_yearly_price_id')->nullable();
        });

        Schema::table('accounts', function (Blueprint $table): void {
            $table->dropUnique(['dodo_customer_id']);
            $table->dropColumn('dodo_customer_id');
        });

        Schema::table('accounts', function (Blueprint $table): void {
            $table->string('stripe_id')->nullable()->index();
            $table->string('pm_type')->nullable();
            $table->string('pm_last_four')->nullable();
        });

        Schema::create('subscriptions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('account_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->string('stripe_id')->unique();
            $table->string('stripe_status');
            $table->string('stripe_price')->nullable();
            $table->integer('quantity')->nullable();
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();

            $table->index(['account_id', 'stripe_status']);
        });

        Schema::create('subscription_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('subscription_id')->constrained()->cascadeOnDelete();
            $table->string('stripe_id')->unique();
            $table->string('meter_id')->nullable();
            $table->string('stripe_product');
            $table->string('stripe_price');
            $table->integer('quantity')->nullable();
            $table->string('meter_event_name')->nullable();
            $table->timestamps();

            $table->index(['subscription_id', 'stripe_price']);
        });
    }
};
