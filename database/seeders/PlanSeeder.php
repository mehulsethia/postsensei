<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Plan\Slug;
use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        Plan::updateOrCreate(
            ['slug' => Slug::Socials],
            [
                'name' => 'Socials',
                'dodo_monthly_product_id' => env('DODO_SOCIALS_MONTHLY_PRODUCT'),
                'dodo_yearly_product_id' => env('DODO_SOCIALS_YEARLY_PRODUCT'),
                'workspace_limit' => 1,
                'sort' => 1,
                'is_archived' => false,
            ],
        );

        Plan::updateOrCreate(
            ['slug' => Slug::Workspaces],
            [
                'name' => 'Workspaces',
                'dodo_monthly_product_id' => env('DODO_WORKSPACES_MONTHLY_PRODUCT'),
                'dodo_yearly_product_id' => env('DODO_WORKSPACES_YEARLY_PRODUCT'),
                'workspace_limit' => null,
                'sort' => 2,
                'is_archived' => false,
            ],
        );

        Plan::updateOrCreate(
            ['slug' => Slug::Workspace],
            [
                'name' => 'Workspace',
                'dodo_monthly_product_id' => env('DODO_WORKSPACE_MONTHLY_PRODUCT'),
                'dodo_yearly_product_id' => env('DODO_WORKSPACE_YEARLY_PRODUCT'),
                'workspace_limit' => 1,
                'sort' => 3,
                'is_archived' => true,
            ],
        );
    }
}
