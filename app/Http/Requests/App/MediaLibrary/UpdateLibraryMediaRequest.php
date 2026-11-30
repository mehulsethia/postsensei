<?php

declare(strict_types=1);

namespace App\Http\Requests\App\MediaLibrary;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLibraryMediaRequest extends FormRequest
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
            'name' => ['sometimes', 'required', 'string', 'max:200'],
            'alt_text' => ['sometimes', 'nullable', 'string', 'max:1500'],
            'folder_id' => ['sometimes', 'nullable', 'uuid', Rule::exists('media_folders', 'id')->where('workspace_id', $this->user()->current_workspace_id)],
            'favorite' => ['sometimes', 'boolean'],
        ];
    }
}
