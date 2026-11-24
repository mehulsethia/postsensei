<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatMicros, microsToDollars } from '@/lib/brandBrain';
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

const stats = computed(
    (): Array<{ label: string; value: string }> => [
        {
            label: 'Drafts this month',
            value: `${props.usage.used.requests} of ${props.usage.budget.monthly_request_limit}`,
        },
        {
            label: 'Succeeded / failed',
            value: `${props.usage.used.succeeded} / ${props.usage.used.failed}`,
        },
        {
            label: 'Tokens',
            value: `${props.usage.used.input_tokens} in / ${props.usage.used.output_tokens} out`,
        },
        {
            label: 'Estimated cost',
            value: `${formatMicros(props.usage.used.estimated_cost_micros)} of ${formatMicros(props.usage.budget.monthly_cost_limit_micros)}`,
        },
        {
            label: 'Cost reported by providers',
            value: formatMicros(props.usage.used.actual_cost_micros),
        },
    ],
);

const budgetSource = computed((): string => {
    if (props.usage.budget.is_default) {
        return 'Using the default budget.';
    }

    return 'Using this workspace’s own budget.';
});

const save = (): void => {
    form.put(update.url(), { preserveScroll: true });
};
</script>

<template>
    <div class="grid gap-6 lg:grid-cols-2" data-testid="brand-usage-panel">
        <section class="space-y-3 rounded-lg border bg-card p-5">
            <h3 class="font-medium">AI usage this month</h3>
            <dl class="grid grid-cols-2 gap-3 text-sm">
                <template v-for="stat in stats" :key="stat.label">
                    <dt class="text-muted-foreground">{{ stat.label }}</dt>
                    <dd class="text-right font-medium">{{ stat.value }}</dd>
                </template>
            </dl>
            <ul class="space-y-1 text-xs text-muted-foreground">
                <li
                    v-for="row in usage.by_model"
                    :key="`${row.provider}:${row.model}`"
                >
                    {{ row.provider }} / {{ row.model }}:
                    {{ row.requests }} drafts,
                    {{ formatMicros(row.estimated_cost_micros) }} estimated
                </li>
            </ul>
            <p class="text-xs text-muted-foreground">{{ budgetSource }}</p>
        </section>

        <form
            v-if="canManage"
            class="space-y-4 rounded-lg border bg-card p-5"
            data-testid="brand-budget-form"
            @submit.prevent="save"
        >
            <h3 class="font-medium">Monthly budget</h3>
            <div class="space-y-2">
                <Label for="brand-budget-cost">Cost limit (USD)</Label>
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
                <Label for="brand-budget-requests">Drafts per month</Label>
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
                <Label for="brand-budget-minute">Drafts per minute</Label>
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
                Save budget
            </Button>
        </form>
    </div>
</template>
