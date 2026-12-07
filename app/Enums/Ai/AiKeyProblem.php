<?php

declare(strict_types=1);

namespace App\Enums\Ai;

/**
 * Why an in-app AI call could not run on the workspace's key. Each problem has its copy in
 * `ai_keys.problems.<value>` (`title`, `body` for an admin, `member_body` for someone who
 * cannot change the key), shown in the toast or prompt of the feature that was used.
 */
enum AiKeyProblem: string
{
    /** The workspace has no AI key (and the app's own keys are not offered). */
    case Missing = 'missing';

    /** The provider refused the key: wrong, revoked, or without access. */
    case Rejected = 'rejected';

    /** The key's account has no credits or quota left. */
    case OutOfCredits = 'out_of_credits';

    /** The provider is limiting how fast the key may call it; waiting fixes it. */
    case RateLimited = 'rate_limited';

    /** The key cannot use the model picked for it. */
    case ModelUnavailable = 'model_unavailable';

    /** The provider could not be reached or failed on its side. */
    case Unavailable = 'unavailable';

    /** A problem only an admin fixes in Settings > AI, so its prompt links there. */
    public function fixedInSettings(): bool
    {
        return match ($this) {
            self::Missing, self::Rejected, self::OutOfCredits, self::ModelUnavailable => true,
            self::RateLimited, self::Unavailable => false,
        };
    }
}
