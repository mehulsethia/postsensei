<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Actions\Media\Library\CopyLibraryMediaToUpload;
use App\Actions\Media\Library\LibraryUsage;
use App\Actions\Media\Library\ListLibraryMedia;
use App\Actions\Media\Library\StoreLibraryMedia;
use App\Http\Requests\App\MediaLibrary\ListLibraryMediaRequest;
use App\Http\Requests\App\MediaLibrary\StoreLibraryMediaRequest;
use App\Http\Requests\App\MediaLibrary\UpdateLibraryMediaRequest;
use App\Http\Resources\App\LibraryMediaResource;
use App\Http\Resources\App\MediaResource;
use App\Models\Media;
use App\Models\MediaFolder;
use App\Models\Workspace;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Create > Media: the workspace's media library. Files live here until they are used; a post
 * that uses one gets its own copy (CopyLibraryMediaToUpload).
 */
class MediaLibraryController extends Controller
{
    public function index(ListLibraryMediaRequest $request): Response
    {
        $workspace = $request->user()->currentWorkspace;
        $folder = $request->validated('folder');
        $sort = (string) $request->validated('sort', 'newest');
        $usage = LibraryUsage::forWorkspace($workspace);

        return Inertia::render('create/Media', [
            'folders' => $workspace->mediaFolders()->withCount('media')->orderBy('name')->get(['id', 'name'])
                ->map(fn (MediaFolder $item): array => ['id' => $item->id, 'name' => $item->name, 'count' => $item->media_count])
                ->all(),
            'hasData' => Media::query()->where('workspace_id', $workspace->id)->library()->exists(),
            'media' => Inertia::scroll(fn () => ListLibraryMedia::execute($workspace, $folder, $request->validated('q'), $sort)
                ->paginate((int) config('app.pagination.default'))
                ->through(fn (Media $media): array => (new LibraryMediaResource($media, $usage))->resolve())),
            'filters' => ['folder' => $folder, 'q' => $request->validated('q'), 'sort' => $sort],
        ]);
    }

    public function store(StoreLibraryMediaRequest $request): RedirectResponse
    {
        $workspace = $request->user()->currentWorkspace;
        $folder = $workspace->mediaFolders()->find($request->validated('folder_id'));

        foreach ($request->file('files', []) as $file) {
            StoreLibraryMedia::execute($workspace, $file, $folder);
        }

        return back()->with('flash.success', 'Uploaded to your media library.');
    }

    public function update(UpdateLibraryMediaRequest $request, Media $media): RedirectResponse
    {
        $this->ensureInLibrary($request->user()->currentWorkspace, $media);
        $validated = $request->validated();

        if (array_key_exists('name', $validated)) {
            $media->original_filename = (string) data_get($validated, 'name');
        }

        if (array_key_exists('folder_id', $validated)) {
            $media->media_folder_id = data_get($validated, 'folder_id');
        }

        if (array_key_exists('favorite', $validated)) {
            $media->favorited_at = $this->favoritedAt($media, (bool) data_get($validated, 'favorite'));
        }

        if (array_key_exists('alt_text', $validated)) {
            $media->meta = $this->withAltText($media, data_get($validated, 'alt_text'));
        }

        $media->save();

        return back();
    }

    public function destroy(Request $request, Media $media): RedirectResponse
    {
        abort_unless($request->user()->can('createPost', $request->user()->currentWorkspace), HttpResponse::HTTP_FORBIDDEN);
        $this->ensureInLibrary($request->user()->currentWorkspace, $media);

        $media->delete();

        return back()->with('flash.success', 'Deleted from your media library.');
    }

    /** A copy of the file as a temporary upload, for the composer. */
    public function use(Request $request, Media $media): JsonResponse
    {
        abort_unless($request->user()->can('createPost', $request->user()->currentWorkspace), HttpResponse::HTTP_FORBIDDEN);
        $workspace = $request->user()->currentWorkspace;
        $this->ensureInLibrary($workspace, $media);

        $copy = CopyLibraryMediaToUpload::execute($workspace, $media);

        return response()->json(['media' => [
            ...(new MediaResource($copy['media']))->resolve(),
            'source' => $copy['source'],
            'source_meta' => $copy['source_meta'],
        ]]);
    }

    private function ensureInLibrary(Workspace $workspace, Media $media): void
    {
        abort_unless($media->workspace_id === $workspace->id && $media->collection === Media::COLLECTION_LIBRARY, HttpResponse::HTTP_NOT_FOUND);
    }

    private function favoritedAt(Media $media, bool $favorite): ?CarbonImmutable
    {
        if (! $favorite) {
            return null;
        }

        if ($media->favorited_at !== null) {
            return $media->favorited_at;
        }

        return CarbonImmutable::now();
    }

    /**
     * @return array<string, mixed>
     */
    private function withAltText(Media $media, ?string $altText): array
    {
        $meta = $media->meta ?? [];

        if (blank($altText)) {
            unset($meta['alt_text']);

            return $meta;
        }

        return [...$meta, 'alt_text' => $altText];
    }
}
