<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Actions\Inbox\ReplyToInboxMessage;
use App\Enums\Inbox\Status;
use App\Exceptions\Analytics\AnalyticsCollectionException;
use App\Exceptions\Inbox\InboxException;
use App\Http\Requests\App\Inbox\ListInboxRequest;
use App\Http\Requests\App\Inbox\ReplyToInboxMessageRequest;
use App\Http\Requests\App\Inbox\UpdateInboxMessageRequest;
use App\Http\Resources\App\InboxMessageResource;
use App\Jobs\Inbox\SyncInboxForAccount;
use App\Models\InboxMessage;
use App\Models\SocialAccount;
use App\Models\Workspace;
use App\Services\Inbox\InboxNetworks;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * The Inbox: comments, replies and mentions on the workspace's channels, answered in place.
 */
class InboxController extends Controller
{
    public function index(ListInboxRequest $request): Response
    {
        $user = $request->user();
        $workspace = $user->currentWorkspace;
        $status = Status::tryFrom((string) $request->validated('status', Status::Open->value));
        $selected = $this->selected($workspace, $request->validated('message'));

        return Inertia::render('inbox/Index', [
            'messages' => Inertia::scroll(fn () => InboxMessage::query()->whereBelongsTo($workspace)
                ->with('socialAccount:id,display_name,avatar_url')
                ->when($status !== null, fn (Builder $query): Builder => $query->where('status', $status))
                ->when(filled($request->validated('intent')), fn (Builder $query): Builder => $query->where('intent', $request->validated('intent')))
                ->when(filled($request->validated('channel')), fn (Builder $query): Builder => $query->where('social_account_id', $request->validated('channel')))
                ->latest('received_at')
                ->orderByDesc('id')
                ->paginate((int) config('app.pagination.default'))
                ->through(fn (InboxMessage $message): array => (new InboxMessageResource($message))->resolve())),
            'selected' => $selected === null ? null : (new InboxMessageResource($selected))->resolve(),
            'counts' => [
                'open' => InboxMessage::query()->whereBelongsTo($workspace)->open()->count(),
                'awaiting' => InboxMessage::query()->whereBelongsTo($workspace)->awaitingReply()->count(),
            ],
            'channels' => $workspace->socialAccounts()->get()->map(fn (SocialAccount $account): array => [
                'id' => $account->id,
                'platform' => $account->platform->value,
                'display_label' => (string) $account->display_label,
                'username' => $account->username,
                'avatar_url' => $account->avatar_url,
                'status' => $account->status->value,
                'unavailable' => InboxNetworks::unavailableReason($account),
            ])->values()->all(),
            'filters' => [
                'status' => $status?->value,
                'intent' => $request->validated('intent'),
                'channel' => $request->validated('channel'),
            ],
            'canReply' => $user->can('publishDirectly', $workspace),
        ]);
    }

    public function update(UpdateInboxMessageRequest $request, InboxMessage $message): RedirectResponse
    {
        $this->ensureInWorkspace($request->user()->currentWorkspace, $message);
        $validated = $request->validated();

        if (array_key_exists('status', $validated)) {
            $message->status = Status::from((string) data_get($validated, 'status'));
        }

        if (array_key_exists('read', $validated)) {
            $message->read_at = $this->readAt($message, (bool) data_get($validated, 'read'));
        }

        $message->save();

        return back();
    }

    public function reply(ReplyToInboxMessageRequest $request, InboxMessage $message): RedirectResponse
    {
        $this->ensureInWorkspace($request->user()->currentWorkspace, $message);

        try {
            ReplyToInboxMessage::execute($message, (string) $request->validated('text'), $request->user(), (bool) $request->validated('resolve', false));
        } catch (InboxException|AnalyticsCollectionException $exception) {
            return back()->with('flash.error', $exception->getMessage());
        }

        return back()->with('flash.success', 'Reply sent.');
    }

    /** Checks every channel the Inbox can read now, instead of waiting for the next sync. */
    public function sync(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('createPost', $request->user()->currentWorkspace), HttpResponse::HTTP_FORBIDDEN);

        $request->user()->currentWorkspace->socialAccounts()->get()
            ->filter(fn (SocialAccount $account): bool => InboxNetworks::reads($account))
            ->each(fn (SocialAccount $account) => SyncInboxForAccount::dispatch($account));

        return back()->with('flash.success', 'Checking for new messages.');
    }

    private function selected(Workspace $workspace, ?string $id): ?InboxMessage
    {
        if (blank($id)) {
            return null;
        }

        $message = InboxMessage::query()->whereBelongsTo($workspace)->with('socialAccount:id,display_name,avatar_url')->find($id);

        if ($message !== null && $message->read_at === null) {
            $message->forceFill(['read_at' => now()])->save();
        }

        return $message;
    }

    private function readAt(InboxMessage $message, bool $read): mixed
    {
        if (! $read) {
            return null;
        }

        return $message->read_at ?? now();
    }

    private function ensureInWorkspace(Workspace $workspace, InboxMessage $message): void
    {
        abort_unless($message->workspace_id === $workspace->id, HttpResponse::HTTP_NOT_FOUND);
    }
}
