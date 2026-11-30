<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Actions\Carousel\RenderCarousel;
use App\Actions\Carousel\ResolveCarouselDesign;
use App\Enums\Carousel\Format;
use App\Enums\Carousel\Preset;
use App\Enums\Carousel\Size;
use App\Exceptions\Carousel\CarouselRenderException;
use App\Http\Requests\App\Carousel\RenderCarouselRequest;
use App\Http\Resources\App\MediaResource;
use App\Support\Carousel\Slide;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Renders a carousel into temporary uploads. The page opens them in the composer, where the
 * user picks the channel and saves the post like any other.
 */
class CarouselRenderController extends Controller
{
    public function __invoke(RenderCarouselRequest $request): JsonResponse
    {
        $workspace = $request->user()->currentWorkspace;

        try {
            $media = RenderCarousel::execute(
                $workspace,
                ResolveCarouselDesign::execute($workspace, $request->user(), $request->validated('carousel_template_id'), Preset::tryFrom((string) $request->validated('preset')))
                    ->withSize(Size::tryFrom((string) $request->validated('size')))
                    ->withAuthor($request->validated('author_name'), $request->validated('author_handle'), $request->validated('author_avatar_id'), $request->boolean('author_verified')),
                Slide::listFrom((array) $request->validated('slides')),
                Format::from((string) $request->validated('format')),
            );
        } catch (CarouselRenderException $exception) {
            return response()->json(['message' => $exception->getMessage()], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        return response()->json(['media' => MediaResource::collection($media)->resolve()]);
    }
}
