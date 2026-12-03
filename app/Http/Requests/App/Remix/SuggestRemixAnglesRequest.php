<?php

declare(strict_types=1);

namespace App\Http\Requests\App\Remix;

use App\Enums\Intelligence\SourceNetwork;
use App\Enums\Intelligence\TargetPlatform;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SuggestRemixAnglesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('generateBrandDrafts', $this->user()->currentWorkspace);
    }

    /**
     * The source post comes back from the page (it was read earlier, or pasted), so every field
     * is checked again here.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'request_key' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{8,100}$/'],
            'platform' => ['required', Rule::enum(TargetPlatform::class)],
            'source' => ['required', 'array'],
            'source.network' => ['required', Rule::enum(SourceNetwork::class)],
            'source.url' => ['nullable', 'url:https,http', 'max:2000'],
            'source.author_name' => ['nullable', 'string', 'max:200'],
            'source.author_handle' => ['nullable', 'string', 'max:200'],
            'source.text' => ['required', 'string', 'max:10000'],
            'source.media_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
