<?php

declare(strict_types=1);

use App\Actions\Media\PruneTemporaryUploads;
use App\Enums\Media\Source;
use App\Models\Media;
use App\Models\MediaFolder;
use App\Models\Post;
use App\Models\SocialAccount;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    Storage::fake();

    $this->user = User::factory()->create();
    $this->workspace = Workspace::factory()->create(['user_id' => $this->user->id, 'account_id' => $this->user->account_id]);
    $this->workspace->members()->attach($this->user->id, membershipPivot('admin'));
    $this->user->update(['current_workspace_id' => $this->workspace->id]);
});

function libraryUpload(object $test, array $files, ?string $folderId = null): void
{
    $test->actingAs($test->user)->post(route('app.create.media.store'), array_filter(['files' => $files, 'folder_id' => $folderId]))->assertRedirect();
}

test('uploads go into the library, in the folder they were dropped in', function () {
    $folder = MediaFolder::factory()->create(['workspace_id' => $this->workspace->id, 'name' => 'Events']);

    libraryUpload($this, [UploadedFile::fake()->image('stage.jpg', 1200, 800), UploadedFile::fake()->create('deck.pdf', 200, 'application/pdf')], $folder->id);

    $files = Media::query()->library()->get();

    expect($files)->toHaveCount(2)
        ->and($files->pluck('media_folder_id')->unique()->all())->toBe([$folder->id])
        ->and($files->pluck('workspace_id')->unique()->all())->toBe([$this->workspace->id]);

    $this->actingAs($this->user)->get(route('app.create.media.index', ['folder' => $folder->id]))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('create/Media')
            ->where('hasData', true)
            ->has('media.data', 2)
            ->where('folders.0.count', 2));
});

test('a file type a post cannot carry is refused', function () {
    $this->actingAs($this->user)->post(route('app.create.media.store'), ['files' => [UploadedFile::fake()->create('notes.txt', 3, 'text/plain')]])
        ->assertSessionHasErrors('files.0');
});

test('search, favourites and sorting narrow the list', function () {
    libraryUpload($this, [UploadedFile::fake()->image('alpha.jpg'), UploadedFile::fake()->image('beta.jpg')]);
    $beta = Media::query()->library()->where('original_filename', 'beta.jpg')->sole();

    $this->actingAs($this->user)->patch(route('app.create.media.update', $beta), ['favorite' => true, 'alt_text' => 'The beta stage', 'name' => 'beta-final.jpg'])->assertRedirect();

    expect($beta->fresh())
        ->favorited_at->not->toBeNull()
        ->original_filename->toBe('beta-final.jpg')
        ->and(data_get($beta->fresh()->meta, 'alt_text'))->toBe('The beta stage');

    $this->actingAs($this->user)->get(route('app.create.media.index', ['folder' => 'favorites']))
        ->assertInertia(fn (AssertableInertia $page) => $page->has('media.data', 1)->where('media.data.0.favorite', true)->where('media.data.0.alt_text', 'The beta stage'));

    $this->actingAs($this->user)->get(route('app.create.media.index', ['q' => 'alp']))
        ->assertInertia(fn (AssertableInertia $page) => $page->has('media.data', 1)->where('media.data.0.name', 'alpha.jpg'));

    $this->actingAs($this->user)->get(route('app.create.media.index', ['sort' => 'name']))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('media.data.0.name', 'alpha.jpg'));
});

test('using a file gives the composer its own copy, tagged with the library file', function () {
    libraryUpload($this, [UploadedFile::fake()->image('stage.jpg')]);
    $asset = Media::query()->library()->sole();

    $response = $this->actingAs($this->user)->postJson(route('app.create.media.use', $asset))->assertOk();

    $copy = Media::query()->temporaryUploads()->sole();

    expect($response->json('media.id'))->toBe($copy->id)
        ->and($response->json('media.upload_token'))->not->toBeNull()
        ->and($response->json('media.source'))->toBe(Source::Library->value)
        ->and($response->json('media.source_meta.library_asset_id'))->toBe($asset->id)
        ->and($copy->path)->not->toBe($asset->path);

    Storage::assertExists($copy->path);
});

test('the library shows where a file is used', function () {
    libraryUpload($this, [UploadedFile::fake()->image('stage.jpg')]);
    $asset = Media::query()->library()->sole();
    $channel = SocialAccount::factory()->linkedin()->create(['workspace_id' => $this->workspace->id]);
    Post::factory()->forAccount($channel)->published()->create([
        'workspace_id' => $this->workspace->id,
        'user_id' => $this->user->id,
        'media' => [['id' => 'copy-1', 'type' => 'image', 'url' => 'https://example.test/a.jpg', 'source' => 'library', 'source_meta' => ['library_asset_id' => $asset->id]]],
    ]);

    $this->actingAs($this->user)->get(route('app.create.media.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('media.data.0.usage', ['posts' => 1, 'status' => 'published']));
});

test('deleting a folder keeps its files, and library files are never pruned as uploads', function () {
    $folder = MediaFolder::factory()->create(['workspace_id' => $this->workspace->id]);
    libraryUpload($this, [UploadedFile::fake()->image('stage.jpg')], $folder->id);

    $this->actingAs($this->user)->delete(route('app.create.media-folders.destroy', $folder))->assertRedirect();

    expect(Media::query()->library()->sole()->media_folder_id)->toBeNull();

    $this->travel(30)->days();
    PruneTemporaryUploads::execute(now());

    expect(Media::query()->library()->count())->toBe(1);
});

test("another workspace's files and folders cannot be reached", function () {
    $other = Workspace::factory()->create();
    $file = Media::factory()->stored()->create(['mediable_type' => (new Workspace)->getMorphClass(), 'mediable_id' => $other->id, 'collection' => Media::COLLECTION_LIBRARY]);
    $folder = MediaFolder::factory()->create(['workspace_id' => $other->id]);

    $this->actingAs($this->user)->patch(route('app.create.media.update', $file), ['favorite' => true])->assertNotFound();
    $this->actingAs($this->user)->postJson(route('app.create.media.use', $file))->assertNotFound();
    $this->actingAs($this->user)->delete(route('app.create.media.destroy', $file))->assertNotFound();
    $this->actingAs($this->user)->delete(route('app.create.media-folders.destroy', $folder))->assertNotFound();
    $this->actingAs($this->user)->post(route('app.create.media.store'), ['files' => [UploadedFile::fake()->image('x.jpg')], 'folder_id' => $folder->id])->assertSessionHasErrors('folder_id');
});

test('a deleted file leaves its storage', function () {
    libraryUpload($this, [UploadedFile::fake()->image('stage.jpg')]);
    $asset = Media::query()->library()->sole();
    $path = $asset->path;

    $this->actingAs($this->user)->delete(route('app.create.media.destroy', $asset))->assertRedirect();

    expect(Media::query()->library()->count())->toBe(0);
    Storage::assertMissing($path);
});
