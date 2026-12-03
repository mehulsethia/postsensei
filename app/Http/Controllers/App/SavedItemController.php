<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Actions\Remix\BuildRemixSourceResponse;
use App\Actions\Remix\ReadSourcePost;
use App\Actions\Saved\KeepSavedItemAsIdea;
use App\Actions\Saved\ListSavedItems;
use App\Actions\Saved\SaveItems;
use App\Enums\Intelligence\SourceNetwork;
use App\Enums\Saved\CaptureSource;
use App\Exceptions\Remix\SourcePostException;
use App\Http\Controllers\Concerns\FlashesToast;
use App\Http\Requests\App\Saved\ListSavedItemsRequest;
use App\Http\Requests\App\Saved\StoreSavedItemRequest;
use App\Http\Resources\App\SavedItemResource;
use App\Models\SavedItem;
use App\Support\Remix\SourceMedia;
use App\Support\Remix\SourcePost;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Create > Saved (DECISIONS.md 027): posts liked elsewhere, sent by the Chrome extension or
 * pasted as a link, to remix or keep as ideas.
 */
class SavedItemController extends Controller
{
    use FlashesToast;

    public function index(ListSavedItemsRequest $request): Response
    {
        $user = $request->user();
        $workspace = $user->currentWorkspace;
        $network = SourceNetwork::tryFrom((string) $request->validated('network'));
        $search = $request->validated('search');

        return Inertia::render('create/Saved', [
            'items' => Inertia::scroll(fn () => SavedItemResource::collection(ListSavedItems::execute($workspace, $network, $search))),
            'hasData' => $workspace->savedItems()->exists(),
            'filters' => [
                'network' => $network?->value,
                'search' => $search,
            ],
            'networks' => collect(SourceNetwork::cases())
                ->reject(fn (SourceNetwork $option): bool => $option === SourceNetwork::Manual)
                ->map(fn (SourceNetwork $option): array => ['value' => $option->value, 'label' => $option->label()])
                ->values()
                ->all(),
            'canRemix' => (bool) config('intelligence.enabled') && $user->can('generateBrandDrafts', $workspace),
        ]);
    }

    /** Reads a pasted link with the Remix readers and saves the post. */
    public function store(StoreSavedItemRequest $request): RedirectResponse
    {
        $workspace = $request->user()->currentWorkspace;
        $url = (string) $request->validated('url');

        try {
            $post = ReadSourcePost::execute($workspace, $url);
        } catch (SourcePostException $exception) {
            throw ValidationException::withMessages(['url' => $exception->getMessage()]);
        }

        $result = SaveItems::execute($workspace, $request->user(), CaptureSource::Link, [$this->item($post, $url)]);

        if ($result['updated'] > 0) {
            return back()->with('flash.success', 'Updated in Saved.');
        }

        if (blank($result['created'])) {
            return back()->with('flash.success', 'Already in Saved.');
        }

        return back()->with('flash.success', 'Saved.');
    }

    public function destroy(Request $request, SavedItem $savedItem): RedirectResponse
    {
        $this->ensureInWorkspace($request, $savedItem);

        $savedItem->delete();

        return back();
    }

    public function idea(Request $request, SavedItem $savedItem): RedirectResponse
    {
        $this->ensureInWorkspace($request, $savedItem);
        $this->authorize('createPost', $request->user()->currentWorkspace);

        $idea = KeepSavedItemAsIdea::execute($savedItem, $request->user());
        $this->flashSuccessWithLink('Kept as an idea.', 'Open idea', route('app.create.ideas.show', $idea));

        return back();
    }

    /** The item as a Create > Remix source, its media imported as temporary uploads. */
    public function remix(Request $request, SavedItem $savedItem): JsonResponse
    {
        $this->ensureInWorkspace($request, $savedItem);
        $this->authorize('generateBrandDrafts', $request->user()->currentWorkspace);

        return response()->json(BuildRemixSourceResponse::execute($request->user()->currentWorkspace, $savedItem->toSourcePost()));
    }

    /** An item of another workspace is not found, so its existence never shows. */
    private function ensureInWorkspace(Request $request, SavedItem $savedItem): void
    {
        abort_unless($savedItem->workspace_id === $request->user()->currentWorkspace->id, 404);
        $this->authorize('createPost', $request->user()->currentWorkspace);
    }

    /**
     * @return array<string, mixed>
     */
    private function item(SourcePost $post, string $url): array
    {
        return [
            'network' => $post->network->value,
            'url' => $post->url ?? $url,
            'author_name' => $post->authorName,
            'author_handle' => $post->authorHandle,
            'text' => $post->text,
            'posted_at' => null,
            'media' => array_map(fn (SourceMedia $media): array => [
                'type' => $media->type->value,
                'url' => $media->url,
                'poster_url' => $media->posterUrl,
                'alt' => $media->alt,
            ], $post->media),
        ];
    }
}
