<?php

declare(strict_types=1);

namespace App\Actions\Media\Library;

use App\Enums\Media\Source;
use App\Enums\Post\Status as PostStatus;
use App\Models\Post;
use App\Models\Workspace;

/**
 * Where library files are used: posts keep their own copies, and each copy remembers the
 * library file it came from (`source: library`, `source_meta.library_asset_id`).
 */
class LibraryUsage
{
    /**
     * Per library file id: how many posts use it, and the furthest status among them
     * (published, then scheduled, then draft).
     *
     * @return array<string, array{posts: int, status: string}>
     */
    public static function forWorkspace(Workspace $workspace): array
    {
        $usage = [];

        Post::query()->whereBelongsTo($workspace)
            ->whereJsonContains('media', [['source' => Source::Library->value]])
            ->select(['id', 'status', 'media'])
            ->lazyById()
            ->each(function (Post $post) use (&$usage): void {
                $ids = collect($post->media ?? [])
                    ->where('source', Source::Library->value)
                    ->pluck('source_meta.library_asset_id')
                    ->filter()
                    ->unique();

                foreach ($ids as $id) {
                    $current = data_get($usage, "{$id}.status");
                    $usage[$id] = [
                        'posts' => (int) data_get($usage, "{$id}.posts", 0) + 1,
                        'status' => self::furthest($current, $post->status),
                    ];
                }
            });

        return $usage;
    }

    private static function furthest(?string $current, PostStatus $status): string
    {
        $rank = fn (?string $value): int => match ($value) {
            PostStatus::Published->value => 3,
            PostStatus::Scheduled->value, PostStatus::Publishing->value, PostStatus::PendingApproval->value => 2,
            PostStatus::Draft->value, PostStatus::Failed->value => 1,
            null => 0,
        };

        if ($rank($status->value) > $rank($current)) {
            return $status->value;
        }

        return (string) $current;
    }
}
