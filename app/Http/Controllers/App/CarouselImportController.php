<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Actions\Carousel\ImportThread;
use App\Exceptions\Carousel\ThreadImportException;
use App\Http\Requests\App\Carousel\ImportCarouselThreadRequest;
use App\Models\Media;
use App\Services\Carousel\CarouselPhotos;
use App\Support\Carousel\ThreadSlides;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

/**
 * Imports an X or Threads thread into Create > Carousels: one slide per post plus a closing
 * slide that credits the author, each post's first photo on its slide, the author's profile
 * photo and verified badge, and the thread's text as the caption. Only the photos are stored,
 * as temporary uploads.
 */
class CarouselImportController extends Controller
{
    public function __invoke(ImportCarouselThreadRequest $request): JsonResponse
    {
        try {
            $workspace = $request->user()->currentWorkspace;
            $thread = ImportThread::execute($workspace, (string) $request->validated('url'));
        } catch (ThreadImportException $exception) {
            throw ValidationException::withMessages(['url' => $exception->getMessage()]);
        }

        $slides = ThreadSlides::from($thread);
        $photoUrls = CarouselPhotos::query($workspace)
            ->whereKey(array_values(array_filter([...array_column($slides->toArray(), 'image_id'), $thread->avatarId])))
            ->get()
            ->mapWithKeys(fn (Media $media): array => [$media->id => $media->url]);

        return response()->json([
            'thread' => [
                'source' => $thread->source->value,
                'author_name' => $thread->authorName,
                'author_handle' => $thread->authorHandle,
                'author_avatar_id' => $thread->avatarId,
                'author_avatar_url' => $photoUrls->get((string) $thread->avatarId),
                'author_verified' => $thread->verified,
                'url' => $thread->url,
                'post_count' => count($thread->posts),
            ],
            'slides' => array_map(fn (array $slide): array => [...$slide, 'image_url' => $photoUrls->get((string) $slide['image_id'])], $slides->toArray()),
            'caption' => $thread->caption(),
            'notice' => $slides->notice(),
        ]);
    }
}
