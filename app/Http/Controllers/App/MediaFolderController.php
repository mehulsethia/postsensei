<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Http\Requests\App\MediaLibrary\StoreMediaFolderRequest;
use App\Http\Requests\App\MediaLibrary\UpdateMediaFolderRequest;
use App\Models\MediaFolder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Folders of the media library. Deleting a folder keeps its files, which move to no folder.
 */
class MediaFolderController extends Controller
{
    public function store(StoreMediaFolderRequest $request): RedirectResponse
    {
        $request->user()->currentWorkspace->mediaFolders()->create($request->validated());

        return back();
    }

    public function update(UpdateMediaFolderRequest $request, MediaFolder $mediaFolder): RedirectResponse
    {
        abort_unless($mediaFolder->workspace_id === $request->user()->current_workspace_id, Response::HTTP_NOT_FOUND);

        $mediaFolder->update($request->validated());

        return back();
    }

    public function destroy(Request $request, MediaFolder $mediaFolder): RedirectResponse
    {
        abort_unless($request->user()->can('createPost', $request->user()->currentWorkspace), Response::HTTP_FORBIDDEN);
        abort_unless($mediaFolder->workspace_id === $request->user()->current_workspace_id, Response::HTTP_NOT_FOUND);

        $mediaFolder->delete();

        return back()->with('flash.success', 'Folder deleted. Its files are still in your library.');
    }
}
