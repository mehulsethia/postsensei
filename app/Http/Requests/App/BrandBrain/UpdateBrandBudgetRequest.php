<?php

declare(strict_types=1);

namespace App\Http\Requests\App\BrandBrain;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBrandBudgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageBrandBrain', $this->user()->currentWorkspace);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'monthly_cost_limit_usd' => ['required', 'numeric', 'min:0', 'max:1000'],
            'monthly_request_limit' => ['required', 'integer', 'min:0', 'max:1000000'],
            'per_minute_request_limit' => ['required', 'integer', 'min:1', 'max:1000'],
        ];
    }

    /** The limit in micro-USD, the unit the service stores. */
    public function monthlyCostLimitMicros(): int
    {
        return (int) round((float) $this->validated('monthly_cost_limit_usd') * 1_000_000);
    }
}
