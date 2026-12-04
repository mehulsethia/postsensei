<?php

declare(strict_types=1);

use App\Enums\Carousel\Format;
use App\Enums\Carousel\Layout;
use App\Exceptions\Carousel\CarouselRenderException;
use App\Models\CarouselTemplate;
use App\Models\Media;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Carousel\CarouselRenderer;
use App\Support\Carousel\CarouselDesign;
use App\Support\Carousel\CarouselText;
use App\Support\Carousel\CarouselTheme;
use App\Support\Carousel\Slide;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    Storage::fake();

    $this->user = User::factory()->create(['name' => 'Mehul Sethia']);
    $this->workspace = Workspace::factory()->create(['user_id' => $this->user->id]);
    $this->workspace->members()->attach($this->user->id, membershipPivot('admin'));
    $this->user->update(['current_workspace_id' => $this->workspace->id]);
});

describe('page', function () {
    test('lists the workspace templates and the choices', function () {
        CarouselTemplate::factory()->create(['workspace_id' => $this->workspace->id, 'name' => 'Mine']);
        CarouselTemplate::factory()->create(['name' => 'Elsewhere']);

        $this->actingAs($this->user)->get(route('app.create.carousels.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('create/Carousels')
                ->has('templates', 1)
                ->where('templates.0.name', 'Mine')
                ->where('defaultTheme.author_name', 'Mehul Sethia')
                ->has('options.layouts', count(Layout::cases()))
                ->where('limits.maxSlides', Slide::MAX_SLIDES));
    });
});

describe('templates', function () {
    test('a member saves, changes and deletes a template', function () {
        $this->actingAs($this->user)->post(route('app.create.carousels.templates.store'), carouselTemplatePayload())->assertRedirect();

        $template = CarouselTemplate::query()->sole();

        expect($template->workspace_id)->toBe($this->workspace->id)
            ->and($template->layout)->toBe(Layout::Bold)
            ->and($template->theme['author_name'])->toBe('Mehul Sethia');

        $this->actingAs($this->user)->put(route('app.create.carousels.templates.update', $template), [...carouselTemplatePayload(), 'name' => 'Renamed', 'layout' => 'editorial'])->assertRedirect();

        expect($template->fresh())->name->toBe('Renamed')->layout->toBe(Layout::Editorial);

        $this->actingAs($this->user)->delete(route('app.create.carousels.templates.destroy', $template))->assertRedirect();

        expect(CarouselTemplate::query()->count())->toBe(0);
    });

    test('a color must be #RRGGBB so nothing else reaches the slide CSS', function () {
        $this->actingAs($this->user)
            ->post(route('app.create.carousels.templates.store'), carouselTemplatePayload(['accent' => 'red;} body{display:none']))
            ->assertSessionHasErrors('theme.accent');
    });

    test("another workspace's template can be neither changed nor deleted", function () {
        $template = CarouselTemplate::factory()->create();

        $this->actingAs($this->user)->put(route('app.create.carousels.templates.update', $template), carouselTemplatePayload())->assertForbidden();
        $this->actingAs($this->user)->delete(route('app.create.carousels.templates.destroy', $template))->assertForbidden();
    });
});

describe('preview', function () {
    test('returns the slides as HTML with everything escaped and no way to load anything', function () {
        $response = $this->actingAs($this->user)->postJson(route('app.create.carousels.preview'), [
            ...collect(carouselTemplatePayload())->except('name')->all(),
            'slides' => [['heading' => '<script>alert(1)</script> **Bold** move', 'body' => "- one\n- two"]],
        ])->assertOk();

        $html = (string) $response->json('html');

        expect($html)
            ->toContain('&lt;script&gt;alert(1)&lt;/script&gt; <strong>Bold</strong> move')
            ->not->toContain('<script>')
            ->toContain("default-src 'none'")
            ->toContain('<li>one</li>')
            ->toContain('--accent: #D4F53C');
    });
});

describe('render', function () {
    test('renders images as temporary uploads the composer can attach', function () {
        $renderer = fakeCarouselRenderer();

        $response = $this->actingAs($this->user)->postJson(route('app.create.carousels.render'), [
            'format' => 'images',
            'slides' => carouselSlides(3),
        ])->assertOk();

        expect($response->json('media'))->toHaveCount(3)
            ->and($response->json('media.0.type'))->toBe('image')
            ->and($response->json('media.0.upload_token'))->not->toBeNull()
            ->and($renderer->calls[0]['design']->theme->authorName)->toBe('Mehul Sethia');

        expect(Media::query()->where('collection', Media::COLLECTION_UPLOADS)->count())->toBe(3);
        expect(File::directories(storage_path('framework/carousels')))->toBe([]);
    });

    test('renders a PDF document with the chosen template', function () {
        $renderer = fakeCarouselRenderer();
        $template = CarouselTemplate::factory()->create(['workspace_id' => $this->workspace->id, 'layout' => Layout::Minimal]);

        $response = $this->actingAs($this->user)->postJson(route('app.create.carousels.render'), [
            'carousel_template_id' => $template->id,
            'format' => 'pdf',
            'slides' => carouselSlides(2),
        ])->assertOk();

        expect($response->json('media'))->toHaveCount(1)
            ->and($response->json('media.0.type'))->toBe('document')
            ->and($response->json('media.0.original_filename'))->toBe('carousel-slide-1.pdf')
            ->and($renderer->calls[0]['design']->layout)->toBe(Layout::Minimal);
    });

    test("refuses another workspace's template, too few slides and a slide without a heading", function () {
        fakeCarouselRenderer();
        $foreign = CarouselTemplate::factory()->create();

        $this->actingAs($this->user)->postJson(route('app.create.carousels.render'), [
            'carousel_template_id' => $foreign->id,
            'format' => 'pdf',
            'slides' => [['heading' => 'Only one']],
        ])->assertUnprocessable()->assertJsonValidationErrors(['carousel_template_id', 'slides']);

        $this->actingAs($this->user)->postJson(route('app.create.carousels.render'), [
            'format' => 'pdf',
            'slides' => [['heading' => 'One'], ['heading' => '', 'body' => 'No heading']],
        ])->assertUnprocessable()->assertJsonValidationErrors(['slides.1.heading']);
    });

    test('says how to fix a missing Chrome', function () {
        config(['carousels.chrome_binary' => '/nowhere/chrome']);

        $this->actingAs($this->user)->postJson(route('app.create.carousels.render'), ['format' => 'pdf', 'slides' => carouselSlides(2)])
            ->assertServiceUnavailable()
            ->assertJsonPath('message', "Couldn't find Chrome at /nowhere/chrome. Install Google Chrome or set CAROUSEL_CHROME_BINARY, then try again.");
    });
});

describe('slide text', function () {
    test('lists, paragraphs and highlights become safe HTML', function () {
        expect(CarouselText::blocks("First line\nsecond line\n\n1. Ship\n2. Learn\n\n- a **b** <i>c</i>"))->toBe([
            ['type' => 'p', 'html' => 'First line<br>second line', 'items' => []],
            ['type' => 'ol', 'html' => '', 'items' => ['Ship', 'Learn']],
            ['type' => 'ul', 'html' => '', 'items' => ['a <strong>b</strong> &lt;i&gt;c&lt;/i&gt;']],
        ]);
    });

    test('a theme color that is not #RRGGBB falls back to the default', function () {
        expect(CarouselTheme::fromArray(['accent' => 'url(http://x)', 'text' => '#abcdef'])->accent)->toBe(CarouselTheme::DEFAULT_ACCENT)
            ->and(CarouselTheme::fromArray(['text' => '#abcdef'])->text)->toBe('#ABCDEF');
    });

    test('text on the accent stays readable', function () {
        expect(CarouselTheme::readableOn('#D4F53C'))->toBe(CarouselTheme::DEFAULT_TEXT)
            ->and(CarouselTheme::readableOn('#1E3A8A'))->toBe('#FFFFFF');
    });
});

test('Chrome runs without its sandbox only where the install turns it off, as containers running as root need', function (bool $noSandbox) {
    $binary = storage_path('framework/testing/fake-chrome-'.Str::uuid());
    $directory = storage_path('framework/testing/carousel-'.Str::uuid());
    File::ensureDirectoryExists($directory);
    File::put($binary, '');
    config(['carousels.chrome_binary' => $binary, 'carousels.no_sandbox' => $noSandbox]);
    Process::fake();

    try {
        app(CarouselRenderer::class)->render($directory, new CarouselDesign, Slide::listFrom(carouselSlides(1)), Format::Pdf);
    } catch (CarouselRenderException) {
        // The fake Chrome writes no file; only the arguments matter here.
    } finally {
        File::delete($binary);
        File::deleteDirectory($directory);
    }

    Process::assertRan(fn ($process): bool => in_array('--no-sandbox', (array) $process->command, true) === $noSandbox);
})->with(['sandboxed by default' => false, 'turned off' => true]);

test('real Chrome renders one PNG per slide and a PDF', function () {
    $binary = (string) config('carousels.chrome_binary');

    if (! File::exists($binary)) {
        $this->markTestSkipped("Chrome is not installed at {$binary}.");
    }

    $directory = storage_path('framework/testing/carousel-'.Str::uuid());
    File::ensureDirectoryExists($directory);

    try {
        $slides = Slide::listFrom(carouselSlides(3));
        $renderer = app(CarouselRenderer::class);
        $images = $renderer->render($directory, new CarouselDesign, $slides, Format::Images);
        $pdf = $renderer->render($directory, new CarouselDesign, $slides, Format::Pdf);

        expect($images)->toHaveCount(3)
            ->and((new Imagick($images[2]))->getImageGeometry())->toBe(['width' => 1080, 'height' => 1350])
            ->and(substr_count((string) file_get_contents($pdf[0]), '/Type /Page'))->toBeGreaterThanOrEqual(3);
    } finally {
        File::deleteDirectory($directory);
    }
})->group('chrome');
