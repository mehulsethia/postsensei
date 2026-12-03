<?php

declare(strict_types=1);

namespace App\Http\Requests\App\Remix;

use Illuminate\Foundation\Http\FormRequest;

class ReadRemixScreenshotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('generateBrandDrafts', $this->user()->currentWorkspace);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'screenshot' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ];
    }
}
