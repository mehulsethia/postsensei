<?php

declare(strict_types=1);

namespace App\Actions\Carousel;

use App\Enums\Carousel\Preset;
use App\Models\CarouselTemplate;
use App\Models\User;
use App\Models\Workspace;
use App\Support\Carousel\CarouselDesign;
use App\Support\Carousel\CarouselTheme;

class ResolveCarouselDesign
{
    /**
     * The workspace template's design, else a built-in preset, else the default design, the
     * last two signed with the user's name. A template of another workspace is never found.
     */
    public static function execute(Workspace $workspace, User $user, ?string $templateId, ?Preset $preset = null): CarouselDesign
    {
        if (blank($templateId) && $preset !== null) {
            return $preset->design((string) $user->name);
        }

        if (blank($templateId)) {
            return new CarouselDesign(theme: new CarouselTheme(authorName: (string) $user->name));
        }

        return CarouselDesign::fromTemplate(CarouselTemplate::query()->whereBelongsTo($workspace)->findOrFail($templateId));
    }
}
