<?php

declare(strict_types=1);

namespace App\Mcp\Concerns;

use App\Exceptions\Intelligence\IntelligenceException;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Intelligence\IntelligenceClient;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;

/**
 * What the Brand Brain tools share: they exist only while the Brand Brain is on, they pick the
 * brand the caller named (or the workspace's only active one) and they turn a service failure
 * into a tool error the AI client can read and act on.
 */
trait UsesBrandBrain
{
    public function shouldRegister(): bool
    {
        return IntelligenceClient::enabled();
    }

    /**
     * The brand to use: the one asked for, else the only active brand of the workspace.
     */
    protected function resolveBrandId(IntelligenceClient $client, User $user, Workspace $workspace, ?string $brandId): string|Response|ResponseFactory
    {
        if (filled($brandId)) {
            return $brandId;
        }

        $active = collect($client->brands($user, $workspace))
            ->filter(fn (array $brand): bool => data_get($brand, 'status') === 'active')
            ->values();

        if ($active->count() === 1) {
            return (string) data_get($active->first(), 'id');
        }

        if ($active->isEmpty()) {
            return Response::error('This workspace has no Brand Brain yet. Create one in Create > Brand Brain first.');
        }

        return Response::error('This workspace has several brands. Call list-brands-tool and pass brand_id.');
    }

    protected function brandBrainError(IntelligenceException $exception): Response|ResponseFactory
    {
        if ($exception->errorCode === 'not_found') {
            return Response::error('Brand or entry not found in this workspace.');
        }

        $fields = collect($exception->fieldErrors())
            ->map(fn (string $message, string $field): string => "{$field}: {$message}")
            ->values();

        if ($fields->isEmpty()) {
            return Response::error($exception->userMessage());
        }

        return Response::error("{$exception->userMessage()} {$fields->implode(' ')}");
    }
}
