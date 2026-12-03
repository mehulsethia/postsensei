<?php

declare(strict_types=1);

use App\Enums\Intelligence\Ability;
use App\Enums\Intelligence\DraftLength;
use App\Enums\Intelligence\EntryKind;
use App\Enums\Intelligence\Framework;
use App\Enums\Intelligence\Objective;
use App\Enums\Intelligence\RemixMode;
use App\Enums\Intelligence\Sensitivity;
use App\Enums\Intelligence\SourceNetwork;
use App\Enums\Intelligence\TargetPlatform;
use App\Enums\Intelligence\Verification;

/**
 * Laravel's enums mirror the Intelligence service contract (services/intelligence/contracts/v1.json,
 * written by `npm run contract:export`). A value added on one side only fails here.
 */
dataset('contract enums', [
    'abilities' => ['abilities', Ability::class],
    'entry kinds' => ['entry_kinds', EntryKind::class],
    'objectives' => ['objectives', Objective::class],
    'target platforms' => ['target_platforms', TargetPlatform::class],
    'lengths' => ['lengths', DraftLength::class],
    'verifications' => ['verifications', Verification::class],
    'sensitivities' => ['sensitivities', Sensitivity::class],
    'source networks' => ['source_networks', SourceNetwork::class],
    'remix modes' => ['remix_modes', RemixMode::class],
]);

test('Laravel enums match the service contract', function (string $key, string $enum) {
    $contract = json_decode((string) file_get_contents(base_path('services/intelligence/contracts/v1.json')), true, flags: JSON_THROW_ON_ERROR);

    expect(array_map(fn (BackedEnum $case): string => $case->value, $enum::cases()))->toBe($contract[$key]);
})->with('contract enums');

test('Laravel requires words for exactly the kinds the service does', function () {
    $contract = json_decode((string) file_get_contents(base_path('services/intelligence/contracts/v1.json')), true, flags: JSON_THROW_ON_ERROR);
    $requiring = array_values(array_map(fn (EntryKind $kind): string => $kind->value, array_filter(EntryKind::cases(), fn (EntryKind $kind): bool => $kind->requiresTerms())));

    expect($requiring)->toBe($contract['term_list_kinds']);
});

test('Laravel frameworks match the service: keys, names, steps and descriptions', function () {
    $contract = json_decode((string) file_get_contents(base_path('services/intelligence/contracts/v1.json')), true, flags: JSON_THROW_ON_ERROR);

    expect(array_map(fn (Framework $framework): array => [
        'key' => $framework->value,
        'name' => $framework->label(),
        'steps' => $framework->steps(),
        'best_for' => $framework->bestFor(),
    ], Framework::cases()))->toBe($contract['frameworks']);
});
