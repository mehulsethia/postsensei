<?php

declare(strict_types=1);

use App\Models\User;
use App\Models\Workspace;

/**
 * The cookie banner (`CookieConsentBanner`, `lib/cookieConsent.ts`): Google Tag Manager loads
 * only once marketing cookies are granted, the answer is kept in the `postsensei_consent`
 * cookie, and "Cookie settings" opens it again. Without GTM or PostHog it never shows.
 */
const GTM_SCRIPT = 'document.querySelector(\'script[src*="googletagmanager.com/gtm.js"]\') !== null';

/**
 * The answer stored in the consent cookie, decoded.
 *
 * @return array<string, mixed>|null
 */
function storedCookieConsent(mixed $page): ?array
{
    $raw = $page->script(<<<'JS'
        (() => {
            const entry = document.cookie.split('; ').find((cookie) => cookie.startsWith('postsensei_consent='));

            return entry === undefined ? null : decodeURIComponent(entry.slice('postsensei_consent='.length));
        })()
    JS);

    if ($raw === null) {
        return null;
    }

    return json_decode($raw, true);
}

test('no banner shows when nothing asks for consent', function () {
    config(['services.gtm.id' => null]);

    $page = visit(route('app.home'));
    waitFor($page, '@landing-get-started-footer');
    letPageRun($page, 300);

    $page->assertMissing('@cookie-consent')
        ->assertMissing('@landing-cookie-settings')
        ->assertNoJavaScriptErrors();
});

test('rejecting keeps Google Tag Manager out and is remembered', function () {
    config(['services.gtm.id' => 'GTM-TEST123']);

    $page = visit(route('app.home'));
    waitFor($page, '@cookie-consent');
    $page->assertScript(GTM_SCRIPT, false);

    $page->click('@cookie-consent-reject');
    waitForGone($page, '@cookie-consent');

    expect(storedCookieConsent($page))->toEqual(['version' => 1, 'analytics' => false, 'marketing' => false]);
    $page->assertScript(GTM_SCRIPT, false);

    $page->navigate(route('pricing'));
    waitFor($page, '@landing-cookie-settings');
    letPageRun($page, 300);
    $page->assertMissing('@cookie-consent')
        ->assertScript(GTM_SCRIPT, false)
        ->assertNoJavaScriptErrors();
});

test('accepting loads Google Tag Manager and tells it what was granted', function () {
    config(['services.gtm.id' => 'GTM-TEST123']);

    $page = visit(route('app.home'));
    waitFor($page, '@cookie-consent');

    $page->click('@cookie-consent-accept');
    waitForGone($page, '@cookie-consent');
    waitForCondition($page, GTM_SCRIPT);

    expect(storedCookieConsent($page))->toEqual(['version' => 1, 'analytics' => true, 'marketing' => true])
        ->and($page->script("window.dataLayer.some((item) => item.event === 'cookie_consent' && item.marketing_consent === 'granted')"))->toBeTrue();

    $page->navigate(route('pricing'));
    waitForCondition($page, GTM_SCRIPT);
    $page->assertMissing('@cookie-consent');
});

test('choices are saved per category and reopen from Cookie settings', function () {
    config(['services.gtm.id' => 'GTM-TEST123']);

    $page = visit(route('app.home'));
    waitFor($page, '@cookie-consent');
    $page->click('@cookie-consent-customize');
    waitFor($page, '@cookie-consent-marketing');
    $page->assertMissing('@cookie-consent-analytics')
        ->assertAttribute('@cookie-consent-marketing', 'aria-checked', 'false');

    $page->click('@cookie-consent-marketing');
    waitForState($page, '@cookie-consent-marketing', "element.getAttribute('aria-checked') === 'true'");
    $page->click('@cookie-consent-save');
    waitForGone($page, '@cookie-consent');
    waitForCondition($page, GTM_SCRIPT);
    expect(storedCookieConsent($page))->toEqual(['version' => 1, 'analytics' => false, 'marketing' => true]);

    $page->click('@landing-cookie-settings');
    waitFor($page, '@cookie-consent-marketing');
    $page->assertAttribute('@cookie-consent-marketing', 'aria-checked', 'true');

    $page->click('@cookie-consent-close');
    waitForGone($page, '@cookie-consent');
    expect(storedCookieConsent($page))->toEqual(['version' => 1, 'analytics' => false, 'marketing' => true]);
    $page->assertNoJavaScriptErrors();
});

test('a signed-in user opens Cookie settings from the account menu', function () {
    config(['services.gtm.id' => 'GTM-TEST123']);

    $user = User::factory()->create();
    $workspace = Workspace::factory()->create(['user_id' => $user->id, 'account_id' => $user->account_id]);
    $workspace->members()->attach($user->id, membershipPivot('admin'));
    $user->update(['current_workspace_id' => $workspace->id]);
    subscribeAccount($user->account);
    connectAiTo($user);
    $this->actingAs($user);

    $page = visit(route('app.dashboard'));
    waitFor($page, '@cookie-consent');
    $page->click('@cookie-consent-reject');
    waitForGone($page, '@cookie-consent');

    $page->click('@sidebar-workspace-menu');
    waitFor($page, '@sidebar-cookie-settings');
    $page->click('@sidebar-cookie-settings');
    waitFor($page, '@cookie-consent-marketing');

    $page->assertAttribute('@cookie-consent-marketing', 'aria-checked', 'false')
        ->assertNoJavaScriptErrors();
});
