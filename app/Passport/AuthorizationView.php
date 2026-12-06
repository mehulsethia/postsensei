<?php

declare(strict_types=1);

namespace App\Passport;

use App\Models\User;
use App\Models\Workspace;
use Inertia\Inertia;
use Inertia\Response;

class AuthorizationView
{
    /**
     * The consent screen. Each workspace says whether its account has a plan or a trial,
     * since an AI connected to one without either could make no call, and whether the
     * user is the owner who can subscribe.
     *
     * @param  array<string, mixed>  $parameters
     */
    public function __invoke(array $parameters): Response
    {
        $user = data_get($parameters, 'user');
        $workspaces = $user instanceof User
            ? $user->accountWorkspaces()->with('account.latestSubscription')->orderBy('name')->get()
            : collect();

        return Inertia::render('mcp/Authorize', [
            'client' => [
                'id' => data_get($parameters, 'client.id'),
                'name' => data_get($parameters, 'client.name'),
            ],
            'user' => [
                'email' => data_get($parameters, 'user.email'),
            ],
            'workspaces' => $workspaces->map(fn (Workspace $workspace): array => [
                'id' => $workspace->id,
                'name' => $workspace->name,
                'has_access' => $workspace->account?->hasAppAccess() === true,
                'can_subscribe' => $user instanceof User && $workspace->account?->owner_id === $user->id,
            ])->values(),
            'billingUrl' => route('app.billing.index'),
            'selectedWorkspaceId' => $workspaces->firstWhere(
                'id',
                $user instanceof User ? $user->current_workspace_id : null,
            )?->id ?? $workspaces->first()?->id ?? '',
            'scopes' => collect(data_get($parameters, 'scopes', []))->map->toArray()->values(),
            'authToken' => data_get($parameters, 'authToken'),
            'state' => data_get($parameters, 'request.state', ''),
        ]);
    }
}
