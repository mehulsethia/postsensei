<?php

declare(strict_types=1);

use App\Enums\Carousel\Format;
use App\Enums\Carousel\Layout;
use App\Enums\Carousel\Size;
use App\Mcp\Servers\TryPostServer;
use App\Mcp\Tools\Carousel\CreateCarouselTool;
use App\Mcp\Tools\Carousel\ImportThreadTool;
use App\Mcp\Tools\Carousel\ListCarouselTemplatesTool;
use App\Models\CarouselTemplate;
use App\Models\Post;
use App\Models\SocialAccount;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\Fluent\AssertableJson;

beforeEach(function () {
    Storage::fake();

    $this->user = User::factory()->create();
    $this->workspace = Workspace::factory()->create(['user_id' => $this->user->id]);
    $this->workspace->members()->attach($this->user->id, membershipPivot('admin'));
    $this->user->update(['current_workspace_id' => $this->workspace->id]);
});

test('lists only the workspace templates', function () {
    CarouselTemplate::factory()->create(['workspace_id' => $this->workspace->id, 'name' => 'Mine']);
    CarouselTemplate::factory()->create();

    TryPostServer::actingAs($this->user)->tool(ListCarouselTemplatesTool::class, [])
        ->assertOk()
        ->assertStructuredContent(fn (AssertableJson $json) => $json->has('templates', 1)->where('templates.0.name', 'Mine'));
});

test('without a post it returns uploads with tokens', function () {
    fakeCarouselRenderer();

    TryPostServer::actingAs($this->user)->tool(CreateCarouselTool::class, ['format' => 'images', 'slides' => carouselSlides(4)])
        ->assertOk()
        ->assertStructuredContent(fn (AssertableJson $json) => $json->where('format', 'images')
            ->has('uploads', 4, fn (AssertableJson $upload) => $upload->where('type', 'image')->whereType('upload_token', 'string')->etc()));
});

test('attaches a PDF document to a LinkedIn draft, picking the format from the network', function () {
    $renderer = fakeCarouselRenderer();
    $account = SocialAccount::factory()->linkedin()->create(['workspace_id' => $this->workspace->id]);
    $post = Post::factory()->forAccount($account)->draft()->create(['workspace_id' => $this->workspace->id, 'user_id' => $this->user->id]);
    $template = CarouselTemplate::factory()->create(['workspace_id' => $this->workspace->id, 'layout' => Layout::Editorial]);

    TryPostServer::actingAs($this->user)->tool(CreateCarouselTool::class, [
        'post_id' => $post->id,
        'carousel_template_id' => $template->id,
        'slides' => carouselSlides(3),
    ])->assertOk()->assertStructuredContent(fn (AssertableJson $json) => $json->where('format', 'pdf')->has('post')->etc());

    expect($renderer->calls[0]['format'])->toBe(Format::Pdf)
        ->and($renderer->calls[0]['design']->layout)->toBe(Layout::Editorial)
        ->and($post->fresh()->media)->toHaveCount(1)
        ->and(data_get($post->fresh()->media, '0.type'))->toBe('document');
});

test('refuses a format the post network does not take', function () {
    $renderer = fakeCarouselRenderer();
    $account = SocialAccount::factory()->create(['workspace_id' => $this->workspace->id, 'platform' => 'threads']);
    $post = Post::factory()->forAccount($account)->draft()->create(['workspace_id' => $this->workspace->id, 'user_id' => $this->user->id]);

    TryPostServer::actingAs($this->user)->tool(CreateCarouselTool::class, ['post_id' => $post->id, 'format' => 'pdf', 'slides' => carouselSlides(2)])
        ->assertHasErrors(['does not take a carousel as pdf']);

    expect($renderer->calls)->toBe([]);
});

