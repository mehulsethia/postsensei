<?php

declare(strict_types=1);

use App\Enums\Carousel\Layout;
use App\Enums\Carousel\Preset;
use App\Enums\Carousel\Size;
use App\Models\CarouselTemplate;
use App\Models\Media;
use App\Models\User;
use App\Models\Workspace;
use App\Support\Carousel\CarouselDesign;
use App\Support\Carousel\CarouselDocument;
use App\Support\Carousel\Slide;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake();

    $this->user = User::factory()->create(['name' => 'Mehul Sethia']);
    $this->workspace = Workspace::factory()->create(['user_id' => $this->user->id]);
    $this->workspace->members()->attach($this->user->id, membershipPivot('admin'));
    $this->user->update(['current_workspace_id' => $this->workspace->id]);
});

/**
 * A photo uploaded to a workspace the way a slide's photo is.
 */
function carouselPhotoIn(Workspace $workspace, string $collection = Media::COLLECTION_UPLOADS): Media
{
    $path = tempnam(sys_get_temp_dir(), 'photo');
    file_put_contents($path, carouselTestJpeg(1600, 900));

    return $workspace->addMediaFromPath($path, 'photo.jpg', $collection, ['source' => 'carousel_photo'], mimeType: 'image/jpeg');
}

describe('story size', function () {
    test('a template can be 9:16, and its slides render at 1080 × 1920', function () {
        $renderer = fakeCarouselRenderer();

        $this->actingAs($this->user)->post(route('app.create.carousels.templates.store'), [...carouselTemplatePayload(), 'size' => 'story'])->assertRedirect();
        $template = CarouselTemplate::query()->sole();

        expect($template->size)->toBe(Size::Story);

        $media = $this->actingAs($this->user)
            ->postJson(route('app.create.carousels.render'), ['carousel_template_id' => $template->id, 'format' => 'images', 'slides' => carouselSlides(2)])
            ->assertOk()
            ->json('media');

        [$width, $height] = getimagesizefromstring(Storage::get(Media::query()->findOrFail($media[0]['id'])->path));

        expect($renderer->calls[0]['design']->size)->toBe(Size::Story)
            ->and([$width, $height])->toBe([1080, 1920]);
    });

    test('the page offers the story size', function () {
        $this->actingAs($this->user)->get(route('app.create.carousels.index'))
            ->assertInertia(fn ($page) => $page->where('options.sizes.2', ['value' => 'story', 'label' => 'Story 9:16 (1080 × 1920)']));
    });
});

