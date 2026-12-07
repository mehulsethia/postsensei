<?php

declare(strict_types=1);

namespace App\Actions\Workspace;

use App\Actions\Media\DeleteOwnedMedia;
use App\Enums\SocialAccount\Platform;
use App\Jobs\Intelligence\PurgeIntelligenceWorkspace;
use App\Models\Post;
use App\Models\Workspace;
use App\Services\Intelligence\IntelligenceClient;
use App\Support\Social\GoogleBusinessDerivativeCleaner;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PurgeWorkspace
{
    /**
     * Delete every media row of the workspace (files go after commit) and the
     * workspace itself, the copies of its saved posts' images, and its Brand Brain in the
     * Intelligence service (queued once the delete commits). Related posts/accounts/labels/etc.
     * cascade via FK.
     */
    public static function execute(Workspace $workspace): void
    {
        $workspace->posts()
            ->where('platform', Platform::GoogleBusiness)
            ->select(['id'])
            ->each(fn (Post $post) => app(GoogleBusinessDerivativeCleaner::class)->cleanup($post));

        DeleteOwnedMedia::forWorkspace($workspace);
        $savedDirectory = "saved/{$workspace->id}";
        DB::afterCommit(fn (): bool => Storage::deleteDirectory($savedDirectory));

        if (IntelligenceClient::enabled()) {
            PurgeIntelligenceWorkspace::dispatch($workspace->user_id ?? PurgeIntelligenceWorkspace::SYSTEM_USER, (string) $workspace->id)->afterCommit();
        }

        $workspace->delete();
    }
}
