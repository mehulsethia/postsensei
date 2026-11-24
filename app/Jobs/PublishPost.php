<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Actions\Post\FinalizePostPublication;
use App\Enums\Post\Status;
use App\Models\Post;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class PublishPost implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public Post $post) {}

    public function handle(): void
    {
        $post = DB::transaction(function (): ?Post {
            $post = Post::query()->lockForUpdate()->find($this->post->id);

            if ($post === null || $post->publish_status->isClosed() || ! in_array($post->status, [Status::Scheduled, Status::Publishing], true)) {
                return null;
            }

            if ($post->status === Status::Scheduled) {
                $post->markAsPublishing();
            }

            return $post;
        });

        if ($post === null) {
            return;
        }

        $this->post = $post;

        if (! $this->post->hasChannel()) {
            app(FinalizePostPublication::class)->handle($this->post);

            return;
        }

        PublishToSocialPlatform::dispatch($this->post);
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('PublishPost job failed', [
            'post_id' => $this->post->id,
            'error' => $exception?->getMessage(),
        ]);

        app(FinalizePostPublication::class)->handle($this->post);
    }
}
