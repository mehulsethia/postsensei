<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Http\Requests\App\Carousel\PreviewCarouselRequest;
use App\Services\Carousel\CarouselPhotos;
use App\Support\Carousel\CarouselDesign;
use App\Support\Carousel\CarouselDocument;
use App\Support\Carousel\Slide;
use Illuminate\Http\JsonResponse;

/**
 * The slides' HTML for the editor's sandboxed iframe: the same markup the renderer prints, so
 * the preview is what the PDF and images will look like.
 */
class CarouselPreviewController extends Controller
{
    public function __invoke(PreviewCarouselRequest $request, CarouselPhotos $photos): JsonResponse
    {
        $workspace = $request->user()->currentWorkspace;
        $design = $photos->withAvatar($workspace, CarouselDesign::fromArray($request->validated()));
        $slides = $photos->attach($workspace, Slide::listFrom((array) $request->validated('slides')));

        return response()->json(['html' => CarouselDocument::html($design, $slides, preview: true)]);
    }
}
