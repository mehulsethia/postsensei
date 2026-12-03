<?php

declare(strict_types=1);

namespace App\Http\Requests\App\Remix;

use App\Enums\Intelligence\DraftLength;
use App\Enums\Intelligence\Framework;
use App\Enums\Intelligence\Objective;
use App\Enums\Intelligence\RemixMode;
use App\Enums\Intelligence\SourceNetwork;
use App\Enums\Intelligence\TargetPlatform;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GenerateRemixDraftRequest extends FormRequest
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
            'request_key' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{8,100}$/'],
            'mode' => ['required', Rule::enum(RemixMode::class)],
            'take' => ['nullable', 'required_if:mode,'.RemixMode::OwnTake->value, 'string', 'min:3', 'max:2000'],
            'angle' => ['nullable', 'required_if:mode,'.RemixMode::Angle->value, 'string', 'min:3', 'max:1000'],
            'framework' => ['nullable', Rule::enum(Framework::class)],
            'objective' => ['required', Rule::enum(Objective::class)],
            'platform' => ['required', Rule::enum(TargetPlatform::class)],
            'length' => ['required', Rule::enum(DraftLength::class)],
            'instructions' => ['nullable', 'string', 'max:2000'],
            'source' => ['required', 'array'],
            'source.network' => ['required', Rule::enum(SourceNetwork::class)],
            'source.url' => ['nullable', 'url:https,http', 'max:2000'],
            'source.author_name' => ['nullable', 'string', 'max:200'],
            'source.author_handle' => ['nullable', 'string', 'max:200'],
            'source.text' => ['required', 'string', 'max:10000'],
            'source.media_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'take.required_if' => 'Write your take, or pick another way to use the post.',
            'angle.required_if' => 'Pick or write an angle first.',
            'source.text.required' => 'Add the post\'s text first: read a link, paste it, or add a screenshot.',
        ];
    }
}
