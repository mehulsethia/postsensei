<?php

declare(strict_types=1);

namespace App\Http\Requests\App\BrandBrain;

use App\Enums\Intelligence\DraftLength;
use App\Enums\Intelligence\Framework;
use App\Enums\Intelligence\Objective;
use App\Enums\Intelligence\TargetPlatform;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GenerateBrandDraftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('generateBrandDrafts', $this->user()->currentWorkspace);
    }

    /**
     * `request_key` is created by the page for each Generate click, so a double click or a
     * retried request returns the same draft instead of spending twice.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'request_key' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{8,100}$/'],
            'objective' => ['required', Rule::enum(Objective::class)],
            'pillar_entry_id' => ['nullable', 'uuid'],
            'topic' => ['required', 'string', 'min:3', 'max:2000'],
            'instructions' => ['nullable', 'string', 'max:2000'],
            'platform' => ['required', Rule::enum(TargetPlatform::class)],
            'length' => ['required', Rule::enum(DraftLength::class)],
            'framework' => ['nullable', Rule::enum(Framework::class)],
        ];
    }
}
