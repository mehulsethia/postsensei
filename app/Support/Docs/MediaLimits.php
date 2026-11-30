<?php

declare(strict_types=1);

namespace App\Support\Docs;

use App\Enums\PostPlatform\ContentType;
use App\Enums\SocialAccount\Platform;
use Illuminate\Support\Number;

/**
 * The media rules page of the docs, read from the same rules the composer and the publishers
 * enforce (ContentType), so the page can never drift from the app. One section per network,
 * anchored by the ids resources/js/lib/docs.ts links to.
 */
final class MediaLimits
{
    /**
     * Section anchor => the platforms it covers. Mirrors MEDIA_LIMITS_ANCHOR in docs.ts.
     *
     * @return array<string, array{label: string, platforms: list<Platform>}>
     */
    public static function sections(): array
    {
        return [
            'linkedin' => ['label' => 'LinkedIn', 'platforms' => [Platform::LinkedIn, Platform::LinkedInPage]],
            'threads' => ['label' => 'Threads', 'platforms' => [Platform::Threads]],
            'x-twitter' => ['label' => 'X', 'platforms' => [Platform::X]],
            'instagram' => ['label' => 'Instagram', 'platforms' => [Platform::Instagram, Platform::InstagramFacebook]],
            'facebook' => ['label' => 'Facebook', 'platforms' => [Platform::Facebook]],
            'tiktok' => ['label' => 'TikTok', 'platforms' => [Platform::TikTok]],
            'youtube' => ['label' => 'YouTube', 'platforms' => [Platform::YouTube]],
            'pinterest' => ['label' => 'Pinterest', 'platforms' => [Platform::Pinterest]],
            'bluesky' => ['label' => 'Bluesky', 'platforms' => [Platform::Bluesky]],
            'mastodon' => ['label' => 'Mastodon', 'platforms' => [Platform::Mastodon]],
            'discord' => ['label' => 'Discord', 'platforms' => [Platform::Discord]],
            'telegram' => ['label' => 'Telegram', 'platforms' => [Platform::Telegram]],
            'google-business-profile' => ['label' => 'Google Business Profile', 'platforms' => [Platform::GoogleBusiness]],
        ];
    }

    /**
     * Every section with its rows, ready for the page.
     *
     * @return array<string, array{label: string, rows: list<array<string, string>>}>
     */
    public static function tables(): array
    {
        return collect(self::sections())
            ->map(fn (array $section): array => ['label' => $section['label'], 'rows' => self::rows($section['platforms'])])
            ->all();
    }

    /**
     * @param  list<Platform>  $platforms
     * @return list<array{type: string, media: string, image: string, video: string, document: string, duration: string, ratio: string}>
     */
    public static function rows(array $platforms): array
    {
        $several = count($platforms) > 1;

        return collect($platforms)
            ->flatMap(fn (Platform $platform): array => array_map(fn (ContentType $type): array => [$platform, $type], ContentType::forPlatform($platform)))
            ->unique(fn (array $pair): string => $pair[1]->value)
            ->map(fn (array $pair): array => [
                'type' => self::typeLabel($pair[0], $pair[1], $several),
                'media' => self::mediaCount($pair[1]),
                'image' => self::size($pair[1]->maxImageBytes(), $pair[1]->supportsImage()),
                'video' => self::size($pair[1]->maxVideoBytes(), $pair[1]->supportsVideo()),
                'document' => self::size($pair[1]->maxDocumentBytes(), $pair[1]->supportsDocument()),
                'duration' => self::duration($pair[1]),
                'ratio' => self::ratio($pair[1]),
            ])
            ->values()
            ->all();
    }

    /** A section covering two ways to connect names the way, so their rows read apart. */
    private static function typeLabel(Platform $platform, ContentType $type, bool $several): string
    {
        if (! $several) {
            return $type->label();
        }

        return "{$type->label()} ({$platform->label()})";
    }

    private static function ratio(ContentType $type): string
    {
        if ($type->maxMediaCount() === 0) {
            return 'Not accepted';
        }

        return $type->aspectRatio() ?? 'Any';
    }

    private static function mediaCount(ContentType $type): string
    {
        if ($type->maxMediaCount() === 0) {
            return 'None';
        }

        if ($type->minMediaCount() > 0) {
            return "{$type->minMediaCount()} to {$type->maxMediaCount()}";
        }

        return "Up to {$type->maxMediaCount()}";
    }

    private static function size(?int $bytes, bool $supported): string
    {
        if (! $supported) {
            return 'Not accepted';
        }

        if ($bytes === null) {
            return 'No limit set';
        }

        return Number::fileSize($bytes, precision: 0);
    }

    private static function duration(ContentType $type): string
    {
        if (! $type->supportsVideo()) {
            return 'Not accepted';
        }

        $seconds = $type->maxVideoDurationSec();

        if ($seconds === null) {
            return 'No limit set';
        }

        if ($seconds < 120) {
            return "{$seconds} s";
        }

        return round($seconds / 60).' min';
    }
}
