<?php

declare(strict_types=1);

namespace App\Support\Carousel;

use App\Enums\Carousel\ThreadSource;

/**
 * The author's posts of a thread, in order, with the author's profile photo and verified badge.
 * Read from the network to fill the carousel editor (or Claude's answer); only the photos are
 * kept, as temporary uploads. `avatarUrl` is where the network serves the profile photo;
 * `avatarPath` is where the app already stored it (a connected channel's avatar); `avatarId`
 * is the upload ImportThread copied it into.
 */
final readonly class ImportedThread
{
    /**
     * @param  list<ThreadPost>  $posts
     */
    public function __construct(
        public ThreadSource $source,
        public string $authorName,
        public string $authorHandle,
        public string $url,
        public array $posts,
        public ?string $avatarUrl = null,
        public bool $verified = false,
        public ?string $avatarId = null,
        public ?string $avatarPath = null,
    ) {}

    /**
     * @param  list<ThreadPost>  $posts
     */
    public function withPosts(array $posts): self
    {
        return new self($this->source, $this->authorName, $this->authorHandle, $this->url, $posts, $this->avatarUrl, $this->verified, $this->avatarId, $this->avatarPath);
    }

    /** The thread with its author's profile photo copied into a workspace upload. */
    public function withAvatarId(?string $avatarId): self
    {
        return new self($this->source, $this->authorName, $this->authorHandle, $this->url, $this->posts, $this->avatarUrl, $this->verified, $avatarId, $this->avatarPath);
    }

    /**
     * @return list<string>
     */
    public function texts(): array
    {
        return array_map(fn (ThreadPost $post): string => $post->text, $this->posts);
    }

    /** The thread as one text, a blank line between posts: the post's caption in the composer. */
    public function caption(): string
    {
        return implode("\n\n", $this->texts());
    }
}
