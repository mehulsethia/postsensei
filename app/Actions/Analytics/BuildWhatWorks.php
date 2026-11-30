<?php

declare(strict_types=1);

namespace App\Actions\Analytics;

use App\Enums\Analytics\PublicationContentType;
use App\Enums\Insights\HookStyle;
use App\Models\Post;
use App\Models\Workspace;
use App\Models\WorkspaceLabel;
use App\Support\Hashtags;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Insights > What works: the workspace's published posts with numbers, grouped by format,
 * opening, length, label (the workspace's pillars), hashtag and weekday, each group against
 * the overall average. The first surface of the learning loop; Claude reads the same summary
 * through MCP (get-what-works-tool) before drafting.
 */
class BuildWhatWorks
{
    public const array PERIODS = [30, 90, 365];

    public const int DEFAULT_PERIOD = 90;

    /** A group with fewer posts is listed but never called a winner. */
    public const int MIN_POSTS = 2;

    public const int TOP = 8;

    public function __construct(private readonly QueryLatestPublicationSnapshots $snapshots) {}

    /**
     * @return array{period: int, posts: int, average_engagement: float|null, groups: array<string, list<array<string, mixed>>>, findings: list<string>}
     */
    public function execute(Workspace $workspace, string $timezone, int $days = self::DEFAULT_PERIOD): array
    {
        $rows = $this->rows($workspace, $days);
        $average = $rows->isEmpty() ? null : round((float) $rows->avg('engagement'), 1);

        $groups = [
            'format' => $this->group($rows, fn (array $row): array => [$row['format']], $average),
            'hook' => $this->group($rows, fn (array $row): array => [$row['hook']], $average),
            'length' => $this->group($rows, fn (array $row): array => [$row['length']], $average),
            'label' => $this->group($rows, fn (array $row): array => $row['labels'], $average),
            'hashtag' => $this->group($rows, fn (array $row): array => $row['hashtags'], $average),
            'weekday' => $this->group($rows, fn (array $row): array => [CarbonImmutable::parse($row['published_at'])->setTimezone($timezone)->format('l')], $average),
        ];

        return [
            'period' => $days,
            'posts' => $rows->count(),
            'average_engagement' => $average,
            'groups' => $groups,
            'findings' => $this->findings($groups, $average),
        ];
    }

    /**
     * One entry per published post with numbers in the period.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function rows(Workspace $workspace, int $days): Collection
    {
        $end = CarbonImmutable::now('UTC');
        $publications = $this->snapshots->execute($workspace->id, null, $end->subDays($days), $end)
            ->whereNotNull('metric.engagement_count')
            ->get(['publication.id', 'publication.post_id', 'publication.excerpt', 'publication.content_type', 'publication.provider_published_at', 'metric.engagement_count', 'metric.exposure_count']);

        $posts = Post::query()->whereKey($publications->pluck('post_id')->filter()->all())
            ->with('labels:id,name')
            ->get(['id', 'content'])
            ->keyBy('id');

        return $publications->map(function (object $publication) use ($posts): array {
            $post = $posts->get($publication->post_id);
            $text = $this->text($post, $publication->excerpt);

            return [
                'engagement' => (int) $publication->engagement_count,
                'published_at' => (string) $publication->provider_published_at,
                'format' => (PublicationContentType::tryFrom((string) $publication->content_type) ?? PublicationContentType::Unknown)->value,
                'hook' => HookStyle::of(Str::before($text, "\n"))->label(),
                'length' => $this->lengthBucket($text),
                'labels' => $this->labels($post),
                'hashtags' => array_map(fn (string $tag): string => "#{$tag}", Hashtags::extract($text)),
            ];
        });
    }

    private function text(?Post $post, ?string $excerpt): string
    {
        if ($post === null || blank($post->content)) {
            return trim((string) $excerpt);
        }

        $html = str_replace(['</p>', '<br>', '<br/>', '<br />'], "\n", (string) $post->content);

        return trim(html_entity_decode(strip_tags($html)));
    }

    /**
     * @return list<string>
     */
    private function labels(?Post $post): array
    {
        if ($post === null) {
            return [];
        }

        return $post->labels->map(fn (WorkspaceLabel $label): string => $label->name)->values()->all();
    }

    private function lengthBucket(string $text): string
    {
        $length = mb_strlen($text);

        if ($length < 300) {
            return 'Short (under 300 characters)';
        }

        if ($length <= 1200) {
            return 'Medium (300 to 1,200)';
        }

        return 'Long (over 1,200)';
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @param  callable(array<string, mixed>): list<string>  $keys
     * @return list<array{name: string, posts: int, average_engagement: float, lift: float|null, reliable: bool}>
     */
    private function group(Collection $rows, callable $keys, ?float $average): array
    {
        $buckets = [];

        foreach ($rows as $row) {
            foreach ($keys($row) as $key) {
                $buckets[$key][] = $row['engagement'];
            }
        }

        return collect($buckets)
            ->map(fn (array $values, string $name): array => [
                'name' => $name,
                'posts' => count($values),
                'average_engagement' => round(array_sum($values) / count($values), 1),
                'lift' => $this->lift(array_sum($values) / count($values), $average),
                'reliable' => count($values) >= self::MIN_POSTS,
            ])
            ->sortByDesc(fn (array $group): array => [$group['reliable'], $group['average_engagement']])
            ->take(self::TOP)
            ->values()
            ->all();
    }

    private function lift(float $value, ?float $average): ?float
    {
        if ($average === null || $average <= 0.0) {
            return null;
        }

        return round($value / $average, 2);
    }

    /**
     * The best reliable group of each dimension that beats the average, as sentences.
     *
     * @param  array<string, list<array<string, mixed>>>  $groups
     * @return list<string>
     */
    private function findings(array $groups, ?float $average): array
    {
        if ($average === null) {
            return [];
        }

        $intro = [
            'format' => 'Format',
            'hook' => 'Opening',
            'length' => 'Length',
            'label' => 'Label',
            'hashtag' => 'Hashtag',
            'weekday' => 'Day',
        ];

        return collect($groups)
            ->map(fn (array $list, string $dimension): ?string => transform(
                collect($list)->first(fn (array $group): bool => $group['reliable'] && ($group['lift'] ?? 0) > 1.1),
                fn (array $best): string => "{$intro[$dimension]}: \"{$best['name']}\" gets {$best['lift']}x your average engagement ({$best['posts']} posts).",
            ))
            ->filter()
            ->values()
            ->all();
    }
}
