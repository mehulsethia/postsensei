<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\SocialAccount\LocalPublishOutcome;
use App\Enums\SocialAccount\Platform;
use App\Enums\SocialAccount\Status;
use App\Models\SocialAccount;
use App\Models\Workspace;
use App\Services\Social\LocalPublishFixture;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class CreateLocalSocialFixture extends Command
{
    protected $signature = 'local:social-fixture {workspace : Local workspace ID} {outcome=success : success, retry or unknown}';

    protected $description = 'Add a simulated LinkedIn channel to a local workspace';

    public function handle(): int
    {
        if (! LocalPublishFixture::enabled()) {
            $this->error(LocalPublishFixture::UNAVAILABLE);

            return self::FAILURE;
        }

        $outcome = LocalPublishOutcome::tryFrom((string) $this->argument('outcome'));

        if ($outcome === null) {
            $this->error('Choose success, retry or unknown.');

            return self::FAILURE;
        }

        $workspaceId = (string) $this->argument('workspace');
        $workspace = Str::isUuid($workspaceId) ? Workspace::find($workspaceId) : null;

        if ($workspace === null) {
            $this->error('Workspace not found.');

            return self::FAILURE;
        }

        $account = SocialAccount::connectIdentity(
            $workspace,
            Platform::LinkedIn,
            LocalPublishFixture::accountIdentity($outcome),
            [
                'display_name' => "Local publishing fixture ({$outcome->value})",
                'access_token' => 'local-fixture-no-credentials',
                'status' => Status::Connected,
                'scopes' => ['w_member_social'],
                'last_verified_at' => now(),
            ],
        );

        $this->info("Fixture channel: {$account->id}");

        return self::SUCCESS;
    }
}
