<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Carousel;

use App\Actions\Carousel\RenderCarousel;
use App\Actions\Carousel\ResolveCarouselDesign;
use App\Actions\Post\AppendPostMedia;
use App\Actions\Post\HostInlineMedia;
use App\Enums\Carousel\Format;
use App\Enums\Carousel\Preset;
use App\Enums\Carousel\Size;
use App\Enums\Media\Type as MediaType;
use App\Enums\SocialAccount\Platform;
use App\Exceptions\Carousel\CarouselRenderException;
use App\Exceptions\Post\QueueBusyException;
use App\Http\Resources\Api\PostResource;
use App\Http\Resources\App\MediaResource;
use App\Mcp\Concerns\AuthorizesMcpTool;
use App\Models\CarouselTemplate;
use App\Models\Media;
use App\Models\Post;
use App\Models\Workspace;
use App\Support\Carousel\Slide;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly(false)]
#[IsDestructive(true)]
#[IsOpenWorld(false)]
#[Description('Turn text into a designed carousel. You write the slides: 2 to 15, each a short heading (max 160 characters) and an optional body (max 900; a blank line starts a paragraph, lines starting with "- " or "1. " become a list, **words** are highlighted). Make slide 1 a hook, one idea per slide, and the last slide a takeaway or call to action, in the user\'s voice from get-brand-context-tool. format "pdf" is one PDF document (how LinkedIn shows a carousel); "images" is one PNG per slide (Instagram, Threads; X takes at most 4). With post_id the files are attached to that post (format defaults to pdf for LinkedIn and images elsewhere); without it they are returned as uploads whose upload_token attach-media-from-upload-tool accepts within 24 hours.')]
class CreateCarouselTool extends Tool
{
    use AuthorizesMcpTool;

    public function handle(Request $request): Response|ResponseFactory
    {
        $workspace = $this->currentWorkspace($request);

        if (! $workspace instanceof Workspace) {
            return $workspace;
        }

        if ($denied = $this->denyUnlessCan($request, 'viewAny', CarouselTemplate::class)) {
            return $denied;
        }

        $validated = $request->validate([
            'post_id' => ['nullable', 'uuid'],
            'carousel_template_id' => ['nullable', 'uuid', Rule::exists('carousel_templates', 'id')->where('workspace_id', $workspace->id)],
            'format' => ['nullable', Rule::enum(Format::class)],
            'preset' => ['nullable', Rule::enum(Preset::class)],
            'size' => ['nullable', Rule::enum(Size::class)],
            'author_name' => ['nullable', 'string', 'max:80'],
            'author_handle' => ['nullable', 'string', 'max:80'],
            'author_avatar_id' => ['nullable', 'uuid', Rule::exists(Media::class, 'id')
                ->where('mediable_type', Relation::getMorphAlias(Workspace::class))
                ->where('mediable_id', $workspace->id)
                ->whereIn('collection', [Media::COLLECTION_UPLOADS, Media::COLLECTION_LIBRARY])
                ->where('type', MediaType::Image->value)],
            'author_verified' => ['nullable', 'boolean'],
            'slides' => ['required', 'array', 'min:'.Slide::MIN_SLIDES, 'max:'.Slide::MAX_SLIDES],
            'slides.*.heading' => ['required', 'string', 'max:'.Slide::HEADING_MAX],
            'slides.*.body' => ['nullable', 'string', 'max:'.Slide::BODY_MAX],
            'slides.*.image_id' => ['nullable', 'uuid', Rule::exists(Media::class, 'id')
                ->where('mediable_type', Relation::getMorphAlias(Workspace::class))
                ->where('mediable_id', $workspace->id)
                ->whereIn('collection', [Media::COLLECTION_UPLOADS, Media::COLLECTION_LIBRARY])
                ->where('type', MediaType::Image->value)],
        ]);

        $post = null;

        if (filled(data_get($validated, 'post_id'))) {
            $post = Post::query()->whereBelongsTo($workspace)->find(data_get($validated, 'post_id'));

            if ($post === null) {
                return Response::error('Post not found.');
            }

            if ($denied = $this->denyUnlessCan($request, 'update', $post, 'Post not found.')) {
                return $denied;
            }
        }

        $format = $this->format(Format::tryFrom((string) data_get($validated, 'format', '')), $post);

        if ($format === null) {
            return Response::error('Pass format (pdf or images), or post_id to pick it from the post\'s network.');
        }

        if ($post !== null && ! in_array($format->mediaType(), $post->allowedMediaTypes(), true)) {
            return Response::error("This post's network does not take a carousel as {$format->value}.");
        }

        try {
            $media = RenderCarousel::execute(
                $workspace,
                ResolveCarouselDesign::execute($workspace, $request->user(), data_get($validated, 'carousel_template_id'), Preset::tryFrom((string) data_get($validated, 'preset')))
                    ->withSize(Size::tryFrom((string) data_get($validated, 'size')))
                    ->withAuthor(data_get($validated, 'author_name'), data_get($validated, 'author_handle'), data_get($validated, 'author_avatar_id'), (bool) data_get($validated, 'author_verified', false)),
                Slide::listFrom((array) data_get($validated, 'slides')),
                $format,
            );
        } catch (CarouselRenderException $exception) {
            return Response::error($exception->getMessage());
        }

        if ($post === null) {
            return Response::structured([
                'format' => $format->value,
                'uploads' => MediaResource::collection($media)->resolve(),
            ]);
        }

        try {
            AppendPostMedia::attachRequestUploads($post, array_map(fn (Media $row): array => HostInlineMedia::item($row, []), $media), $request->user());
        } catch (QueueBusyException) {
            return Response::error(__('posts.errors.queue_busy'));
        } catch (ValidationException $exception) {
            return Response::error(collect($exception->errors())->flatten()->implode(' '));
        }

        $post->refresh()->load(['socialAccount', 'labels']);

        return Response::structured([
            'format' => $format->value,
            'post' => (new PostResource($post))->resolve(),
        ]);
    }

