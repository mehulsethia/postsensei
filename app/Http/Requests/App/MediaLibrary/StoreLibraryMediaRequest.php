<?php

declare(strict_types=1);

namespace App\Http\Requests\App\MediaLibrary;

use App\Enums\Media\Type as MediaType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLibraryMediaRequest extends FormRequest
{
    public const int MAX_FILES = 20;

    public function authorize(): bool
    {
        return $this->user()->can('createPost', $this->user()->currentWorkspace);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $largest = (int) ceil(max(array_map(fn (MediaType $type): int => $type->maxSizeInBytes(), MediaType::cases())) / 1024);

        return [
            'files' => ['required', 'array', 'min:1', 'max:'.self::MAX_FILES],
            'files.*' => ['file', 'mimetypes:'.implode(',', $this->mimeTypes()), "max:{$largest}"],
            'folder_id' => ['nullable', 'uuid', Rule::exists('media_folders', 'id')->where('workspace_id', $this->user()->current_workspace_id)],
        ];
    }

    /**
     * Every MIME type a post may carry: images, videos and PDFs.
     *
     * @return list<string>
     */
    private function mimeTypes(): array
    {
        return array_values(array_merge(...array_map(fn (MediaType $type): array => $type->allowedMimeTypes(), MediaType::cases())));
    }
}
