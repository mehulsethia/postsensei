<?php

declare(strict_types=1);

namespace App\Http\Requests\App\Saved;

use Illuminate\Foundation\Http\FormRequest;

class StoreSavedItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('createPost', $this->user()->currentWorkspace);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'url' => ['required', 'string', 'url:https', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'url.required' => 'Paste a link to a post.',
            'url.url' => 'Paste a full link that starts with https://.',
        ];
    }
}
