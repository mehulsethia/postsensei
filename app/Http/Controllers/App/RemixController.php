<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Actions\BrandBrain\BuildBrandBrainPageProps;
use App\Actions\Remix\BuildRemixSourceResponse;
use App\Actions\Remix\ReadSourcePost;
use App\Actions\Remix\ReadSourceScreenshot;
use App\Enums\Intelligence\RemixMode;
use App\Enums\Intelligence\SourceNetwork;
use App\Exceptions\Ai\AiKeyException;
use App\Exceptions\Intelligence\IntelligenceException;
use App\Exceptions\Remix\SourcePostException;
use App\Http\Controllers\Concerns\HandlesIntelligenceErrors;
use App\Http\Requests\App\Remix\GenerateRemixDraftRequest;
use App\Http\Requests\App\Remix\ReadRemixScreenshotRequest;
use App\Http\Requests\App\Remix\ReadRemixSourceRequest;
use App\Http\Requests\App\Remix\SuggestRemixAnglesRequest;
use App\Models\Workspace;
use App\Services\Intelligence\IntelligenceClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Throwable;

/**
 * Create > Remix: read a post someone published (a link, pasted text or a screenshot), see it
 * with its media, then draft your own post from it in your brand's voice: the same idea, your
 * own take, or an angle the AI suggests. Drafts open in the composer; nothing is saved here.
 */
class RemixController extends Controller
{
    use HandlesIntelligenceErrors;

    public function __construct(private IntelligenceClient $client) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $workspace = $user->currentWorkspace;

        $this->authorize('viewBrandBrain', $workspace);

        return Inertia::render('create/Remix', [
            ...$this->brands($request, $workspace),
            'can' => ['generate' => $user->can('generateBrandDrafts', $workspace)],
            'savedItemId' => $this->savedItemId($request, $workspace),
            'options' => [
                ...BuildBrandBrainPageProps::options(),
                'modes' => array_map(fn (RemixMode $mode): array => ['value' => $mode->value, 'label' => __("remix.modes.{$mode->value}.label"), 'description' => __("remix.modes.{$mode->value}.description")], RemixMode::cases()),
                'networks' => array_map(fn (SourceNetwork $network): array => ['value' => $network->value, 'label' => __("remix.networks.{$network->value}")], SourceNetwork::cases()),
            ],
        ]);
    }

    /** Reads a link: the post's text, author and media, imported as temporary uploads. */
    public function source(ReadRemixSourceRequest $request): JsonResponse
    {
        $workspace = $request->user()->currentWorkspace;

        try {
            $post = ReadSourcePost::execute($workspace, (string) $request->validated('url'));
        } catch (SourcePostException $exception) {
            throw ValidationException::withMessages(['url' => $exception->getMessage()]);
        }

        return response()->json(BuildRemixSourceResponse::execute($workspace, $post));
    }

    /** Reads a screenshot of a post, for networks a link cannot be read from. */
    public function screenshot(ReadRemixScreenshotRequest $request): JsonResponse
    {
        $denied = $this->deniedAi($request);

        if ($denied !== null) {
            return $denied;
        }

        try {
            $post = ReadSourceScreenshot::execute($request->user()->currentWorkspace, $request->user(), $request->file('screenshot'));
        } catch (SourcePostException $exception) {
            throw ValidationException::withMessages(['screenshot' => $exception->getMessage()]);
        } catch (AiKeyException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            Log::warning('Remix screenshot could not be read', ['error' => $exception->getMessage()]);

            throw ValidationException::withMessages(['screenshot' => __('remix.errors.screenshot_failed')]);
        }

        return response()->json(BuildRemixSourceResponse::execute($request->user()->currentWorkspace, $post));
    }

    public function angles(SuggestRemixAnglesRequest $request, string $brand): JsonResponse
    {
        $denied = $this->deniedAi($request);

        if ($denied !== null) {
            return $denied;
        }

        try {
            $suggestion = $this->client->suggestAngles($request->user(), $request->user()->currentWorkspace, $brand, $request->validated());
        } catch (IntelligenceException $exception) {
            return $this->intelligenceJsonError($exception);
        }

        return response()->json(['suggestion' => data_get($suggestion, 'data', $suggestion)]);
    }

    public function drafts(GenerateRemixDraftRequest $request, string $brand): JsonResponse
    {
        $denied = $this->deniedAi($request);

        if ($denied !== null) {
            return $denied;
        }

        try {
            $generation = $this->client->generateDraft($request->user(), $request->user()->currentWorkspace, $brand, [
                ...$request->validated(),
                'topic' => '',
                'pillar_entry_id' => null,
            ]);
        } catch (IntelligenceException $exception) {
            return $this->intelligenceJsonError($exception);
        }

        return response()->json(['generation' => data_get($generation, 'data', $generation)]);
    }

    /**
     * Brands to draft for. Drafting needs the Brand Brain service; a page without it says so.
     *
     * @return array{unavailable: bool, brands: list<array<string, mixed>>}
     */
    private function brands(Request $request, Workspace $workspace): array
    {
        try {
            $brands = collect($this->client->brands($request->user(), $workspace))
                ->where('status', 'active')
                ->map(fn (array $brand): array => ['id' => data_get($brand, 'id'), 'name' => data_get($brand, 'name')])
                ->values()
                ->all();
        } catch (IntelligenceException $exception) {
            if (! $exception->isUnavailable()) {
                throw $exception;
            }

            return ['unavailable' => true, 'brands' => []];
        }

        return ['unavailable' => false, 'brands' => $brands];
    }

    /** The saved post to start from (`?saved=`), only when it is this workspace's. */
    private function savedItemId(Request $request, Workspace $workspace): ?string
    {
        $id = $request->query('saved');

        if (! is_string($id) || ! Str::isUuid($id)) {
            return null;
        }

        return $workspace->savedItems()->whereKey($id)->value('id');
    }

    private function deniedAi(Request $request): ?JsonResponse
    {
        $gate = Gate::inspect('useAi', $request->user()->currentWorkspace->account);

        if ($gate->allowed()) {
            return null;
        }

        return response()->json(['message' => $gate->message(), 'code' => 'no_app_access', 'errors' => []], HttpResponse::HTTP_PAYMENT_REQUIRED);
    }
}
