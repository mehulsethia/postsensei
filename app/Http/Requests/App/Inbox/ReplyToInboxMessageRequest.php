<?php

declare(strict_types=1);

namespace App\Http\Requests\App\Inbox;

use Illuminate\Foundation\Http\FormRequest;

class ReplyToInboxMessageRequest extends FormRequest
{
    /** A reply is published at once, so only someone who publishes directly may send it. */
    public function authorize(): bool
    {
        return $this->user()->can('publishDirectly', $this->user()->currentWorkspace);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'text' => ['required', 'string', 'max:2000'],
            'resolve' => ['sometimes', 'boolean'],
        ];
    }
}
