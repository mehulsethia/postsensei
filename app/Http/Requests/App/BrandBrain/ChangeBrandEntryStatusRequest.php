<?php

declare(strict_types=1);

namespace App\Http\Requests\App\BrandBrain;

use Illuminate\Foundation\Http\FormRequest;

class ChangeBrandEntryStatusRequest extends FormRequest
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
            'status' => ['required', 'in:active,archived'],
            'expected_version' => ['required', 'integer', 'min:1'],
            'change_reason' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
