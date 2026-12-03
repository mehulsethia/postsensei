<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\Saved\ListSavedItems;
use App\Actions\Saved\SaveItems;
use App\Enums\Intelligence\SourceNetwork;
use App\Enums\Saved\CaptureSource;
use App\Http\Requests\Api\Saved\ListSavedItemsRequest;
use App\Http\Requests\Api\Saved\StoreSavedItemsRequest;
use App\Http\Resources\Api\SavedItemResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

/** Create > Saved over the API: the Chrome extension sends what the user saves (DECISIONS.md 027). */
class SavedItemController extends Controller
{
    /** The header the PostSensei Chrome extension sends, so its saves are told apart. */
    public const string CLIENT_HEADER = 'X-PostSensei-Client';

    public const string EXTENSION_CLIENT = 'chrome-extension';

    public function index(ListSavedItemsRequest $request): AnonymousResourceCollection
    {
        $network = SourceNetwork::tryFrom((string) $request->validated('network'));

        return SavedItemResource::collection(ListSavedItems::execute($request->user()->currentWorkspace, $network, $request->validated('search')));
    }

    public function store(StoreSavedItemsRequest $request): JsonResponse
    {
        $result = SaveItems::execute($request->user()->currentWorkspace, $request->user(), $this->captureSource($request), $request->validated('items'));

        return response()->json([
            'created' => count($result['created']),
            'duplicates' => $result['duplicates'],
            'updated' => $result['updated'],
            'data' => SavedItemResource::collection($result['created'])->resolve($request),
        ], Response::HTTP_CREATED);
    }

    private function captureSource(Request $request): CaptureSource
    {
        if ($request->header(self::CLIENT_HEADER) === self::EXTENSION_CLIENT) {
            return CaptureSource::Extension;
        }

        return CaptureSource::Api;
    }
}
