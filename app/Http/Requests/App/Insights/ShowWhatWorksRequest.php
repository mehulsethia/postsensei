<?php

declare(strict_types=1);

namespace App\Http\Requests\App\Insights;

use App\Actions\Analytics\BuildWhatWorks;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ShowWhatWorksRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('view', $this->user()->currentWorkspace);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'period' => ['sometimes', 'integer', Rule::in(BuildWhatWorks::PERIODS)],
        ];
    }
}
