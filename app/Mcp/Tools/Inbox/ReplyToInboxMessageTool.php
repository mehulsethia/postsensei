<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Inbox;

use App\Actions\Inbox\ReplyToInboxMessage;
use App\Exceptions\Analytics\AnalyticsCollectionException;
use App\Exceptions\Inbox\InboxException;
use App\Http\Resources\App\InboxMessageResource;
use App\Mcp\Concerns\AuthorizesMcpTool;
use App\Models\InboxMessage;
use App\Models\Workspace;
use Illuminate\Contracts\JsonSchema\JsonSchema;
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
#[IsOpenWorld(true)]
#[Description('Publish a reply to an Inbox message on its network, at once and in public, from the channel it came to. Only send text the user has approved word for word. resolve marks the message done. Refused for members who need approval.')]
class ReplyToInboxMessageTool extends Tool
{
    use AuthorizesMcpTool;

    public function handle(Request $request): Response|ResponseFactory
    {
        $workspace = $this->authorizeCurrentWorkspace($request, 'publishDirectly');

        if (! $workspace instanceof Workspace) {
            return $workspace;
        }

        $messageId = data_get($request->validate(['message_id' => ['required', 'uuid']]), 'message_id');
        $message = InboxMessage::query()->whereBelongsTo($workspace)->find($messageId);

        if ($message === null) {
            return Response::error('Message not found.');
        }

        $validated = $request->validate([
            'text' => ['required', 'string', 'max:2000'],
            'resolve' => ['nullable', 'boolean'],
        ]);

        try {
            $message = ReplyToInboxMessage::execute($message, (string) data_get($validated, 'text'), $request->user(), (bool) data_get($validated, 'resolve', false));
        } catch (InboxException|AnalyticsCollectionException $exception) {
            return Response::error($exception->getMessage());
        }

        return Response::structured(['message' => (new InboxMessageResource($message->load('socialAccount')))->resolve()]);
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'message_id' => $schema->string()->required()->description('Id from list-inbox-messages-tool.'),
            'text' => $schema->string()->required()->description('The reply, as the user approved it.'),
            'resolve' => $schema->boolean()->description('Mark the message done after replying.'),
        ];
    }
}
