<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Actions\BrandBrain\BuildBrandBrainPageProps;
use App\Exceptions\Intelligence\IntelligenceException;
use App\Http\Controllers\Concerns\HandlesIntelligenceErrors;
use App\Http\Requests\App\BrandBrain\StoreBrandRequest;
use App\Http\Requests\App\BrandBrain\UpdateBrandBudgetRequest;
use App\Http\Requests\App\BrandBrain\UpdateBrandRequest;
use App\Services\Intelligence\IntelligenceClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BrandBrainController extends Controller
{
    use HandlesIntelligenceErrors;

    public function __construct(private IntelligenceClient $client) {}

    public function index(Request $request): Response
    {
        $workspace = $request->user()->currentWorkspace;

        $this->authorize('viewBrandBrain', $workspace);

        $brandId = $request->query('brand');

        return Inertia::render('create/BrandBrain', BuildBrandBrainPageProps::execute(
            $this->client,
            $request->user(),
            $workspace,
            is_string($brandId) ? $brandId : null,
        ));
    }

    public function store(StoreBrandRequest $request): RedirectResponse
    {
        try {
            $brand = $this->client->createBrand($request->user(), $request->user()->currentWorkspace, $request->validated());
        } catch (IntelligenceException $exception) {
            return $this->backWithIntelligenceError($exception);
        }

        return redirect()
            ->route('app.create.brand.index', ['brand' => data_get($brand, 'id')])
            ->with('flash.success', __('brand_brain.flash.brand_created'));
    }

    public function update(UpdateBrandRequest $request, string $brand): RedirectResponse
    {
        try {
            $this->client->updateBrand($request->user(), $request->user()->currentWorkspace, $brand, $request->validated());
        } catch (IntelligenceException $exception) {
            return $this->backWithIntelligenceError($exception);
        }

        return back()->with('flash.success', __('brand_brain.flash.brand_saved'));
    }

    public function budget(UpdateBrandBudgetRequest $request): RedirectResponse
    {
        try {
            $this->client->updateBudget($request->user(), $request->user()->currentWorkspace, [
                'monthly_cost_limit_micros' => $request->monthlyCostLimitMicros(),
                'monthly_request_limit' => (int) $request->validated('monthly_request_limit'),
                'per_minute_request_limit' => (int) $request->validated('per_minute_request_limit'),
            ]);
        } catch (IntelligenceException $exception) {
            return $this->backWithIntelligenceError($exception);
        }

        return back()->with('flash.success', __('brand_brain.flash.budget_saved'));
    }
}
