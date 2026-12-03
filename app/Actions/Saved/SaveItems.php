<?php

declare(strict_types=1);

namespace App\Actions\Saved;

use App\Enums\Intelligence\SourceNetwork;
use App\Enums\Media\Type;
use App\Enums\Saved\CaptureSource;
use App\Jobs\Saved\CopySavedItemImages;
use App\Models\SavedItem;
use App\Models\User;
use App\Models\Workspace;
use App\Support\Remix\SourcePost;
use App\Support\Saved\SavedUrl;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;

/**
 * Saves posts to Create > Saved: the only writer of `saved_items` (DECISIONS.md 027). A post
 * already saved in the workspace (same link once tracking params are dropped) is counted as a
 * duplicate, and what this capture found refreshes it (a fuller text, a corrected author, new
 * images); an empty field never wipes what was there, and its idea and who saved it stay. Every field is untrusted: cut to its limit, media kept to https
 * links, four images and one video, as Remix imports them.
 */
class SaveItems
{
    public const int MAX_IMAGES = 4;

    public const int MAX_VIDEOS = 1;

    /**
     * @param  list<array<string, mixed>>  $items  Validated: `network`, `url`, `author_name`, `author_handle`, `text`, `posted_at`, `media`.
     * @return array{created: list<SavedItem>, duplicates: int, updated: int}
     */
    public static function execute(Workspace $workspace, ?User $user, CaptureSource $via, array $items): array
    {
        $created = [];
        $duplicates = 0;
        $updated = 0;
        $seen = [];

        foreach ($items as $item) {
            $url = (string) data_get($item, 'url');
            $hash = SavedUrl::hash($url);

            if (in_array($hash, $seen, true)) {
                $duplicates++;

                continue;
            }

            $existing = $workspace->savedItems()->where('url_hash', $hash)->first();

            if ($existing !== null) {
                $seen[] = $hash;
                $duplicates++;

                if (self::refresh($existing, $item)) {
                    $updated++;
                }

                continue;
            }

            $seen[] = $hash;
            $saved = self::create($workspace, $user, $via, $item, $url, $hash);

            if ($saved === null) {
                $duplicates++;

                continue;
            }

            $created[] = $saved;
            CopySavedItemImages::dispatch($saved);
        }

        return ['created' => $created, 'duplicates' => $duplicates, 'updated' => $updated];
    }

    /**
     * Takes the fields this capture found that differ from what is stored; an empty one keeps
     * the stored value. Images count as new only when their addresses differ without the query
     * (networks re-sign image links on every page load), and only then are they copied again.
     * Returns whether anything changed; an unchanged post is not written at all.
     *
     * @param  array<string, mixed>  $item
     */
    private static function refresh(SavedItem $existing, array $item): bool
    {
        $name = Str::limit(trim((string) data_get($item, 'author_name')), 200, '');
        $text = Str::limit(trim((string) data_get($item, 'text')), SourcePost::MAX_TEXT, '');
        $media = self::media((array) data_get($item, 'media', []));
        $changes = [];

        if (filled($name)) {
            $changes['author_name'] = $name;
            $changes['author_handle'] = Str::limit(ltrim(trim((string) data_get($item, 'author_handle')), '@'), 200, '');
        }

        if (filled($text)) {
            $changes['text'] = $text;
        }

        $changes = array_filter($changes, fn (string $value, string $field): bool => $existing->getAttribute($field) !== $value, ARRAY_FILTER_USE_BOTH);
        $newMedia = filled($media) && self::mediaUrls($media) !== self::mediaUrls((array) $existing->media);

        if ($newMedia) {
            $existing->deleteStoredMedia();
            $changes['media'] = $media;
        }

        if (blank($changes)) {
            return false;
        }

        $existing->update($changes);

        if ($newMedia) {
            CopySavedItemImages::dispatch($existing);
        }

        return true;
    }

    /**
     * @param  array<int, mixed>  $media
     * @return list<string|null>
     */
    private static function mediaUrls(array $media): array
    {
        return array_map(fn (mixed $entry): ?string => transform(data_get($entry, 'url'), fn (string $url): string => Str::before($url, '?')), array_values($media));
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private static function create(Workspace $workspace, ?User $user, CaptureSource $via, array $item, string $url, string $hash): ?SavedItem
    {
        try {
            return $workspace->savedItems()->create([
                'user_id' => $user?->id,
                'network' => SourceNetwork::from((string) data_get($item, 'network')),
                'source_url' => Str::limit($url, 2048, ''),
                'url_hash' => $hash,
                'author_name' => Str::limit(trim((string) data_get($item, 'author_name')), 200, ''),
                'author_handle' => Str::limit(ltrim(trim((string) data_get($item, 'author_handle')), '@'), 200, ''),
                'text' => Str::limit(trim((string) data_get($item, 'text')), SourcePost::MAX_TEXT, ''),
                'media' => self::media((array) data_get($item, 'media', [])),
                'posted_at' => data_get($item, 'posted_at'),
                'captured_via' => $via,
            ]);
        } catch (UniqueConstraintViolationException) {
            // Saved at the same moment by another request.
            return null;
        }
    }

    /**
     * @param  array<int, mixed>  $media
     * @return list<array{type: string, url: string|null, poster_url: string|null, alt: string, stored_path: null}>
     */
    private static function media(array $media): array
    {
        $kept = [];
        $images = 0;
        $videos = 0;

        foreach ($media as $entry) {
            $type = Type::tryFrom((string) data_get($entry, 'type'));
            $url = self::httpsOrNull(data_get($entry, 'url'));
            $posterUrl = self::httpsOrNull(data_get($entry, 'poster_url'));

            if ($type === Type::Image && $url !== null && $images < self::MAX_IMAGES) {
                $images++;
                $kept[] = self::entry($type, $url, null, (array) $entry);

                continue;
            }

            if ($type === Type::Video && ($url !== null || $posterUrl !== null) && $videos < self::MAX_VIDEOS) {
                $videos++;
                $kept[] = self::entry($type, $url, $posterUrl, (array) $entry);
            }
        }

        return $kept;
    }

    /**
     * @return array{type: string, url: string|null, poster_url: string|null, alt: string, stored_path: null}
     */
    private static function entry(Type $type, ?string $url, ?string $posterUrl, array $entry): array
    {
        return [
            'type' => $type->value,
            'url' => $url,
            'poster_url' => $posterUrl,
            'alt' => Str::limit(trim((string) data_get($entry, 'alt', '')), 1000, ''),
            'stored_path' => null,
        ];
    }

    /** `$url` comes from a decoded request payload, so its type is not known yet. */
    private static function httpsOrNull(mixed $url): ?string
    {
        if (! is_string($url) || ! Str::startsWith($url, 'https://') || mb_strlen($url) > 2048) {
            return null;
        }

        return $url;
    }
}
