<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Post\FinalizePostPublication;
use App\Enums\Post\PublishStatus;
use App\Enums\SocialAccount\Platform;
use App\Events\PostStatusUpdated;
use App\Models\Post;
use App\Services\Social\LocalPublishFixture;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReconcileLocalPublication extends Command
{
    protected $signature = 'local:reconcile-publish {post : Local post ID}';

    protected $description = 'Confirm an ambiguous simulated publication using its local receipt';

    public function handle(LocalPublishFixture $fixture, FinalizePostPublication $finalize): int
    {
        if (! LocalPublishFixture::enabled()) {
            $this->error(LocalPublishFixture::UNAVAILABLE);

            return self::FAILURE;
        }

        $postId = (string) $this->argument('post');

        if (! Str::isUuid($postId)) {
            $this->error('Invalid post ID.');

            return self::FAILURE;
        }

        $post = DB::transaction(function () use ($postId, $fixture): ?Post {
            $post = Post::query()->with('socialAccount')->lockForUpdate()->find($postId);
            $account = $post?->socialAccount;

            if ($account === null || $account->workspace_id !== $post->workspace_id || $account->platform !== Platform::LinkedIn || ! LocalPublishFixture::matches($account)) {
                return null;
            }

            if ($post->publish_status !== PublishStatus::PendingReview) {
                return null;
            }

            $receipt = $fixture->confirmedReceipt($post);

            if ($receipt === null) {
                return null;
            }

            $post->markPublicationPublished($receipt);

            return $post;
        });

        if ($post === null) {
            $this->error('No matching receipt for a pending local publication.');

            return self::FAILURE;
        }

        $finalize->handle($post);
        PostStatusUpdated::dispatch($post->fresh());
        $this->info('Local publication confirmed.');

        return self::SUCCESS;
    }
}
