<?php

declare(strict_types=1);

namespace App\Support\Remix;

use App\Enums\Intelligence\SourceNetwork;
use App\Enums\Media\Type;
use Illuminate\Support\Str;

/**
 * A post someone published, read for Create > Remix: who wrote it, its text and its media.
 * Every field comes from the network or the page and is untrusted.
 */
final readonly class SourcePost
{
    public const int MAX_TEXT = 10000;

    /**
     * @param  list<SourceMedia>  $media
     */
    public function __construct(
        public SourceNetwork $network,
        public ?string $url,
        public string $authorName,
        public string $authorHandle,
        public string $text,
        public array $media = [],
    ) {}

    public static function make(SourceNetwork $network, ?string $url, string $authorName, string $authorHandle, string $text, array $media = []): self
    {
        return new self(
            $network,
            $url,
            Str::limit(trim($authorName), 200, ''),
            Str::limit(ltrim(trim($authorHandle), '@'), 200, ''),
            Str::limit(trim(html_entity_decode($text, ENT_QUOTES | ENT_HTML5)), self::MAX_TEXT, ''),
            $media,
        );
    }

    public function hasText(): bool
    {
        return filled($this->text);
    }

    /**
     * What the media is, in words, for the model that never sees it: "2 images, 1 video", then
     * the author's own descriptions.
     */
    public function mediaNotes(): string
    {
        $images = collect($this->media)->where('type', Type::Image)->count();
        $videos = collect($this->media)->where('type', Type::Video)->count();
        $counts = collect(['image' => $images, 'video' => $videos])
            ->filter(fn (int $count): bool => $count > 0)
            ->map(fn (int $count, string $kind): string => "{$count} ".Str::plural($kind, $count))
            ->implode(', ');
        $alts = collect($this->media)->pluck('alt')->filter()->map(fn (string $alt): string => "\"{$alt}\"")->implode('; ');

        return Str::limit(collect([$counts, $alts])->filter()->implode('. '), 2000, '');
    }

    /**
     * @return array{network: string, url: string|null, author_name: string, author_handle: string, text: string, media_notes: string}
     */
    public function toArray(): array
    {
        return [
            'network' => $this->network->value,
            'url' => $this->url,
            'author_name' => $this->authorName,
            'author_handle' => $this->authorHandle,
            'text' => $this->text,
            'media_notes' => $this->mediaNotes(),
        ];
    }
}
