<?php

declare(strict_types=1);

namespace App\Services\Social;

use App\Enums\SocialAccount\LocalPublishOutcome;
use App\Enums\SocialAccount\Platform;
use App\Exceptions\PlatformUnavailableException;
use App\Exceptions\TokenExpiredException;
use App\Models\Post;
use App\Models\SocialAccount;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use LogicException;

class LocalPublishFixture
{
    private const string ACCOUNT_PREFIX = 'postsensei-local-fixture:';

    public const string UNAVAILABLE = 'The local publishing fixture is unavailable in this environment.';

    public static function enabled(): bool
    {
        return app()->environment(['local', 'testing']) && config('trypost.local_publish_fixture');
    }

    public static function matches(SocialAccount $account): bool
    {
        return str_starts_with($account->platform_user_id, self::ACCOUNT_PREFIX);
    }

    public static function accountIdentity(LocalPublishOutcome $outcome): string
    {
        return self::ACCOUNT_PREFIX.$outcome->value;
    }

    public static function verify(SocialAccount $account): bool
    {
        if (! self::enabled() || $account->platform !== Platform::LinkedIn) {
            throw new TokenExpiredException(self::UNAVAILABLE);
        }

        return true;
    }

    /** @return array{id: string, local_delivery_unknown: bool} */
    public function publish(Post $post): array
    {
        $account = $post->socialAccount;

        if (! self::enabled() || $account === null || ! self::matches($account) || $account->platform !== Platform::LinkedIn) {
            throw new LogicException(self::UNAVAILABLE);
        }

        $outcome = LocalPublishOutcome::from(Str::after($account->platform_user_id, self::ACCOUNT_PREFIX));

        if ($outcome === LocalPublishOutcome::Retry && blank(data_get($post->error_context, 'processing_retry_count'))) {
            throw new PlatformUnavailableException('Local fixture simulated a temporary provider outage.', 503, retryDelaySeconds: 10, maxRetries: 1);
        }

        $receipt = $this->receiptId($post);

        if (Cache::store('database')->add($receipt, $receipt, now()->addDays(7))) {
            Log::info('Local fixture recorded publication receipt', ['post_id' => $post->id, 'receipt' => $receipt]);
        }

        return [
            'id' => $receipt,
            'local_delivery_unknown' => $outcome === LocalPublishOutcome::Unknown,
        ];
    }

    public function confirmedReceipt(Post $post): ?string
    {
        $receipt = $this->receiptId($post);

        if ($post->platform_post_id !== $receipt || Cache::store('database')->get($receipt) !== $receipt) {
            return null;
        }

        return $receipt;
    }

    private function receiptId(Post $post): string
    {
        return "postsensei-local-receipt:{$post->id}";
    }
}
