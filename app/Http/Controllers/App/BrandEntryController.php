<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Exceptions\Intelligence\IntelligenceException;
use App\Http\Controllers\Concerns\HandlesIntelligenceErrors;
use App\Http\Requests\App\BrandBrain\ChangeBrandEntryStatusRequest;
use App\Http\Requests\App\BrandBrain\StoreBrandEntryRequest;
use App\Http\Requests\App\BrandBrain\UpdateBrandEntryRequest;
use App\Services\Intelligence\IntelligenceClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Brand Brain entries. Every change is a new version in the service; nothing is overwritten.
 */
class BrandEntryController extends Controller
{
    use HandlesIntelligenceErrors;

    public function __construct(private IntelligenceClient $client) {}

    public function store(StoreBrandEntryRequest $request, string $brand): RedirectResponse
    {
        try {
            $this->client->createEntry($request->user(), $request->user()->currentWorkspace, $brand, $request->validated());
        } catch (IntelligenceException $exception) {
            return $this->backWithIntelligenceError($exception);
        }

        return back()->with('flash.success', __('brand_brain.flash.entry_added'));
    }

    public function update(UpdateBrandEntryRequest $request, string $brand, string $entry): RedirectResponse
    {
        try {
            $this->client->reviseEntry($request->user(), $request->user()->currentWorkspace, $brand, $entry, $request->validated());
        } catch (IntelligenceException $exception) {
            return $this->backWithIntelligenceError($exception);
        }

        return back()->with('flash.success', __('brand_brain.flash.entry_saved'));
    }

    public function status(ChangeBrandEntryStatusRequest $request, string $brand, string $entry): RedirectResponse
    {
        try {
            $updated = $this->client->changeEntryStatus($request->user(), $request->user()->currentWorkspace, $brand, $entry, $request->validated());
        } catch (IntelligenceException $exception) {
            return $this->backWithIntelligenceError($exception);
        }

        if (data_get($updated, 'status') === 'archived') {
            return back()->with('flash.success', __('brand_brain.flash.entry_archived'));
        }

        return back()->with('flash.success', __('brand_brain.flash.entry_restored'));
    }

    public function history(Request $request, string $brand, string $entry): JsonResponse
    {
        $workspace = $request->user()->currentWorkspace;

        $this->authorize('viewBrandBrain', $workspace);

        try {
            return response()->json(['versions' => $this->client->entryHistory($request->user(), $workspace, $brand, $entry)]);
        } catch (IntelligenceException $exception) {
            return $this->intelligenceJsonError($exception);
        }
    }
}
