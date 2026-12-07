<?php

declare(strict_types=1);

namespace App\Actions\Ai;

use App\Ai\Agents\MediaAltTextGenerator;
use App\Models\Media;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Ai\WorkspaceAi;
use App\Support\PostMediaRules;
use Laravel\Ai\Files\Image;

final class GenerateMediaAltText
{
    public static function execute(Workspace $workspace, User $user, Media $asset): string
    {
        $response = WorkspaceAi::run($workspace, fn (?string $provider, ?string $model) => (new MediaAltTextGenerator($user->locale))->prompt(
            'Write the alt text for this image.',
            attachments: [Image::fromStorage($asset->path)],
            provider: $provider,
            model: $model,
        ));

        return mb_substr(trim((string) $response), 0, PostMediaRules::ALT_TEXT_MAX_LENGTH);
    }
}