test("cannot reach another workspace's post or template", function () {
    fakeCarouselRenderer();
    $foreignPost = Post::factory()->create();
    $foreignTemplate = CarouselTemplate::factory()->create();

    TryPostServer::actingAs($this->user)->tool(CreateCarouselTool::class, ['post_id' => $foreignPost->id, 'slides' => carouselSlides(2)])
        ->assertHasErrors(['Post not found.']);

    TryPostServer::actingAs($this->user)->tool(CreateCarouselTool::class, ['carousel_template_id' => $foreignTemplate->id, 'format' => 'pdf', 'slides' => carouselSlides(2)])
        ->assertHasErrors();
});

test('needs a format or a post', function () {
    fakeCarouselRenderer();

    TryPostServer::actingAs($this->user)->tool(CreateCarouselTool::class, ['slides' => carouselSlides(2)])
        ->assertHasErrors(['Pass format']);
});

test('import-thread-tool reads an X thread into posts and suggested slides', function () {
    $author = ['id' => '745273', 'screen_name' => 'naval', 'name' => 'Naval'];
    Http::fake([config('trypost.platforms.x.thread_reader').'/2/thread/1002103360646823936' => Http::response([
        'status' => ['author' => $author],
        'thread' => [['text' => '1/ Seek wealth, not money or status.', 'author' => $author], ['text' => '2/ Play long-term games with long-term people.', 'author' => $author]],
    ])]);

    TryPostServer::actingAs($this->user)->tool(ImportThreadTool::class, ['url' => 'https://x.com/naval/status/1002103360646823936'])
        ->assertOk()
        ->assertStructuredContent(fn (AssertableJson $json) => $json
            ->where('source', 'x')
            ->where('author_name', 'Naval')
            ->where('author_handle', 'naval')
            ->where('posts', ['1/ Seek wealth, not money or status.', '2/ Play long-term games with long-term people.'])
            ->where('slides.0.heading', 'Seek wealth, not money or status.')
            ->where('slides.2.heading', 'Follow Naval for more')
            ->has('slides', 3)
            ->etc());
});

test('import-thread-tool explains a link it cannot read', function () {
    Http::fake();

    TryPostServer::actingAs($this->user)->tool(ImportThreadTool::class, ['url' => 'https://example.com/post/1'])
        ->assertHasErrors(['Paste a link to a post on X']);

    Http::assertNothingSent();
});

test('create-carousel-tool signs the slides with another author when asked', function () {
    $renderer = fakeCarouselRenderer();

    TryPostServer::actingAs($this->user)->tool(CreateCarouselTool::class, ['format' => 'pdf', 'slides' => carouselSlides(2), 'author_name' => 'Naval', 'author_handle' => '@naval'])
        ->assertOk();

    expect($renderer->calls[0]['design']->theme)->authorName->toBe('Naval')->authorHandle->toBe('@naval');
});

test('create-carousel-tool draws a workspace photo on a slide, and refuses another workspace\'s', function () {
    fakeCarouselRenderer();
    $upload = function (Workspace $workspace) {
        $path = tempnam(sys_get_temp_dir(), 'photo');
        file_put_contents($path, carouselTestJpeg());

        return $workspace->addMediaFromPath($path, 'photo.jpg', 'uploads', ['source' => 'carousel_photo'], mimeType: 'image/jpeg');
    };

    TryPostServer::actingAs($this->user)->tool(CreateCarouselTool::class, ['format' => 'images', 'slides' => [['heading' => 'One', 'image_id' => $upload($this->workspace)->id], ['heading' => 'Two']]])
        ->assertOk();

    TryPostServer::actingAs($this->user)->tool(CreateCarouselTool::class, ['format' => 'images', 'slides' => [['heading' => 'One', 'image_id' => $upload(Workspace::factory()->create())->id], ['heading' => 'Two']]])
        ->assertHasErrors();
});

test('create-carousel-tool takes a built-in preset and a size', function () {
    $renderer = fakeCarouselRenderer();

    TryPostServer::actingAs($this->user)->tool(CreateCarouselTool::class, ['format' => 'images', 'preset' => 'dark', 'size' => 'story', 'slides' => carouselSlides(2)])
        ->assertOk();

    expect($renderer->calls[0]['design'])->size->toBe(Size::Story)
        ->and($renderer->calls[0]['design']->theme->background)->toBe('#000000');
});
