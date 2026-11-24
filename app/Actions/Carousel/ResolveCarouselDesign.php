<?php

declare(strict_types=1);

namespace App\Actions\Carousel;

use App\Models\CarouselTemplate;
use App\Models\User;
use App\Models\Workspace;
use App\Support\Carousel\CarouselDesign;
use App\Support\Carousel\CarouselTheme;

class ResolveCarouselDesign
{
    /**
     * The workspace template's design, else the default design signed with the user's name.
     * A template of another workspace is never found.
     */
    public static function execute(Workspace $workspace, User $user, ?string $templateId): CarouselDesign
    {
        if (blank($templateId)) {
            return new CarouselDesign(theme: new CarouselTheme(authorName: (string) $user->name));
        }

        return CarouselDesign::fromTemplate(CarouselTemplate::query()->whereBelongsTo($workspace)->findOrFail($templateId));
    }
}