    /**
     * The format asked for, else the post network's carousel: a PDF document on LinkedIn,
     * images elsewhere. Null without either.
     */
    private function format(?Format $requested, ?Post $post): ?Format
    {
        if ($requested !== null) {
            return $requested;
        }

        if ($post === null) {
            return null;
        }

        if (in_array($post->platform, [Platform::LinkedIn, Platform::LinkedInPage], true)) {
            return Format::Pdf;
        }

        return Format::Images;
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'slides' => $schema->array()->required()->items($schema->object([
                'heading' => $schema->string()->required(),
                'body' => $schema->string(),
                'image_id' => $schema->string()->description('A photo for the slide: an image id from import-thread-tool, or a media library or upload id of this workspace.'),
            ]))->description('The slides in order, 2 to 15.'),
            'carousel_template_id' => $schema->string()->description('A template id from list-carousel-templates-tool. Default design without it.'),
            'preset' => $schema->string()->enum(array_column(Preset::cases(), 'value'))->description('A built-in design when no template is given: dark (black, white text), light (white, black text), tweet_dark or tweet_light (each slide drawn as a post on X, with profile photo, name and handle).'),
            'size' => $schema->string()->enum(array_column(Size::cases(), 'value'))->description('portrait (4:5), square (1:1) or story (9:16). Defaults to the template\'s size.'),
            'format' => $schema->string()->enum(array_column(Format::cases(), 'value'))->description('pdf (LinkedIn) or images. Optional with post_id.'),
            'post_id' => $schema->string()->description('A draft to attach the carousel to (create it first with create-post-tool).'),
            'author_name' => $schema->string()->description('Sign the slides with this name instead of the template\'s, e.g. the author of a thread from import-thread-tool.'),
            'author_handle' => $schema->string()->description('The handle shown under author_name, with its @.'),
            'author_avatar_id' => $schema->string()->description('The profile photo shown next to author_name: the author_avatar_id from import-thread-tool.'),
            'author_verified' => $schema->boolean()->description('Show a verified badge next to author_name: the author_verified from import-thread-tool.'),
        ];
    }
}
