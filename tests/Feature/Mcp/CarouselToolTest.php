<?php

declare(strict_types=1);

use App\Enums\Carousel\Format;
use App\Enums\Carousel\Layout;
use App\Mcp\Servers\TryPostServer;
use App\Mcp\Tools\Carousel\CreateCarouselTool;
use App\Mcp\Tools\Carousel\ListCarouselTemplatesTool;
use App\Models\CarouselTemplate;
use App\Models\Post;
use App\Models\SocialAccount;
use App\Models\User;
use App\Models\Workspace;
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
