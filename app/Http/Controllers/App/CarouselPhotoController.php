<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Http\Requests\App\Carousel\StoreCarouselPhotoRequest;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Uploads a photo for a carousel slide. It is a temporary upload of the workspace, pruned like
 * any other, and drawn on the slide by CarouselPhotos.
 */
class CarouselPhotoController extends Controller
{
    public function store(StoreCarouselPhotoRequest $request): JsonResponse
    {
        $media = $request->user()->currentWorkspace->addMedia($request->file('photo'), Media::COLLECTION_UPLOADS, ['source' => 'carousel_photo']);

        return response()->json(['id' => $media->id, 'url' => $media->url], Response::HTTP_CREATED);
    }
}
