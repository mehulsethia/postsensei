<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;

/**
 * Create > Remix: paste a post, let the AI suggest angles, pick one, write the draft and open
 * it in the composer, unsaved. The Intelligence service is faked; the page and composer are real.
 */
test('a pasted post becomes a draft from a suggested angle, opened in the composer', function () {
    enableIntelligence();
    $user = brandBrainBrowserUser();
    $brandId = '0193a4b2-0000-7000-8000-000000000001';
    fakeBrandBrainForBrowser($brandId, $user->id);
    Http::fake([
        intelligenceUrl('/v1/angles') => Http::response(['data' => [
            'id' => '0193a4b2-0000-7000-8000-0000000000f2', 'brand_id' => $brandId, 'task' => 'angles.suggest', 'task_version' => '1.0.0', 'provider' => 'fixture', 'model' => 'fixture-draft-1',
            'output' => ['why_it_works' => 'A promise, then a scannable list.', 'angles' => [
                ['title' => 'Frameworks are scaffolding', 'angle' => 'Argue that structure only helps once you have a point.', 'hook' => 'A framework can organize a post.', 'framework' => 'prep'],
                ['title' => 'My go-to framework', 'angle' => 'Share the one framework you use most.', 'hook' => 'I use one framework.', 'framework' => 'star'],
                ['title' => 'A checklist', 'angle' => 'Turn the list into steps.', 'hook' => 'Three steps.', 'framework' => null],
            ]],
            'usage' => ['input_tokens' => 1, 'output_tokens' => 1, 'estimated_cost_micros' => 1, 'actual_cost_micros' => 0, 'price_version' => 'x'],
            'replayed' => false,
        ]], 201),
    ]);
    connectAiTo($user);
    $this->actingAs($user);

    $page = visit(route('app.create.remix.index'));
    waitFor($page, '@remix-tab-paste');
    $page->click('@remix-tab-paste');
    waitFor($page, '@remix-paste-text');
    $page->select('@remix-paste-network', 'threads')
        ->type('@remix-paste-author', 'Chase Dimond')
        ->type('@remix-paste-text', 'The best social media content frameworks for building authority: AIDA, STAR, FAB.')
        ->click('@remix-paste-use');

    waitFor($page, '@remix-source-preview');
    $page->assertSeeIn('@remix-source-author', 'Chase Dimond')
        ->click('@remix-mode-angle');
    waitFor($page, '@remix-suggest-angles');
    $page->click('@remix-suggest-angles');

    waitFor($page, '@remix-angle-0');
    $page->assertSeeIn('@remix-why-it-works', 'A promise, then a scannable list.')
        ->click('@remix-angle-0');
    waitForState($page, '@remix-framework', "element.value === 'prep'");
    $page->click('@remix-generate');

    waitFor($page, '@remix-draft');
    $page->assertValue('@remix-draft', "Ninety mornings of writing changed how I build.\n\nAsk me anything.")
        ->click('@remix-open-composer');

    waitForOpen($page, '@post-composer-dialog');
    waitFor($page, '@composer-base-content');
    $page->assertValue('@composer-base-content', "Ninety mornings of writing changed how I build.\n\nAsk me anything.")
        ->assertNoJavaScriptErrors();

    expect($user->currentWorkspace->posts()->count())->toBe(0);

    Http::assertSent(fn (HttpClientRequest $request) => $request->url() === intelligenceUrl('/v1/generations')
        && intelligenceWireBody($request)['mode'] === 'angle'
        && intelligenceWireBody($request)['framework'] === 'prep'
        && str_starts_with(intelligenceWireBody($request)['angle'], 'Frameworks are scaffolding:')
        && intelligenceWireBody($request)['source']['author_name'] === 'Chase Dimond');
});

test('the Remix tab sits between Saved and Carousels', function () {
    enableIntelligence();
    $user = brandBrainBrowserUser();
    fakeBrandBrainForBrowser('0193a4b2-0000-7000-8000-000000000001', $user->id);
    $this->actingAs($user);

    $page = visit(route('app.create.ideas.index'));
    waitFor($page, '@create-tab-remix');

    expect(elementsMap($page, '@create-tabs a', 'element.dataset.testid'))
        ->toBe(['create-tab-ideas', 'create-tab-templates', 'create-tab-feeds', 'create-tab-saved', 'create-tab-remix', 'create-tab-carousels', 'create-tab-media', 'create-tab-brand']);
    $page->assertNoJavaScriptErrors();
});
