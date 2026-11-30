<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Inbox\Intent;
use App\Enums\Inbox\Sentiment;
use App\Enums\Inbox\Status;
use App\Enums\SocialAccount\Platform;
use Database\Factories\InboxMessageFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A comment, reply or mention on one of the workspace's channels, brought in by the Inbox sync.
 * `reply_context` keeps what the network needs to answer it (Bluesky's root and parent refs,
 * a Mastodon account handle).
 */
class InboxMessage extends Model
{
    /** @use HasFactory<InboxMessageFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'workspace_id',
        'social_account_id',
        'post_id',
        'platform',
        'remote_id',
        'remote_post_id',
        'permalink',
        'post_excerpt',
        'author_name',
        'author_handle',
        'author_avatar_url',
        'text',
        'reply_context',
        'intent',
        'sentiment',
        'status',
        'received_at',
        'read_at',
        'replied_at',
        'reply_text',
        'reply_remote_id',
        'replied_by',
    ];

    protected $attributes = [
        'status' => Status::DEFAULT->value,
    ];

    protected function casts(): array
    {
        return [
            'platform' => Platform::class,
            'intent' => Intent::class,
            'sentiment' => Sentiment::class,
            'status' => Status::class,
            'reply_context' => 'array',
            'received_at' => 'immutable_datetime',
            'read_at' => 'immutable_datetime',
            'replied_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Workspace, $this> */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /** @return BelongsTo<SocialAccount, $this> */
    public function socialAccount(): BelongsTo
    {
        return $this->belongsTo(SocialAccount::class);
    }

    /** @return BelongsTo<Post, $this> */
    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    /** Messages nobody has answered or resolved yet. */
    public function scopeOpen(Builder $query): void
    {
        $query->where('status', Status::Open);
    }

    /** Open messages that also have no reply: the Home attention bar counts these. */
    public function scopeAwaitingReply(Builder $query): void
    {
        $query->where('status', Status::Open)->whereNull('replied_at');
    }
}
