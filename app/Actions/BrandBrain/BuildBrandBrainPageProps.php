<?php

declare(strict_types=1);

namespace App\Actions\BrandBrain;

use App\Enums\Intelligence\DraftLength;
use App\Enums\Intelligence\EntryKind;
use App\Enums\Intelligence\Framework;
use App\Enums\Intelligence\Objective;
use App\Enums\Intelligence\TargetPlatform;
use App\Exceptions\Intelligence\IntelligenceException;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Intelligence\IntelligenceClient;
use Illuminate\Support\Arr;

/**
 * Props of the Brand Brain page (Create > Brand Brain). Every read goes to the Intelligence
 * service for the user's current workspace; when the service is down the page still renders
 * and says so instead of failing.
 */
class BuildBrandBrainPageProps
{
    /**
     * @return array<string, mixed>
     */
    public static function execute(IntelligenceClient $client, User $user, Workspace $workspace, ?string $requestedBrandId): array
    {
        $props = [
            'unavailable' => false,
            'brands' => [],
            'brand' => null,
            'changes' => null,
            'generations' => [],
            'usage' => null,
            'people' => [],
            'can' => [
                'manage' => $user->can('manageBrandBrain', $workspace),
                'generate' => $user->can('generateBrandDrafts', $workspace),
            ],
            'options' => self::options(),
        ];

        try {
            $brands = $client->brands($user, $workspace);
            $props['brands'] = $brands;
            $selectedId = self::selectedBrandId($brands, $requestedBrandId);

            if ($selectedId !== null) {
                $props['brand'] = $client->brand($user, $workspace, $selectedId);
                $props['changes'] = $client->brandChanges($user, $workspace, $selectedId);
                $props['generations'] = $client->generations($user, $workspace, $selectedId);
            }

            $props['usage'] = $client->usage($user, $workspace);
        } catch (IntelligenceException $exception) {
            if (! $exception->isUnavailable()) {
                throw $exception;
            }

            $props['unavailable'] = true;
        }

        $props['people'] = self::people($workspace, $props);

        return $props;
    }

    /**
     * The requested brand when it is in this workspace, else the first active one.
     *
     * @param  list<array<string, mixed>>  $brands
     */
    private static function selectedBrandId(array $brands, ?string $requestedBrandId): ?string
    {
        $requested = collect($brands)->firstWhere('id', $requestedBrandId);

        if ($requested !== null) {
            return (string) data_get($requested, 'id');
        }

        $first = collect($brands)->firstWhere('status', 'active') ?? Arr::first($brands);

        if ($first === null) {
            return null;
        }

        return (string) data_get($first, 'id');
    }

    /**
     * Names for the user ids the service returns (who supplied, approved, generated), limited
     * to people of this workspace's account so an id can never reveal anyone else.
     *
     * @param  array<string, mixed>  $props
     * @return array<string, string>
     */
    private static function people(Workspace $workspace, array $props): array
    {
        $ids = collect([
            ...Arr::pluck((array) data_get($props, 'brand.entries', []), 'supplied_by'),
            ...Arr::pluck((array) data_get($props, 'brand.entries', []), 'approved_by'),
            ...Arr::pluck((array) data_get($props, 'changes.versions', []), 'supplied_by'),
            ...Arr::pluck((array) data_get($props, 'changes.events', []), 'actor_id'),
            ...Arr::pluck((array) data_get($props, 'brands', []), 'created_by'),
        ])->filter()->unique()->values();

        if ($ids->isEmpty()) {
            return [];
        }

        return User::query()
            ->where('account_id', $workspace->account_id)
            ->whereIn('id', $ids)
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * The choices the page offers, in the viewer's language. The enums' own labels stay
     * English: they are part of the Intelligence contract and the AI prompts.
     *
     * @return array<string, list<array<string, mixed>>>
     */
    public static function options(): array
    {
        return [
            'kinds' => array_map(fn (EntryKind $kind): array => [
                'value' => $kind->value,
                'label' => __("brand_brain.kinds.{$kind->value}.label"),
                'description' => __("brand_brain.kinds.{$kind->value}.description"),
                'takes_terms' => $kind->takesTerms(),
                'requires_terms' => $kind->requiresTerms(),
            ], EntryKind::cases()),
            'objectives' => array_map(fn (Objective $objective): array => ['value' => $objective->value, 'label' => __("brand_brain.objectives.{$objective->value}")], Objective::cases()),
            'platforms' => array_map(fn (TargetPlatform $platform): array => ['value' => $platform->value, 'label' => __("brand_brain.platforms.{$platform->value}")], TargetPlatform::cases()),
            'lengths' => array_map(fn (DraftLength $length): array => ['value' => $length->value, 'label' => __("brand_brain.lengths.{$length->value}")], DraftLength::cases()),
            'frameworks' => array_map(fn (Framework $framework): array => $framework->toTranslatedOption(), Framework::cases()),
        ];
    }
}
