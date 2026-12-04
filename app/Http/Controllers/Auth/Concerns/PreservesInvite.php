<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth\Concerns;

use App\Models\Invite;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Carries the invite id across the OAuth round-trip via session, mirroring
 * PreservesAttributionParameters.
 */
trait PreservesInvite
{
    private function storeInvite(Request $request): void
    {
        $request->session()->put('oauth_invite_id', $request->string('invite')->toString());
    }

    private function retrieveInvite(): ?string
    {
        return session()->pull('oauth_invite_id');
    }

    /**
     * Mirrors the registration.enabled middleware: self-hosted requires a
     * real invite to register, unless local registration is explicitly
     * turned on in the local environment.
     */
    private function resolveInviteForRegistration(): ?Invite
    {
        $invite = Invite::fromId($this->retrieveInvite());

        if ($invite) {
            return $invite;
        }

        if (! config('trypost.self_hosted')) {
            return null;
        }

        if (app()->isLocal() && config('trypost.local_registration')) {
            return null;
        }

        throw new NotFoundHttpException;
    }

    private function inviteEmailMismatchRedirect(?Invite $invite, ?string $oauthEmail): ?RedirectResponse
    {
        if ($invite && ! $invite->isFor($oauthEmail)) {
            return redirect()->route('login')->withErrors([
                'email' => __('settings.members.flash.wrong_email'),
            ]);
        }

        return null;
    }
}
