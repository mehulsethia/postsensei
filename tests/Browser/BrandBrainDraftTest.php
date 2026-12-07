<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;

/**
 * Create > Brand Brain hands a generated draft to the existing composer, unsaved: the
 * Intelligence service is faked, everything after it is the real page and composer.
 */
test('a generated draft opens in the existing composer for review, unsaved', function () {
    enableIntelligence();
    $user = brandBrainBrowserUser();
    $brandId = '0193a4b2-0000-7000-8000-000000000001';
    fakeBrandBrainForBrowser($brandId, $user->id);
    connectAiTo($user);
    $this->actingAs($user);

    $page = visit(route('app.create.brand.index'));
    waitFor($page, '@brand-section-generate');
    $page->click('@brand-section-generate');
    waitFor($page, '@brand-generate-topic');

    $page->select('@brand-generate-pillar', '0193a4b2-0000-7000-8000-0000000000e2')
        ->type('@brand-generate-topic', 'Writing every morning as a founder')
        ->click('@brand-generate-submit');

    waitFor($page, '@brand-generate-draft');
    $page->assertValue('@brand-generate-draft', "Ninety mornings of writing changed how I build.\n\nAsk me anything.")
        ->assertSeeIn('@brand-generation-context', 'Founder writing (v1)');

    $page->clear('@brand-generate-draft')->type('@brand-generate-draft', 'Edited before the composer.');
    $page->click('@brand-generate-open-composer');

    waitForOpen($page, '@post-composer-dialog');
    waitFor($page, '@composer-base-content');
    $page->assertValue('@composer-base-content', 'Edited before the composer.')
        ->assertNoJavaScriptErrors();

    expect($user->currentWorkspace->posts()->count())->toBe(0);

    Http::assertSent(fn (HttpClientRequest $request) => $request->url() === intelligenceUrl('/v1/generations')
        && intelligenceWireBody($request)['pillar_entry_id'] === '0193a4b2-0000-7000-8000-0000000000e2'
        && intelligenceAssertion($request)['wid'] === $user->current_workspace_id);
});

test('the Brand Brain tab is hidden while the service is disabled', function () {
    config(['intelligence.enabled' => false]);
    $this->actingAs(brandBrainBrowserUser());

    $page = visit(route('app.create.ideas.index'));
    waitFor($page, '@create-tab-ideas');

    $page->assertMissing('@create-tab-brand')->assertNoJavaScriptErrors();
});
