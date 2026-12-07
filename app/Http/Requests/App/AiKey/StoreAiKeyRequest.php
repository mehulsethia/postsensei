<?php

declare(strict_types=1);

namespace App\Http\Requests\App\AiKey;

use App\Enums\Ai\AiProvider;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAiKeyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->user()->currentWorkspace);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'provider' => ['required', Rule::enum(AiProvider::class)],
            'api_key' => ['required', 'string', 'min:10', 'max:500', 'regex:/^\S+$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'api_key.regex' => __('ai_keys.errors.key_spaces'),
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['api_key' => trim((string) $this->input('api_key'))]);
    }
}
