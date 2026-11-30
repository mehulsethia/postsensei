<?php

declare(strict_types=1);

namespace App\Actions\Home;

use App\Actions\Analytics\BuildWorkspaceAnalyticsReport;
use App\Dto\Analytics\DateRange;
use App\Enums\Post\Status as PostStatus;
use App\Enums\SocialAccount\Status as AccountStatus;
use App\Models\InboxMessage;
use App\Models\Post;
use App\Models\User;
use App\Models\Workspace;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

/**
 * Home: what needs the user today, how full the schedule is, and how the brand is doing. Every
 * date is a calendar day of the user's own time zone. The analytics parts are slow and are
 * sent as deferred props by the controller.
 */
class BuildHomePageProps
{
    public const int RUNWAY_DAYS = 14;

    public const int WINNERS = 3;

    public const int WINNER_DAYS = 90;

    /** Statuses of a post that is going out or waiting to. */
    private const array UPCOMING = [PostStatus::Scheduled, PostStatus::PendingApproval, PostStatus::Publishing];

    public function __construct(
        private readonly BuildWorkspaceAnalyticsReport $report,
        private readonly FindBestPostingTimes $bestTimes,
    ) {}

    /**
     * @return array{pending_approvals: int, failed: int, reconnect: int, inbox: int}
     */
    public function attention(User $user, Workspace $workspace): array
    {
        $approver = $user->can('approvePosts', $workspace);

        return [
            'pending_approvals' => Post::query()->whereBelongsTo($workspace)
                ->where('status', PostStatus::PendingApproval)
                ->when(! $approver, fn (Builder $query): Builder => $query->approvalRequestedBy($user))
                ->count(),
            'failed' => Post::query()->whereBelongsTo($workspace)->failed()->count(),
            'reconnect' => $workspace->socialAccounts()->where('status', '!=', AccountStatus::Connected)->count(),
            'inbox' => InboxMessage::query()->whereBelongsTo($workspace)->awaitingReply()->count(),
        ];
    }

    /**
     * One entry per day of the next two weeks with the number of posts waiting to go out.
     *
     * @return array{days: list<array{date: string, posts: int}>, filled: int, total: int}
     */
    public function runway(Workspace $workspace, string $timezone): array
    {
        $today = CarbonImmutable::now($timezone)->startOfDay();
        $counts = $this->upcomingBetween($workspace, $today, $today->addDays(self::RUNWAY_DAYS))
            ->countBy(fn (Post $post): string => $post->scheduled_at->setTimezone($timezone)->toDateString());

        $days = collect(range(0, self::RUNWAY_DAYS - 1))
            ->map(fn (int $offset): array => [
                'date' => $today->addDays($offset)->toDateString(),
                'posts' => (int) $counts->get($today->addDays($offset)->toDateString(), 0),
            ])
            ->all();

        return [
            'days' => $days,
            'filled' => collect($days)->filter(fn (array $day): bool => $day['posts'] > 0)->count(),
            'total' => (int) $counts->sum(),
        ];
    }

    /**
     * Posts of today and tomorrow, in time order, whatever their state.
     *
     * @return array{today: list<array<string, mixed>>, tomorrow: list<array<string, mixed>>}
     */
    public function upcoming(Workspace $workspace, string $timezone): array
    {
        $today = CarbonImmutable::now($timezone)->startOfDay();
        $posts = Post::query()->whereBelongsTo($workspace)
            ->whereNotNull('scheduled_at')
            ->whereBetween('scheduled_at', [$today->utc(), $today->addDays(2)->utc()])
            ->where('status', '!=', PostStatus::Draft)
            ->orderBy('scheduled_at')
            ->limit(40)
            ->get();

        $grouped = $posts->groupBy(fn (Post $post): string => $post->scheduled_at->setTimezone($timezone)->toDateString());

        return [
            'today' => $this->postRows($grouped->get($today->toDateString(), new Collection)->all()),
            'tomorrow' => $this->postRows($grouped->get($today->addDay()->toDateString(), new Collection)->all()),
        ];
    }

    /**
     * The last seven days against the seven before: posts, followers and the best post.
     *
     * @return array<string, mixed>
     */
    public function week(Workspace $workspace, string $timezone): array
    {
        $report = $this->report->execute($workspace, $this->lastDays(7, $timezone));

        return [
            'posts' => data_get($report, 'summary.posts'),
            'followers' => data_get($report, 'summary.followers.change'),
            'engagement_rate' => data_get($report, 'summary.engagement_rate'),
            'best' => data_get($report, 'top_posts.reactions.0'),
        ];
    }

    /**
     * The strongest posts of the last 90 days, to post again or repurpose.
     *
     * @return list<array<string, mixed>>
     */
    public function winners(Workspace $workspace, string $timezone): array
    {
        $report = $this->report->execute($workspace, $this->lastDays(self::WINNER_DAYS, $timezone));

        return array_slice((array) data_get($report, 'top_posts.reactions', []), 0, self::WINNERS);
    }

    /**
     * @return array{source: string, slots: list<array{weekday: int, hour: int}>}
     */
    public function bestTimes(Workspace $workspace, string $timezone): array
    {
        return $this->bestTimes->execute($workspace, $timezone);
    }

    private function lastDays(int $days, string $timezone): DateRange
    {
        $today = CarbonImmutable::now($timezone)->startOfDay();

        return new DateRange($today->subDays($days - 1), $today, CarbonImmutable::now('UTC')->startOfDay(), $timezone);
    }

    /**
     * @return Collection<int, Post>
     */
    private function upcomingBetween(Workspace $workspace, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return Post::query()->whereBelongsTo($workspace)
            ->whereIn('status', self::UPCOMING)
            ->whereBetween('scheduled_at', [$from->utc(), $to->utc()])
            ->get(['id', 'scheduled_at']);
    }

    /**
     * @param  list<Post>  $posts
     * @return list<array<string, mixed>>
     */
    private function postRows(array $posts): array
    {
        return array_map(fn (Post $post): array => [
            'id' => $post->id,
            'scheduled_at' => $post->scheduled_at->toIso8601String(),
            'status' => $post->status->value,
            'excerpt' => Str::limit(trim(strip_tags(str_replace(['</p>', '<br>'], ' ', (string) $post->content))), 90),
            'platform' => $post->platform?->value,
            'account_name' => $post->platform_name,
            'account_avatar' => $post->platform_avatar,
        ], $posts);
    }
}
