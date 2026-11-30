<?php

declare(strict_types=1);

namespace App\Actions\Post\Queue;

use App\Enums\Post\Status as PostStatus;
use App\Models\Post;
use App\Models\SocialAccount;
use App\Models\User;
use App\Models\Workspace;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

/**
 * The Queue view of Publish: every channel's upcoming posts and free posting times on one
 * timeline. Posts created together for several channels (one post group) at the same time
 * read as one row with their channels' avatars; free times of several channels at the same
 * instant read as one free slot. Days are calendar days of the viewer's time zone.
 */
class BuildSharedQueue
{
    public const int MIN_DAYS = 14;

    public const int MAX_DAYS = 60;

    /** Statuses of a post that is going out or waiting to. */
    private const array UPCOMING = [PostStatus::Scheduled, PostStatus::PendingApproval, PostStatus::Publishing];

    /**
     * @param  list<string>  $channelIds  narrows to these channels; empty means all
     * @return array{days: list<array{date: string, rows: list<array<string, mixed>>}>, channels: list<array<string, mixed>>, until: string}
     */
    public function execute(Workspace $workspace, User $viewer, string $timezone, int $days, array $channelIds = []): array
    {
        $until = CarbonImmutable::now($timezone)->startOfDay()->addDays($days);
        $channels = $workspace->socialAccounts()
            ->when(filled($channelIds), fn (Builder $query): Builder => $query->whereIn('id', $channelIds))
            ->get();
        $approver = $viewer->can('approvePosts', $workspace);

        $posts = Post::query()->whereBelongsTo($workspace)
            ->whereIn('status', self::UPCOMING)
            ->whereIn('social_account_id', $channels->pluck('id'))
            ->whereBetween('scheduled_at', [now(), $until->utc()])
            ->when(! $approver, fn (Builder $query): Builder => $query->visiblePendingApprovalsFor($viewer))
            ->orderBy('scheduled_at')
            ->get();

        $rows = [...$this->postRows($posts, $channels), ...$this->slotRows($posts, $channels, $until)];
        usort($rows, fn (array $a, array $b): int => [$a['at'], $a['kind'] === 'slot'] <=> [$b['at'], $b['kind'] === 'slot']);

        $byDay = collect($rows)->groupBy(fn (array $row): string => CarbonImmutable::parse($row['at'])->setTimezone($timezone)->toDateString());

        return [
            'days' => $byDay->map(fn ($dayRows, string $date): array => ['date' => $date, 'rows' => $dayRows->values()->all()])->values()->all(),
            'channels' => $channels->map(fn (SocialAccount $channel): array => $this->channel($channel))->values()->all(),
            'until' => $until->toDateString(),
        ];
    }

    /**
     * @param  Collection<int, Post>  $posts
     * @param  Collection<int, SocialAccount>  $channels
     * @return list<array<string, mixed>>
     */
    private function postRows(Collection $posts, Collection $channels): array
    {
        $byId = $channels->keyBy('id');

        return $posts
            ->groupBy(fn (Post $post): string => ($post->post_group_id ?? $post->id).'@'.$post->scheduled_at->getTimestamp())
            ->map(function ($group) use ($byId): array {
                /** @var Post $first */
                $first = $group->first();

                return [
                    'kind' => 'post',
                    'at' => $first->scheduled_at->utc()->toIso8601String(),
                    'post_id' => $first->id,
                    'status' => $first->status->value,
                    'excerpt' => Str::limit(trim(strip_tags(str_replace(['</p>', '<br>'], ' ', (string) $first->content))), 110),
                    'channels' => $group
                        ->map(fn (Post $post): ?array => transform($byId->get($post->social_account_id), fn (SocialAccount $channel): array => $this->channel($channel)))
                        ->filter()
                        ->values()
                        ->all(),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Free posting times: each channel's slots not held by one of its posts, merged per instant.
     *
     * @param  Collection<int, Post>  $posts
     * @param  Collection<int, SocialAccount>  $channels
     * @return list<array<string, mixed>>
     */
    private function slotRows(Collection $posts, Collection $channels, CarbonImmutable $until): array
    {
        $held = $posts->mapWithKeys(fn (Post $post): array => ["{$post->social_account_id}@{$post->scheduled_at->getTimestamp()}" => true]);
        $slots = [];

        foreach ($channels as $channel) {
            if ($channel->posting_schedule === null) {
                continue;
            }

            foreach ($channel->posting_schedule->slotsBetween(now()->addMinute(), $until->utc(), $channel->timezone) as $slot) {
                if ($held->has("{$channel->id}@{$slot->getTimestamp()}")) {
                    continue;
                }

                $at = $slot->utc()->toIso8601String();
                $slots[$at] ??= ['kind' => 'slot', 'at' => $at, 'channels' => []];
                $slots[$at]['channels'][] = $this->channel($channel);
            }
        }

        return array_values($slots);
    }

    /**
     * @return array{id: string, platform: string, name: string, display_label: string, username: string|null, avatar_url: string|null, status: string}
     */
    private function channel(SocialAccount $channel): array
    {
        return [
            'id' => $channel->id,
            'platform' => $channel->platform->value,
            'name' => (string) $channel->display_name,
            'display_label' => (string) $channel->display_label,
            'username' => $channel->username,
            'avatar_url' => $channel->avatar_url,
            'status' => $channel->status->value,
        ];
    }
}
