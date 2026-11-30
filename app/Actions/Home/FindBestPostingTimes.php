<?php

declare(strict_types=1);

namespace App\Actions\Home;

use App\Actions\Analytics\QueryLatestPublicationSnapshots;
use App\Enums\SocialAccount\Platform;
use App\Models\Workspace;
use Carbon\CarbonImmutable;

/**
 * The hours of the week a workspace's posts do best, in the viewer's time zone. With enough
 * history it ranks the workspace's own posts by engagement; without it, it uses the networks'
 * recommended windows for the channels the workspace has.
 */
class FindBestPostingTimes
{
    /** Published posts needed before the workspace's own history is trusted. */
    public const int MIN_POSTS = 8;

    public const int LOOKBACK_DAYS = 90;

    public function __construct(private readonly QueryLatestPublicationSnapshots $snapshots) {}

    /**
     * @return array{source: 'history'|'recommended', slots: list<array{weekday: int, hour: int}>}
     */
    public function execute(Workspace $workspace, string $timezone, int $count = 3): array
    {
        $end = CarbonImmutable::now('UTC');
        $rows = $this->snapshots->execute($workspace->id, null, $end->subDays(self::LOOKBACK_DAYS), $end)
            ->whereNotNull('publication.provider_published_at')
            ->get(['publication.provider_published_at', 'metric.engagement_count']);

        if ($rows->count() < self::MIN_POSTS) {
            return ['source' => 'recommended', 'slots' => $this->recommended($workspace, $count)];
        }

        $slots = $rows
            ->groupBy(function (object $row) use ($timezone): string {
                $local = CarbonImmutable::parse($row->provider_published_at, 'UTC')->setTimezone($timezone);

                return "{$local->dayOfWeek}:{$local->hour}";
            })
            ->map(fn ($group, string $key): array => [
                'weekday' => (int) explode(':', $key)[0],
                'hour' => (int) explode(':', $key)[1],
                'score' => $group->avg(fn (object $row): float => (float) $row->engagement_count),
            ])
            ->sortByDesc('score')
            ->take($count)
            ->map(fn (array $slot): array => ['weekday' => $slot['weekday'], 'hour' => $slot['hour']])
            ->values()
            ->all();

        return ['source' => 'history', 'slots' => $slots];
    }

    /**
     * @return list<array{weekday: int, hour: int}>
     */
    private function recommended(Workspace $workspace, int $count): array
    {
        return collect($this->mainPlatform($workspace)->recommendedPostingWindows())
            ->take($count)
            ->map(fn (array $window): array => ['weekday' => (int) $window[0], 'hour' => (int) $window[1]])
            ->values()
            ->all();
    }

    /** The network the workspace has most channels on, LinkedIn before any channel is connected. */
    private function mainPlatform(Workspace $workspace): Platform
    {
        $value = $workspace->socialAccounts()->pluck('platform')
            ->countBy(fn (Platform $platform): string => $platform->value)
            ->sortDesc()
            ->keys()
            ->first();

        if (blank($value)) {
            return Platform::LinkedIn;
        }

        return Platform::from((string) $value);
    }
}
