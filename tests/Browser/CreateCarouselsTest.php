<?php

declare(strict_types=1);

use App\Models\CarouselTemplate;
use App\Models\SocialAccount;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\Http;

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

test('an X thread link becomes slides credited to its author, and the caption links the original', function () {
    $renderer = fakeCarouselRenderer();
    $author = ['id' => '745273', 'screen_name' => 'naval', 'name' => 'Naval'];
    Http::fake([config('trypost.platforms.x.thread_reader').'/2/thread/1002103360646823936' => Http::response([
        'status' => ['author' => $author],
        'thread' => [
            ['text' => 'How to Get Rich (without getting lucky):', 'author' => $author],
            ['text' => 'Seek wealth, not money or status.', 'author' => $author],
        ],
    ])]);
    $user = carouselsBrowserUser();
    connectAiTo($user);
    $this->actingAs($user);

    $page = visit(route('app.create.carousels.index'));
    waitFor($page, '@carousels-page');

    $page->type('@carousel-thread-url', 'https://x.com/naval/status/1002103360646823936')
        ->click('@carousel-thread-import-submit');

    waitForCount($page, '[data-testid^="carousel-slide-"][data-testid$="-heading"]', 3);
    $page->assertValue('@carousel-slide-0-heading', 'How to Get Rich (without getting lucky):')
        ->assertValue('@carousel-slide-2-heading', 'Follow Naval for more')
        ->assertSeeIn('@carousel-import-summary', 'Imported 2 posts by @naval on X.')
        ->assertValue('@carousel-credit', 'author');

    waitForState($page, '@carousel-preview-frame', "element.getAttribute('srcdoc').includes('@naval')");

    $page->click('@carousel-open-composer');

    waitForOpen($page, '@post-composer-dialog');
    waitFor($page, '@composer-media-item');
    waitForState($page, '@composer-base-content', "element.value.includes('Original thread by @naval: https://x.com/naval/status/1002103360646823936')");
    $page->assertNoJavaScriptErrors();

    expect($renderer->calls[0]['design']->theme->authorName)->toBe('Naval');
});

test('a link that is not a thread says what to paste', function () {
    $user = carouselsBrowserUser();
    connectAiTo($user);
    $this->actingAs($user);

    $page = visit(route('app.create.carousels.index'));
    waitFor($page, '@carousels-page');

    $page->type('@carousel-thread-url', 'https://example.com/post/1')
        ->click('@carousel-thread-import-submit');

    waitForText($page, '@carousel-thread-import-error', 'Paste a link to a post on X');
    $page->assertNoJavaScriptErrors();
});

test('a black preset at story size previews, and a slide photo shows on the slide', function () {
    $renderer = fakeCarouselRenderer();
    $user = carouselsBrowserUser();
    connectAiTo($user);
    $this->actingAs($user);
    $photo = tempnam(sys_get_temp_dir(), 'slide').'.jpg';
    file_put_contents($photo, carouselTestJpeg(600, 400));

    $page = visit(route('app.create.carousels.index'));
    waitFor($page, '@carousels-page');

    $page->type('@carousel-source', "First slide\n\nSecond slide")
        ->click('@carousel-split');
    waitForCount($page, '[data-testid^="carousel-slide-"][data-testid$="-heading"]', 2);

    $page->select('@carousel-template-select', 'preset:dark')
        ->select('@carousel-size-select', 'story');
    waitForState($page, '@carousel-preview-frame', "element.getAttribute('srcdoc').includes('--bg: #000000') && element.getAttribute('srcdoc').includes('--h: 1920px')");

    $page->attach('@carousel-slide-1-photo-input', $photo);
    waitFor($page, '@carousel-slide-1-photo');
    waitForState($page, '@carousel-preview-frame', "element.getAttribute('srcdoc').includes('data:image/jpeg;base64,')");

    $page->click('@carousel-open-composer');
    waitForOpen($page, '@post-composer-dialog');
    $page->assertNoJavaScriptErrors();

    expect($renderer->calls[0]['design']->theme->background)->toBe('#000000')
        ->and($renderer->calls[0]['design']->size->value)->toBe('story');

    unlink($photo);
});

test('the PDF and the images download without opening the composer', function () {
    $renderer = fakeCarouselRenderer();
    $user = carouselsBrowserUser();
    connectAiTo($user);
    $this->actingAs($user);

    $page = visit(route('app.create.carousels.index'));
    waitFor($page, '@carousels-page');

    $page->type('@carousel-source', "First slide\n\nSecond slide")
        ->click('@carousel-split');
    waitForCount($page, '[data-testid^="carousel-slide-"][data-testid$="-heading"]', 2);

    $page->click('@carousel-download-pdf');
    waitForState($page, '@carousel-download-pdf', '! element.disabled');
    $page->click('@carousel-download-images');
    waitForState($page, '@carousel-download-images', '! element.disabled');
    waitForText($page, '@carousel-downloads', '.png');

    $page->assertMissing('@post-composer-dialog')->assertNoJavaScriptErrors();

    expect(array_map(fn (array $call): string => $call['format']->value, $renderer->calls))->toBe(['pdf', 'images']);
});
