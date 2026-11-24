<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Enums\Media\Type as MediaType;
use App\Http\Controllers\Controller;
use App\Models\Media;
use Illuminate\Filesystem\ServeFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LocalMediaController extends Controller
{
    public function __invoke(Request $request, string $filename): StreamedResponse
    {
        abort_unless(app()->environment(['local', 'testing']) && config('filesystems.default') === 'local', 404);

        $path = "medias/{$filename}";

        if ($request->hasValidRelativeSignature()) {
            return (new ServeFile('local', config('filesystems.disks.local'), app()->isProduction()))($request, $path);
        }

        $user = $request->user();
        $workspace = $user?->currentWorkspace;

        abort_unless($workspace !== null && $user->can('view', $workspace), 404);

        $media = Media::query()
            ->where('workspace_id', $workspace->id)
            ->where('path', $path)
            ->firstOrFail();

        if ($media->post_id !== null) {
            $this->authorize('view', $media->post);
        }

        abort_unless(MediaType::fromMime((string) $media->mime_type) !== null, 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($media->path), 404);

        return $disk->serve($request, $media->path, headers: [
            'Content-Type' => $media->mime_type,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }
}
