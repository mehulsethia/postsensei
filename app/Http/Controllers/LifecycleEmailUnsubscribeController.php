<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\NotificationPreference;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The unsubscribe link of the founder emails (signed, no sign-in needed). Opening it
 * only asks; the button turns the user's "Tips from the founder" switch off, so a link
 * scanner that opens every URL never unsubscribes anyone. Mail apps' one-click
 * unsubscribe (RFC 8058) posts straight to `store`, which is why it skips CSRF.
 */
class LifecycleEmailUnsubscribeController extends Controller
{
    public function show(User $user): Response
    {
        return Inertia::render('emails/Unsubscribe', [
            'email' => $user->email,
            'unsubscribed' => ! $user->wantsProductTips(),
            'unsubscribeUrl' => URL::signedRoute('lifecycle-emails.unsubscribe.store', ['user' => $user]),
        ]);
    }

    public function store(Request $request, User $user): RedirectResponse|HttpResponse
    {
        NotificationPreference::updateOrCreate(['user_id' => $user->id], ['product_tips' => false]);

        if (! $request->inertia()) {
            return response()->noContent();
        }

        return redirect()->to(URL::signedRoute('lifecycle-emails.unsubscribe.show', ['user' => $user]));
    }
}
