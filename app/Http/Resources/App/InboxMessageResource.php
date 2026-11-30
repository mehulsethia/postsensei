<?php

declare(strict_types=1);

namespace App\Http\Resources\App;

use App\Models\InboxMessage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin InboxMessage
 */
class InboxMessageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'platform' => $this->platform->value,
            'channel' => [
                'id' => $this->social_account_id,
                'name' => $this->socialAccount?->display_name,
                'avatar_url' => $this->socialAccount?->avatar_url,
            ],
            'post_id' => $this->post_id,
            'post_excerpt' => $this->post_excerpt,
            'permalink' => $this->permalink,
            'author_name' => $this->author_name,
            'author_handle' => $this->author_handle,
            'author_avatar_url' => $this->author_avatar_url,
            'text' => $this->text,
            'intent' => $this->intent->value,
            'intent_label' => $this->intent->label(),
            'sentiment' => $this->sentiment->value,
            'status' => $this->status->value,
            'received_at' => $this->received_at->toIso8601String(),
            'read' => $this->read_at !== null,
            'replied_at' => $this->replied_at?->toIso8601String(),
            'reply_text' => $this->reply_text,
        ];
    }
}
