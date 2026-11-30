<?php

declare(strict_types=1);

namespace App\Services\Carousel;

use App\Enums\Carousel\ThreadSource;
use App\Enums\SocialAccount\Platform;
use App\Exceptions\Analytics\AnalyticsCollectionException;
use App\Exceptions\Carousel\ThreadImportException;
use App\Models\SocialAccount;
use App\Models\Workspace;
use App\Support\Analytics\AnalyticsAccessToken;
use App\Support\Carousel\ImportedThread;
use App\Support\Carousel\ThreadPost;
use App\Support\Carousel\ThreadUrl;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Uri;

/**
 * Reads a thread of the workspace's own Threads channel. Threads has no public read of other
 * people's posts, so the link's handle must be a connected Threads channel. The post is found
 * by its shortcode among the channel's recent posts (`/me/threads`), then the channel's own
 * replies are followed down its conversation (`/{id}/conversation`, threads_read_replies),
 * one reply to the post before at a time, which is how a thread is written.
 */
class ThreadsThreadReader
{
    /** Pages of 100 recent posts searched for the link's shortcode. */
    private const int POST_PAGES = 5;

    /** Pages of 100 replies read from the conversation. */
    private const int CONVERSATION_PAGES = 5;

    private const int TIMEOUT_SECONDS = 20;

    public function read(Workspace $workspace, ThreadUrl $url): ImportedThread
    {
        $account = $this->account($workspace, $url->handle);
        $root = $this->findPost($account, $url->postId);
        $posts = [$this->post($root)];
        $replies = $this->ownReplies($account, (string) data_get($root, 'id'));
        $currentId = (string) data_get($root, 'id');

        foreach ($replies as $_) {
            $next = $this->replyTo($replies, $currentId);

            if ($next === null) {
                break;
            }

            $posts[] = $this->post($next);
            $currentId = (string) data_get($next, 'id');
        }

        $handle = (string) $account->username;

        return new ImportedThread(
            source: ThreadSource::Threads,
            authorName: $this->authorName($account),
            authorHandle: $handle,
            url: (string) data_get($root, 'permalink', ''),
            posts: array_values(array_filter($posts, fn (ThreadPost $post): bool => filled($post->text) || filled($post->photoUrl))),
            avatarPath: $account->getRawOriginal('avatar_url'),
        );
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function post(array $row): ThreadPost
    {
        return new ThreadPost(trim((string) data_get($row, 'text', '')), $this->photoUrl($row));
    }

    /**
     * The post's photo, or the first photo of a carousel post. Videos are left out.
     *
     * @param  array<string, mixed>  $row
     */
    private function photoUrl(array $row): ?string
    {
        if (data_get($row, 'media_type') === 'IMAGE') {
            return $this->stringOrNull(data_get($row, 'media_url'));
        }

        if (data_get($row, 'media_type') !== 'CAROUSEL_ALBUM') {
            return null;
        }

        $child = collect((array) data_get($row, 'children.data', []))
            ->first(fn (mixed $item): bool => is_array($item) && data_get($item, 'media_type') === 'IMAGE');

        return $this->stringOrNull(data_get($child, 'media_url'));
    }

    private function stringOrNull(mixed $value): ?string
    {
        if (! is_string($value) || blank($value)) {
            return null;
        }

        return $value;
    }

    private function authorName(SocialAccount $account): string
    {
        if (filled($account->display_name)) {
            return (string) $account->display_name;
        }

        return (string) $account->username;
    }

    /**
     * The next page's URL, followed only on the Graph API's own host.
     */
    private function nextPage(Response $response): string
    {
        $next = (string) data_get($response->json(), 'paging.next', '');

        if (blank($next)) {
            return '';
        }

        $apiHost = Uri::of((string) config('trypost.platforms.threads.graph_api'))->host();

        if (Uri::of($next)->host() !== $apiHost) {
            return '';
        }

        return $next;
    }

    private function account(Workspace $workspace, string $handle): SocialAccount
    {
        $account = $workspace->socialAccounts()
            ->where('platform', Platform::Threads)
            ->get()
            ->first(fn (SocialAccount $candidate): bool => strcasecmp((string) $candidate->username, $handle) === 0);

        if ($account === null) {
            throw ThreadImportException::threadsNotConnected($handle);
        }

        return $account;
    }

    /**
     * @return array<string, mixed>
     */
    private function findPost(SocialAccount $account, string $shortcode): array
    {
        $api = (string) config('trypost.platforms.threads.graph_api');
        $url = "{$api}/me/threads";
        $query = ['fields' => 'id,shortcode,permalink,text,media_type,media_url,children{media_type,media_url}', 'limit' => 100];

        for ($page = 0; $page < self::POST_PAGES && filled($url); $page++) {
            $response = $this->get($account, $url, $query);
            $match = collect((array) data_get($response->json(), 'data', []))
                ->first(fn (mixed $post): bool => is_array($post) && data_get($post, 'shortcode') === $shortcode);

            if (is_array($match)) {
                return $match;
            }

            $url = $this->nextPage($response);
            $query = [];
        }

        throw ThreadImportException::threadsPostNotFound();
    }

    /**
     * The channel's own replies in the post's conversation, oldest first.
     *
     * @return list<array<string, mixed>>
     */
    private function ownReplies(SocialAccount $account, string $rootId): array
    {
        $api = (string) config('trypost.platforms.threads.graph_api');
        $url = "{$api}/{$rootId}/conversation";
        $query = ['fields' => 'id,text,username,timestamp,replied_to,media_type,media_url,children{media_type,media_url}', 'reverse' => 'false', 'limit' => 100];
        $replies = [];

        for ($page = 0; $page < self::CONVERSATION_PAGES && filled($url); $page++) {
            $response = $this->get($account, $url, $query);

            foreach ((array) data_get($response->json(), 'data', []) as $reply) {
                if (is_array($reply) && strcasecmp((string) data_get($reply, 'username', ''), (string) $account->username) === 0) {
                    $replies[] = $reply;
                }
            }

            $url = $this->nextPage($response);
            $query = [];
        }

        return collect($replies)->sortBy(fn (array $reply): string => (string) data_get($reply, 'timestamp', ''))->values()->all();
    }

    /**
     * The channel's first reply to the given post, if any.
     *
     * @param  list<array<string, mixed>>  $replies
     * @return array<string, mixed>|null
     */
    private function replyTo(array $replies, string $postId): ?array
    {
        return collect($replies)->first(fn (array $reply): bool => (string) data_get($reply, 'replied_to.id', '') === $postId);
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function get(SocialAccount $account, string $url, array $query): Response
    {
        try {
            $response = Http::acceptJson()
                ->timeout(self::TIMEOUT_SECONDS)
                ->withToken(AnalyticsAccessToken::for($account))
                ->get($url, $query);
        } catch (ConnectionException|AnalyticsCollectionException) {
            throw ThreadImportException::unavailable();
        }

        if (! $response->successful()) {
            throw ThreadImportException::unavailable();
        }

        return $response;
    }
}