describe('photos', function () {
    test('a slide photo is uploaded as a temporary upload of the workspace', function () {
        $response = $this->actingAs($this->user)
            ->post(route('app.create.carousels.photos.store'), ['photo' => UploadedFile::fake()->image('chart.png', 800, 600)], ['Accept' => 'application/json'])
            ->assertCreated();

        $media = Media::query()->findOrFail($response->json('id'));

        expect($media->mediable_id)->toBe($this->workspace->id)
            ->and($media->collection)->toBe(Media::COLLECTION_UPLOADS)
            ->and($media->meta['source'])->toBe('carousel_photo')
            ->and($response->json('url'))->toBe($media->url);
    });

    test('only an image is accepted as a slide photo', function () {
        $this->actingAs($this->user)
            ->post(route('app.create.carousels.photos.store'), ['photo' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['photo' => 'Use a JPG, PNG, WebP, GIF or HEIC photo.']);
    });

    test('the preview draws a slide photo as an embedded image, scaled down', function () {
        $photo = carouselPhotoIn($this->workspace);

        $html = $this->actingAs($this->user)
            ->postJson(route('app.create.carousels.preview'), [
                ...collect(carouselTemplatePayload())->only(['layout', 'size', 'theme'])->all(),
                'slides' => [['heading' => 'With a chart', 'body' => '', 'image_id' => $photo->id]],
            ])
            ->assertOk()
            ->json('html');

        preg_match('~<img src="data:image/jpeg;base64,([^"]+)"~', $html, $match);
        [$width] = getimagesizefromstring(base64_decode($match[1]));

        expect($match)->not->toBeEmpty()
            ->and($width)->toBe(1400)
            ->and($html)->toContain('class="photo"');
    });

    test('a library image can be a slide photo too', function () {
        $photo = carouselPhotoIn($this->workspace, Media::COLLECTION_LIBRARY);
        $renderer = fakeCarouselRenderer();

        $this->actingAs($this->user)
            ->postJson(route('app.create.carousels.render'), ['format' => 'pdf', 'slides' => [['heading' => 'One', 'image_id' => $photo->id], ['heading' => 'Two']]])
            ->assertOk();

        expect($renderer->calls)->toHaveCount(1);
    });

    test("another workspace's image is refused", function () {
        $photo = carouselPhotoIn(Workspace::factory()->create());

        $this->actingAs($this->user)
            ->postJson(route('app.create.carousels.render'), ['format' => 'pdf', 'slides' => [['heading' => 'One', 'image_id' => $photo->id], ['heading' => 'Two']]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['slides.0.image_id']);

        $this->actingAs($this->user)
            ->postJson(route('app.create.carousels.preview'), [
                ...collect(carouselTemplatePayload())->only(['layout', 'size', 'theme'])->all(),
                'slides' => [['heading' => 'One', 'image_id' => $photo->id]],
            ])
            ->assertUnprocessable();
    });

    test('the slide document only draws photos the app resolved', function () {
        $html = CarouselDocument::html(new CarouselDesign, [
            new Slide('With photo', '', 'id-1', 'data:image/jpeg;base64,AAAA'),
            new Slide('Without', '', 'id-2'),
        ]);

        expect(substr_count($html, '<img'))->toBe(1)
            ->and($html)->toContain('src="data:image/jpeg;base64,AAAA"')
            ->and($html)->toContain('img-src data:');
    });
});

describe('downloads', function () {
    test('a rendered PDF downloads as a file', function () {
        fakeCarouselRenderer();

        $media = $this->actingAs($this->user)
            ->postJson(route('app.create.carousels.render'), ['format' => 'pdf', 'slides' => carouselSlides(2)])
            ->json('media');

        $response = $this->actingAs($this->user)
            ->get(route('app.create.carousels.download', ['media' => [$media[0]['id']]]))
            ->assertOk();

        expect($response->headers->get('content-disposition'))->toContain('attachment')->toContain('carousel-slide-1.pdf');
    });

    test('rendered images download as one ZIP, in slide order', function () {
        fakeCarouselRenderer();

        $media = $this->actingAs($this->user)
            ->postJson(route('app.create.carousels.render'), ['format' => 'images', 'slides' => carouselSlides(3)])
            ->json('media');

        $response = $this->actingAs($this->user)
            ->get(route('app.create.carousels.download', ['media' => array_column($media, 'id')]))
            ->assertOk();

        expect($response->headers->get('content-disposition'))->toContain('carousel-slide-1.zip');

        $zip = new ZipArchive;
        $zip->open($response->baseResponse->getFile()->getPathname());
        $names = array_map(fn (int $index): string => $zip->getNameIndex($index), range(0, $zip->numFiles - 1));
        $zip->close();

        expect($names)->toBe([
            'carousel-slide-1-01-of-03.png',
            'carousel-slide-1-02-of-03.png',
            'carousel-slide-1-03-of-03.png',
        ]);
    });

    test("only the workspace's own carousel files download", function () {
        fakeCarouselRenderer();
        $photo = carouselPhotoIn($this->workspace);
        $other = User::factory()->create();
        $otherWorkspace = Workspace::factory()->create(['user_id' => $other->id]);
        $otherWorkspace->members()->attach($other->id, membershipPivot('admin'));
        $other->update(['current_workspace_id' => $otherWorkspace->id]);

        $media = $this->actingAs($this->user)
            ->postJson(route('app.create.carousels.render'), ['format' => 'pdf', 'slides' => carouselSlides(2)])
            ->json('media');

        $this->actingAs($other)->get(route('app.create.carousels.download', ['media' => [$media[0]['id']]]))->assertNotFound();
        $this->actingAs($this->user)->get(route('app.create.carousels.download', ['media' => [$photo->id]]))->assertNotFound();
    });
});

describe('tweet layout', function () {
    test('tweet presets draw each slide as a post on X, with the credited author\'s photo and badge', function (string $preset, string $background) {
        $avatar = carouselPhotoIn($this->workspace);
        $renderer = fakeCarouselRenderer();

        $this->actingAs($this->user)
            ->postJson(route('app.create.carousels.render'), [
                'preset' => $preset,
                'format' => 'images',
                'slides' => carouselSlides(2),
                'author_name' => 'Naval',
                'author_handle' => '@naval',
                'author_avatar_id' => $avatar->id,
                'author_verified' => true,
            ])
            ->assertOk();

        $design = $renderer->calls[0]['design'];

        expect($design->layout)->toBe(Layout::Tweet)
            ->and($design->theme)
            ->background->toBe($background)
            ->authorName->toBe('Naval')
            ->authorAvatarId->toBe($avatar->id)
            ->authorVerified->toBeTrue()
            ->and($design->theme->authorAvatar)->toStartWith('data:image/jpeg;base64,');
    })->with([
        ['tweet_dark', '#000000'],
        ['tweet_light', '#FFFFFF'],
    ]);

    test('the preview draws the author\'s photo, and the badge only when verified', function (bool $verified) {
        $avatar = carouselPhotoIn($this->workspace);
        $payload = collect(carouselTemplatePayload())->only(['layout', 'size', 'theme'])->all();

        $html = $this->actingAs($this->user)
            ->postJson(route('app.create.carousels.preview'), [
                ...$payload,
                'layout' => 'tweet',
                'theme' => [...$payload['theme'], 'author_name' => 'Naval', 'author_handle' => '@naval', 'author_avatar_id' => $avatar->id, 'author_verified' => $verified],
                'slides' => [['heading' => 'You are not unlucky.', 'body' => 'Take more chances.']],
            ])
            ->assertOk()
            ->json('html');

        expect($html)->toContain('class="slide tweet cover"')
            ->toContain('class="avatar has-photo"><img src="data:image/jpeg;base64,')
            ->toContain('@naval')
            ->and(str_contains($html, 'class="verified"'))->toBe($verified);
    })->with([true, false]);

    test('without a photo the author keeps the initials disc', function () {
        $html = CarouselDocument::html(Preset::TweetDark->design('Mehul Sethia'), [new Slide('One'), new Slide('Two')]);

        expect($html)->toContain('<div class="avatar">MS</div>')
            ->not->toContain('<img');
    });

    test("another workspace's image is refused as the author's photo", function () {
        $avatar = carouselPhotoIn(Workspace::factory()->create());
        $payload = collect(carouselTemplatePayload())->only(['layout', 'size', 'theme'])->all();

        $this->actingAs($this->user)
            ->postJson(route('app.create.carousels.render'), ['format' => 'pdf', 'slides' => carouselSlides(2), 'author_name' => 'Naval', 'author_avatar_id' => $avatar->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['author_avatar_id']);

        $this->actingAs($this->user)
            ->postJson(route('app.create.carousels.preview'), [...$payload, 'theme' => [...$payload['theme'], 'author_avatar_id' => $avatar->id], 'slides' => [['heading' => 'One']]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['theme.author_avatar_id']);
    });
});

describe('presets and size', function () {
    test('black and white presets render without a template, signed with the user', function (string $preset, string $background, string $text) {
        $renderer = fakeCarouselRenderer();

        $this->actingAs($this->user)
            ->postJson(route('app.create.carousels.render'), ['preset' => $preset, 'format' => 'pdf', 'slides' => carouselSlides(2)])
            ->assertOk();

        expect($renderer->calls[0]['design']->theme)
            ->background->toBe($background)
            ->text->toBe($text)
            ->authorName->toBe('Mehul Sethia');
    })->with([
        ['dark', '#000000', '#FFFFFF'],
        ['light', '#FFFFFF', '#000000'],
    ]);

    test('the page lists the presets with their designs', function () {
        $this->actingAs($this->user)->get(route('app.create.carousels.index'))
            ->assertInertia(fn ($page) => $page
                ->has('presets', 4)
                ->where('presets.0.value', 'dark')
                ->where('presets.0.label', 'Black, white text')
                ->where('presets.0.design.theme.background', '#000000')
                ->where('presets.1.design.theme.text', '#000000'));
    });

    test('a template wins over a preset, and a size picked on the page wins over the design', function () {
        $renderer = fakeCarouselRenderer();
        $template = CarouselTemplate::factory()->create(['workspace_id' => $this->workspace->id, 'size' => Size::Square]);

        $this->actingAs($this->user)
            ->postJson(route('app.create.carousels.render'), ['carousel_template_id' => $template->id, 'preset' => 'dark', 'format' => 'pdf', 'slides' => carouselSlides(2)])
            ->assertOk();
        $this->actingAs($this->user)
            ->postJson(route('app.create.carousels.render'), ['preset' => 'light', 'size' => 'story', 'format' => 'pdf', 'slides' => carouselSlides(2)])
            ->assertOk();

        expect($renderer->calls[0]['design']->size)->toBe(Size::Square)
            ->and($renderer->calls[0]['design']->theme->background)->not->toBe('#000000')
            ->and($renderer->calls[1]['design']->size)->toBe(Size::Story)
            ->and($renderer->calls[1]['design']->theme->background)->toBe('#FFFFFF');
    });
});
