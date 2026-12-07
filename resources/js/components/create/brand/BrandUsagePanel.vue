<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    formatMicros,
    microsToDollars,
    type Translate,
} from '@/lib/brandBrain';
import { update } from '@/routes/app/create/brand/budget';
import type { UsageSummary } from '@/types/brand-brain';

/**
 * This month's AI usage for the workspace and its budget. Estimated cost is the
 * gateway's own calculation; reported cost is only what a provider billed.
 */
const props = defineProps<{
    usage: UsageSummary;
    canManage: boolean;
}>();

const form = useForm({
    monthly_cost_limit_usd: 0,
    monthly_request_limit: 0,
    per_minute_request_limit: 1,
});

const fillForm = (usage: UsageSummary): void => {
    form.defaults({
        monthly_cost_limit_usd: microsToDollars(
            usage.budget.monthly_cost_limit_micros,
        ),
        monthly_request_limit: usage.budget.monthly_request_limit,
        per_minute_request_limit: usage.budget.per_minute_request_limit,
    });
    form.reset();
};

watch(() => props.usage, fillForm, { immediate: true });

const stats = ($t: Translate): Array<{ label: string; value: string }> => [
    {
        label: $t('brand_brain.usage.drafts_this_month'),
        value: $t('brand_brain.usage.of', {
            used: String(props.usage.used.requests),
            limit: String(props.usage.budget.monthly_request_limit),
        }),
    },
    {
        label: $t('brand_brain.usage.succeeded_failed'),
        value: `${props.usage.used.succeeded} / ${props.usage.used.failed}`,
    },
    {
        label: $t('brand_brain.usage.tokens'),
        value: $t('brand_brain.usage.tokens_value', {
            input: String(props.usage.used.input_tokens),
            output: String(props.usage.used.output_tokens),
        }),
    },
    {
        label: $t('brand_brain.usage.estimated_cost'),
        value: $t('brand_brain.usage.of', {
            used: formatMicros(props.usage.used.estimated_cost_micros, $t),
            limit: formatMicros(
                props.usage.budget.monthly_cost_limit_micros,
                $t,
            ),
        }),
    },
    {
        label: $t('brand_brain.usage.reported_cost'),
        value: formatMicros(props.usage.used.actual_cost_micros, $t),
    },
];

const budgetSource = (): string => {
    if (props.usage.budget.is_default) {
        return 'brand_brain.usage.default_budget';
    }

    return 'brand_brain.usage.own_budget';
};

const modelLine = (
    row: UsageSummary['by_model'][number],
    $t: Translate,
): string => {
    return $t('brand_brain.usage.model_line', {
        provider: row.provider,
        model: row.model,
        requests: String(row.requests),
        estimated: formatMicros(row.estimated_cost_micros, $t),
    });
};

const save = (): void => {
    form.put(update.url(), { preserveScroll: true });
};
</script>

<template>
    <div class="grid gap-6 lg:grid-cols-2" data-testid="brand-usage-panel">
        <section class="space-y-3 rounded-lg border bg-card p-5">
            <h3 class="font-medium">
                {{ $t('brand_brain.usage.title') }}
            </h3>
            <dl class="grid grid-cols-2 gap-3 text-sm">
                <template v-for="stat in stats($t)" :key="stat.label">
                    <dt class="text-muted-foreground">{{ stat.label }}</dt>
                    <dd class="text-right font-medium">{{ stat.value }}</dd>
                </template>
            </dl>
            <ul class="space-y-1 text-xs text-muted-foreground">
                <li
                    v-for="row in usage.by_model"
                    :key="`${row.provider}:${row.model}`"
                >
                    {{ modelLine(row, $t) }}
                </li>
            </ul>
            <p class="text-xs text-muted-foreground">
                {{ $t(budgetSource()) }}
            </p>
        </section>

        <form
            v-if="canManage"
            class="space-y-4 rounded-lg border bg-card p-5"
            data-testid="brand-budget-form"
            @submit.prevent="save"
        >
            <h3 class="font-medium">
                {{ $t('brand_brain.usage.budget') }}
            </h3>
            <div class="space-y-2">
                <Label for="brand-budget-cost">{{
                    $t('brand_brain.usage.cost_limit')
                }}</Label>
                <Input
                    id="brand-budget-cost"
                    v-model.number="form.monthly_cost_limit_usd"
                    type="number"
                    step="0.01"
                />
                <p
                    v-if="form.errors.monthly_cost_limit_usd"
                    class="text-sm text-destructive-text"
                >
                    {{ form.errors.monthly_cost_limit_usd }}
                </p>
            </div>
            <div class="space-y-2">
                <Label for="brand-budget-requests">{{
                    $t('brand_brain.usage.per_month')
                }}</Label>
                <Input
                    id="brand-budget-requests"
                    v-model.number="form.monthly_request_limit"
                    type="number"
                />
                <p
                    v-if="form.errors.monthly_request_limit"
                    class="text-sm text-destructive-text"
                >
                    {{ form.errors.monthly_request_limit }}
                </p>
            </div>
            <div class="space-y-2">
                <Label for="brand-budget-minute">{{
                    $t('brand_brain.usage.per_minute')
                }}</Label>
                <Input
                    id="brand-budget-minute"
                    v-model.number="form.per_minute_request_limit"
                    type="number"
                />
                <p
                    v-if="form.errors.per_minute_request_limit"
                    class="text-sm text-destructive-text"
                >
                    {{ form.errors.per_minute_request_limit }}
                </p>
            </div>
            <Button
                type="submit"
                :loading="form.processing"
                data-testid="brand-budget-save"
            >
                {{ $t('brand_brain.usage.save') }}
            </Button>
        </form>
    </div>
</template>
