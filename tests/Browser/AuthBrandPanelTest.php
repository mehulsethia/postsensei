<?php

declare(strict_types=1);

test('the brand panel states what the product does, in the visitor language', function () {
    $page = visit(route('login'));

    waitFor($page, '@auth-brand-panel');

    $page->assertSeeIn('@auth-brand-panel', __('auth.brand_panel.heading'))
        ->assertSeeIn('@auth-brand-points', __('auth.brand_panel.points.brain'))
        ->assertSeeIn('@auth-brand-points', __('auth.brand_panel.points.drafts'))
        ->assertSeeIn('@auth-brand-points', __('auth.brand_panel.points.approval'))
        ->assertSeeIn('@auth-logo', 'Personal Brand OS')
        ->assertMissing('@auth-reviews')
        ->assertNoJavaScriptErrors();

    expect($page->script("document.querySelectorAll('[data-testid=\"auth-brand-points\"] li').length"))->toBe(3);
});

test('the brand panel sits beside login and register only', function (string $route, bool $hasPanel) {
    config(['trypost.self_hosted' => false]);

    $page = visit(route($route));

    $page->assertVisible('@auth-logo');

    $hasPanel
        ? $page->assertPresent('@auth-brand-panel')
        : $page->assertMissing('@auth-brand-panel');

    $page->assertNoJavaScriptErrors();
})->with([
    ['login', true],
    ['password.request', false],
]);

test('the auth column keeps a 16px gutter without overflow on phones', function (string $route) {
    config(['trypost.self_hosted' => false]);

    $page = visit(route($route))->resize(390, 844);
    $page->assertVisible('@auth-logo');

    $layout = $page->script(<<<'JS'
        (() => {
            const email = document.querySelector('#email').getBoundingClientRect();
            return {
                overflow: document.documentElement.scrollWidth > window.innerWidth,
                left: Math.round(email.left),
                right: Math.round(window.innerWidth - email.right),
                height: Math.round(email.height),
            };
        })()
    JS);

    expect($layout)->toBe(['overflow' => false, 'left' => 16, 'right' => 16, 'height' => 32]);
})->with(['login']);
