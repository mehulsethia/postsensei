<?php

declare(strict_types=1);

namespace App\Http\Requests\App\Inbox;

use App\Enums\Inbox\Intent;
use App\Enums\Inbox\Status;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListInboxRequest extends FormRequest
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
            'status' => ['nullable', Rule::enum(Status::class)],
            'intent' => ['nullable', Rule::enum(Intent::class)],
            'channel' => ['nullable', 'uuid'],
            'message' => ['nullable', 'uuid'],
        ];
    }
}
