<?php

declare(strict_types=1);

namespace App\Services\Inbox;

use Carbon\CarbonImmutable;

/**
 * One message as a network reports it, before it is stored.
 */
final readonly class IncomingMessage
{
    /**
     * @param  array<string, mixed>|null  $replyContext
     */
    public function __construct(
        public string $remoteId,
        public string $text,
        public CarbonImmutable $receivedAt,
        public ?string $remotePostId = null,
        public ?string $authorName = null,
        public ?string $authorHandle = null,
        public ?string $authorAvatarUrl = null,
        public ?string $permalink = null,
        public ?string $postExcerpt = null,
        public ?array $replyContext = null,
    ) {}
}
