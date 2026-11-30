<?php

declare(strict_types=1);

namespace App\Http\Requests\App\Post;

use App\Actions\Post\Queue\BuildSharedQueue;
use Illuminate\Foundation\Http\FormRequest;

class ShowSharedQueueRequest extends FormRequest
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
            'days' => ['sometimes', 'integer', 'min:'.BuildSharedQueue::MIN_DAYS, 'max:'.BuildSharedQueue::MAX_DAYS],
            'channels' => ['sometimes', 'array'],
            'channels.*' => ['uuid'],
        ];
    }
}
