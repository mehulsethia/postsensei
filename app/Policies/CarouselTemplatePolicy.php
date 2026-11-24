<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CarouselTemplate;
use App\Models\User;

/**
 * Carousel templates belong to the workspace: every member who may create posts may use,
 * add, change and remove them.
 */
class CarouselTemplatePolicy
{
    public function create(User $user): bool
    {
        return $user->currentWorkspace !== null
            && $user->can('createPost', $user->currentWorkspace);
    }

    public function viewAny(User $user): bool
    {
        return $this->create($user);
    }

    public function view(User $user, CarouselTemplate $template): bool
    {
        return $this->update($user, $template);
    }

    public function update(User $user, CarouselTemplate $template): bool
    {
        return $template->workspace_id === $user->current_workspace_id
            && $this->create($user);
    }

    public function delete(User $user, CarouselTemplate $template): bool
    {
        return $this->update($user, $template);
    }
}
