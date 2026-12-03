<?php

declare(strict_types=1);

namespace App\Http\Requests\App\Remix;

use Illuminate\Foundation\Http\FormRequest;

class ReadRemixSourceRequest extends FormRequest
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
            'url' => ['required', 'string', 'max:2000'],
        ];
    }
}
