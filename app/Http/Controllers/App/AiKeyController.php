<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Actions\Ai\ActivateWorkspaceAiKey;
use App\Actions\Ai\DeleteWorkspaceAiKey;
use App\Actions\Ai\SaveWorkspaceAiKey;
use App\Enums\Ai\AiProvider;
use App\Exceptions\Ai\AiKeyException;
use App\Http\Requests\App\AiKey\StoreAiKeyRequest;
use App\Http\Requests\App\AiKey\UpdateAiKeyRequest;
use App\Http\Resources\App\WorkspaceAiKeyResource;
use App\Models\WorkspaceAiKey;
use App\Services\Ai\WorkspaceAi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * Settings > AI: the workspace's own keys for OpenAI, Anthropic, Google Gemini and OpenRouter.
 * Every member sees which provider in-app AI runs on; only admins add, change or remove keys.
 */
class AiKeyController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $workspace = $request->user()->currentWorkspace;

        return Inertia::render('settings/workspace/AiKeys', [
            'keys' => WorkspaceAiKeyResource::collection($workspace->aiKeys()->oldest()->get())->resolve(),
            'providers' => array_map(fn (AiProvider $provider): array => [
                'value' => $provider->value,
                'label' => $provider->label(),
                'keys_url' => $provider->keysUrl(),
            ], AiProvider::cases()),
            'canManage' => $request->user()->can('update', $workspace),
            'keysRequired' => WorkspaceAi::keysRequired(),
        ]);
    }

    public function store(StoreAiKeyRequest $request): RedirectResponse
    {
        $provider = AiProvider::from($request->validated('provider'));

        try {
            $key = SaveWorkspaceAiKey::execute($request->user(), $request->user()->currentWorkspace, $provider, $request->validated('api_key'));
        } catch (AiKeyException $exception) {
            throw ValidationException::withMessages([
                'api_key' => __("ai_keys.check.{$exception->problem->value}", ['provider' => $provider->label()]),
            ]);
        }

        return back()->with('flash.success', __('ai_keys.flash.saved', ['provider' => $key->provider->label()]));
    }

    public function update(UpdateAiKeyRequest $request, WorkspaceAiKey $aiKey): RedirectResponse
    {
        $this->ensureInWorkspace($request, $aiKey);

        if ($request->has('model')) {
            $aiKey->forceFill(['model' => $request->validated('model')])->save();
        }

        if ($request->boolean('is_active')) {
            ActivateWorkspaceAiKey::execute($aiKey);
        }

        return back()->with('flash.success', __('ai_keys.flash.updated'));
    }

    public function destroy(Request $request, WorkspaceAiKey $aiKey): RedirectResponse
    {
        $this->ensureInWorkspace($request, $aiKey);
        $this->authorize('update', $request->user()->currentWorkspace);

        DeleteWorkspaceAiKey::execute($aiKey);

        return back()->with('flash.success', __('ai_keys.flash.deleted', ['provider' => $aiKey->provider->label()]));
    }

    private function ensureInWorkspace(Request $request, WorkspaceAiKey $aiKey): void
    {
        abort_unless($aiKey->workspace_id === $request->user()->currentWorkspace->id, 404);
    }
}
