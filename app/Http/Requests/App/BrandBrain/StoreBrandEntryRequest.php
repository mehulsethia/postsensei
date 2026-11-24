<?php

declare(strict_types=1);

namespace App\Http\Requests\App\BrandBrain;

use App\Enums\Intelligence\EntryKind;
use App\Enums\Intelligence\Sensitivity;
use App\Enums\Intelligence\TargetPlatform;
use App\Enums\Intelligence\Verification;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBrandEntryRequest extends FormRequest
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
            'kind' => ['required', Rule::enum(EntryKind::class)],
            'title' => ['required', 'string', 'max:200'],
            'body' => ['nullable', 'string', 'max:20000'],
            'terms' => [Rule::requiredIf(fn (): bool => $this->requiresTerms()), 'array', 'max:50'],
            'terms.*' => ['string', 'max:80'],
            'platform' => ['nullable', Rule::enum(TargetPlatform::class)],
            'source_url' => ['nullable', 'url:http,https', 'max:2000'],
            'verification' => ['required', Rule::enum(Verification::class)],
            'sensitivity' => ['required', Rule::enum(Sensitivity::class)],
            'source_reference' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['terms.required' => 'Add at least one word or phrase.'];
    }

    private function requiresTerms(): bool
    {
        $kind = EntryKind::tryFrom((string) $this->input('kind'));

        if ($kind === null) {
            return false;
        }

        return $kind->requiresTerms();
    }
}
