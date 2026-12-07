<?php

declare(strict_types=1);

namespace App\Actions\Remix;

use App\Ai\Agents\SourceScreenshotReader;
use App\Enums\Intelligence\SourceNetwork;
use App\Enums\Media\Type;
use App\Exceptions\Remix\SourcePostException;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Ai\WorkspaceAi;
use App\Support\Remix\SourceMedia;
use App\Support\Remix\SourcePost;
use Illuminate\Http\UploadedFile;
use Laravel\Ai\Files\Image;

/**
 * Turns a screenshot of a post into a source post, for networks a link cannot be read from
 * (most of Instagram, Threads, Facebook and LinkedIn). The model's answer is untrusted: an
 * unknown network becomes `manual`, and an empty transcription is refused.
 */
class ReadSourceScreenshot
{
    public static function execute(Workspace $workspace, User $user, UploadedFile $screenshot): SourcePost
    {
        $response = WorkspaceAi::run($workspace, fn (?string $provider, ?string $model) => (new SourceScreenshotReader($user->locale))->prompt(
            'Transcribe the post in this screenshot.',
            attachments: [Image::fromUpload($screenshot)],
            provider: $provider,
            model: $model,
        ));
        $network = SourceNetwork::tryFrom((string) data_get($response->structured, 'network')) ?? SourceNetwork::Manual;
        $description = trim((string) data_get($response->structured, 'media_description', ''));
        $post = SourcePost::make(
            $network === SourceNetwork::Web ? SourceNetwork::Manual : $network,
            null,
            (string) data_get($response->structured, 'author_name', ''),
            (string) data_get($response->structured, 'author_handle', ''),
            (string) data_get($response->structured, 'text', ''),
            self::describedMedia($description),
        );

        if (! $post->hasText()) {
            throw SourcePostException::noTextInScreenshot();
        }

        return $post;
    }

    /**
     * The media the screenshot shows, as a description only: the screenshot is not the media.
     *
     * @return list<SourceMedia>
     */
    private static function describedMedia(string $description): array
    {
        if (blank($description)) {
            return [];
        }

        return [new SourceMedia(Type::Image, null, null, $description)];
    }
}
