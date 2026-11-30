<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Inbox;

use App\Enums\Inbox\Intent;
use App\Enums\Inbox\Status;
use App\Http\Resources\App\InboxMessageResource;
use App\Mcp\Concerns\AuthorizesMcpTool;
use App\Models\InboxMessage;
use App\Models\Workspace;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly(true)]
#[IsDestructive(false)]
#[IsOpenWorld(false)]
#[Description('List the Inbox: comments, replies and mentions on the workspace\'s posts, newest first, each with the post it answers, the author, a guessed intent (question, complaint, praise, comment) and sentiment, and whether it was answered. Status open (default) lists what still needs the user. To draft answers in the user\'s voice, call get-brand-context-tool first, then reply-to-inbox-message-tool only once the user approves the wording. Paginated with the app page size: pass page.')]
class ListInboxMessagesTool extends Tool
{
    use AuthorizesMcpTool;

    public function handle(Request $request): Response|ResponseFactory
    {
        $workspace = $this->authorizeCurrentWorkspace($request, 'createPost');

        if (! $workspace instanceof Workspace) {
            return $workspace;
        }

        $validated = $request->validate([
            'status' => ['nullable', Rule::enum(Status::class)],
            'intent' => ['nullable', Rule::enum(Intent::class)],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $messages = InboxMessage::query()->whereBelongsTo($workspace)
            ->with('socialAccount:id,display_name,avatar_url')
            ->where('status', data_get($validated, 'status', Status::Open->value))
            ->when(filled(data_get($validated, 'intent')), fn (Builder $query): Builder => $query->where('intent', data_get($validated, 'intent')))
            ->latest('received_at')
            ->orderByDesc('id')
            ->paginate((int) config('app.pagination.default'), page: (int) data_get($validated, 'page', 1));

        return Response::structured([
            'messages' => InboxMessageResource::collection($messages->items())->resolve(),
            'total' => $messages->total(),
            'per_page' => $messages->perPage(),
            'current_page' => $messages->currentPage(),
            'last_page' => $messages->lastPage(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'status' => $schema->string()->enum(array_column(Status::cases(), 'value'))->description('open (default) or resolved.'),
            'intent' => $schema->string()->enum(array_column(Intent::cases(), 'value'))->description('Only messages of this intent.'),
            'page' => $schema->integer()->description('Page number.'),
        ];
    }
}
