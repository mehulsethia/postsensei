<?php

declare(strict_types=1);

namespace App\Enums\Intelligence;

/**
 * What one call to the Intelligence service may do. Mirrors `ABILITIES` in
 * services/intelligence/src/contracts/v1.ts (IntelligenceContractTest keeps them equal).
 * Each assertion carries only the ability its call needs.
 */
enum Ability: string
{
    case BrandRead = 'brand.read';
    case BrandWrite = 'brand.write';
    case DraftGenerate = 'draft.generate';
    case BudgetManage = 'budget.manage';
    case ContextExport = 'context.export';

    /** Deletes everything the service keeps for a deleted workspace (`PurgeIntelligenceWorkspace`). */
    case WorkspacePurge = 'workspace.purge';

    /** The workspace policy ability a user needs before Laravel mints this one. */
    public function policyAbility(): string
    {
        return match ($this) {
            self::BrandRead => 'viewBrandBrain',
            self::BrandWrite => 'manageBrandBrain',
            self::DraftGenerate => 'generateBrandDrafts',
            self::BudgetManage => 'manageBrandBrain',
            self::ContextExport => 'generateBrandDrafts',
            self::WorkspacePurge => 'delete',
        };
    }
}
