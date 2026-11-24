<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Exceptions\Intelligence\IntelligenceException;
use App\Http\Controllers\Concerns\HandlesIntelligenceErrors;
use App\Http\Requests\App\BrandBrain\GenerateBrandDraftRequest;
use App\Services\Intelligence\IntelligenceClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Generates one brand-grounded draft through the Intelligence Gateway. It only returns text:
 * the page opens it in the existing composer, where the user reviews, edits and saves it, and
 * the workspace's approval rules apply as for any other post.
 */
class BrandDraftController extends Controller
{
    use HandlesIntelligenceErrors;

    public function __construct(private IntelligenceClient $client) {}

    public function __invoke(GenerateBrandDraftRequest $request, string $brand): JsonResponse
    {
        $workspace = $request->user()->currentWorkspace;
        $gate = Gate::inspect('useAi', $workspace->account);

        if ($gate->denied()) {
            return response()->json(['message' => $gate->message(), 'code' => 'no_app_access', 'errors' => []], Response::HTTP_PAYMENT_REQUIRED);
        }

        try {
            $generation = $this->client->generateDraft($request->user(), $workspace, $brand, $request->validated());
        } catch (IntelligenceException $exception) {
            return $this->intelligenceJsonError($exception);
        }

        return response()->json(['generation' => $generation]);
    }
}
