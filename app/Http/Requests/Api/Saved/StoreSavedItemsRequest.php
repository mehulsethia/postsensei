<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\Saved;

use App\Enums\Intelligence\SourceNetwork;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Posts captured by the Chrome extension or any API client, saved to Create > Saved. */
class StoreSavedItemsRequest extends FormRequest
{
    public const int MAX_ITEMS = 50;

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
            'items' => ['required', 'array', 'min:1', 'max:'.self::MAX_ITEMS],
            'items.*' => ['required', 'array'],
            'items.*.network' => ['required', 'string', Rule::enum(SourceNetwork::class)->except([SourceNetwork::Manual])],
            'items.*.url' => ['required', 'string', 'url:https', 'max:2048'],
            'items.*.author_name' => ['nullable', 'string', 'max:200'],
            'items.*.author_handle' => ['nullable', 'string', 'max:200'],
            'items.*.text' => ['nullable', 'string', 'max:10000'],
            'items.*.posted_at' => ['nullable', 'date'],
            'items.*.media' => ['nullable', 'array', 'max:5'],
            'items.*.media.*.type' => ['required', 'string', Rule::in(['image', 'video'])],
            'items.*.media.*.url' => ['nullable', 'string', 'url:https', 'max:2048'],
            'items.*.media.*.poster_url' => ['nullable', 'string', 'url:https', 'max:2048'],
            'items.*.media.*.alt' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
