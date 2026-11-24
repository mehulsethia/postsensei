<?php

declare(strict_types=1);

namespace App\Http\Requests\App\BrandBrain;

use App\Enums\Intelligence\Sensitivity;
use App\Enums\Intelligence\TargetPlatform;
use App\Enums\Intelligence\Verification;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** A new version of an entry. Its kind never changes; the service checks the kind's own rules. */
class UpdateBrandEntryRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:200'],
            'body' => ['nullable', 'string', 'max:20000'],
            'terms' => ['nullable', 'array', 'max:50'],
            'terms.*' => ['string', 'max:80'],
            'platform' => ['nullable', Rule::enum(TargetPlatform::class)],
            'source_url' => ['nullable', 'url:http,https', 'max:2000'],
            'verification' => ['required', Rule::enum(Verification::class)],
            'sensitivity' => ['required', Rule::enum(Sensitivity::class)],
            'source_reference' => ['nullable', 'string', 'max:2000'],
            'expected_version' => ['required', 'integer', 'min:1'],
            'is_correction' => ['boolean'],
            'change_reason' => ['nullable', 'required_if_accepted:is_correction', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['change_reason.required_if_accepted' => 'Say what the correction fixes.'];
    }
}
