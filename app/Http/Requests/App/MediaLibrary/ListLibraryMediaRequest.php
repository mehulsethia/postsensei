<?php

declare(strict_types=1);

namespace App\Http\Requests\App\MediaLibrary;

use App\Actions\Media\Library\ListLibraryMedia;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListLibraryMediaRequest extends FormRequest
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
            'folder' => ['nullable', 'string', 'max:64'],
            'q' => ['nullable', 'string', 'max:120'],
            'sort' => ['nullable', Rule::in(ListLibraryMedia::SORTS)],
        ];
    }
}
