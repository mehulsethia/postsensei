<?php

declare(strict_types=1);

use App\Models\CarouselTemplate;
use App\Models\SocialAccount;
use App\Models\User;
use App\Models\Workspace;

/**
 * Create > Carousels: pasted text becomes slides, the preview draws them, and the rendered
 * files open in the existing composer, unsaved. Chrome is swapped for a fake renderer.
 */
function carouselsBrowserUser(): User
{
    $user = User::factory()->create(['name' => 'Mehul Sethia']);
    $workspace = Workspace::factory()->create(['account_id' => $user->account_id, 'user_id' => $user->id]);
    $workspace->members()->attach($user->id, membershipPivot('admin'));
    $user->update(['current_workspace_id' => $workspace->id]);
    subscribeAccount($user->account);
    SocialAccount::factory()->linkedin()->create(['workspace_id' => $workspace->id]);

    return $user->fresh();
}

test('pasted text becomes slides, previews and opens in the composer as a PDF', function () {
    $renderer = fakeCarouselRenderer();
    $user = carouselsBrowserUser();
    connectAiTo($user);
    $this->actingAs($user);

    $page = visit(route('app.create.carousels.index'));
    waitFor($page, '@carousels-page');

    $page->type('@carousel-source', "Hiring lessons\nWhat a year of hiring taught me.\n\nSpeed wins\nClose every loop in 5 days.\n\nScreen for ownership\nNot output.")
        ->click('@carousel-split');

    waitForCount($page, '[data-testid^="carousel-slide-"][data-testid$="-heading"]', 3);
    $page->assertValue('@carousel-slide-0-heading', 'Hiring lessons')
        ->assertValue('@carousel-slide-1-body', 'Close every loop in 5 days.')
        ->assertSeeIn('@carousel-slide-count', '3 of 15 slides');

    waitForState($page, '@carousel-preview-frame', "element.getAttribute('srcdoc').includes('Screen for ownership')");

    $page->click('@carousel-slide-2-up');
    $page->assertValue('@carousel-slide-1-heading', 'Screen for ownership');

    $page->click('@carousel-open-composer');

    waitForOpen($page, '@post-composer-dialog');
    waitFor($page, '@composer-media-item');
    $page->assertCount('@composer-media-item', 1)->assertNoJavaScriptErrors();

    expect($renderer->calls)->toHaveCount(1)
        ->and($renderer->calls[0]['slides'])->toBe(3)
        ->and($user->currentWorkspace->posts()->count())->toBe(0);
});

test('a template is created in the dialog and picked for the next carousel', function () {
    $user = carouselsBrowserUser();
    connectAiTo($user);
    $this->actingAs($user);

    $page = visit(route('app.create.carousels.index'));
    waitFor($page, '@carousels-page');

    $page->click('@carousel-template-new');
    waitForOpen($page, '@carousel-template-dialog');
    waitFor($page, '@carousel-preview-frame');

    $page->type('@carousel-template-name', 'Editorial me')
        ->click('@carousel-template-layout-editorial')
        ->click('@carousel-template-save');

    waitForGone($page, '@carousel-template-dialog');
    waitForText($page, '@carousel-template-select option', 'Editorial me');
    $page->assertNoJavaScriptErrors();

    expect(CarouselTemplate::query()->sole())
        ->name->toBe('Editorial me')
        ->workspace_id->toBe($user->current_workspace_id);
});

test('the Carousels tab sits with the other Create tabs', function () {
    $user = carouselsBrowserUser();
    connectAiTo($user);
    $this->actingAs($user);

    $page = visit(route('app.create.ideas.index'));
    waitFor($page, '@create-tab-carousels');
    $page->click('@create-tab-carousels');

    waitFor($page, '@carousels-page');
    $page->assertNoJavaScriptErrors();
});
