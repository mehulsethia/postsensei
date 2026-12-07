<?php

declare(strict_types=1);

namespace App\Http\Requests\App\AiKey;

use App\Models\WorkspaceAiKey;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAiKeyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->user()->currentWorkspace);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var WorkspaceAiKey $key */
        $key = $this->route('aiKey');

        return [
            'model' => ['sometimes', 'required', 'string', Rule::in((array) $key->available_models)],
            'is_active' => ['sometimes', 'accepted'],
        ];
    }
}
