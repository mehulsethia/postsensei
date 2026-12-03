<?php

declare(strict_types=1);

namespace App\Actions\Remix;

use App\Http\Resources\App\MediaResource;
use App\Models\Workspace;
use App\Support\Remix\SourcePost;

/**
 * What Create > Remix shows for a source post, from a link, a screenshot or a saved post: the
 * post, and its media imported as temporary uploads the composer can take.
 */
class BuildRemixSourceResponse
{
    /**
     * @return array{source: array<string, mixed>, has_text: bool, media: list<array<string, mixed>>, media_count: int}
     */
    public static function execute(Workspace $workspace, SourcePost $post): array
    {
        $imported = ImportSourceMedia::execute($workspace, $post);

        return [
            'source' => $post->toArray(),
            'has_text' => $post->hasText(),
            'media' => array_map(fn (array $item): array => [
                ...(new MediaResource($item['media']))->resolve(),
                'original_type' => $item['original_type'],
            ], $imported),
            'media_count' => count($post->media),
        ];
    }
}
