<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\Saved;

use App\Enums\Intelligence\SourceNetwork;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListSavedItemsRequest extends FormRequest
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
            'network' => ['nullable', 'string', Rule::enum(SourceNetwork::class)],
            'search' => ['nullable', 'string', 'max:200'],
        ];
    }
}
