<?php

declare(strict_types=1);

use App\Enums\User\Locale;
use App\Models\User;
use App\Models\Workspace;

test('chat support copy exists in every locale', function (string $locale) {
    expect(__('sidebar.support.chat', [], $locale))
        ->not->toBe('sidebar.support.chat')
        ->not->toBeEmpty();
})->with(Locale::values());

test('english chat support copy is chat support', function () {
    expect(__('sidebar.support.chat'))->toBe('Chat support');
});

test('community group copy exists in every locale', function (string $locale) {
    expect(__('sidebar.support.community', [], $locale))
        ->not->toBe('sidebar.support.community')
        ->not->toBeEmpty();
})->with(Locale::values());

test('english community group copy is community', function () {
    expect(__('sidebar.support.community'))->toBe('Community');
});

test('the user menu opens PostSensei\'s own Crisp chat next to our docs', function () {
    expect(file_get_contents(resource_path('js/components/WorkspaceMenuContent.vue')))
        ->toContain('openSupportChat')
        ->toContain('DOCS_URL');

    expect(file_get_contents(resource_path('js/lib/supportChat.ts')))
        ->toContain("['do', 'chat:show']")
        ->toContain("['do', 'chat:open']")
        ->toContain("['do', 'session:reset']");
});

test('the crisp script loads only when a website id is set', function () {
    config(['services.crisp.website_id' => null]);

    $this->get(route('login'))->assertOk()->assertDontSee('client.crisp.chat', false);

    config(['services.crisp.website_id' => 'test-website-id']);

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('client.crisp.chat/l.js', false)
        ->assertSee('"test-website-id"', false)
        ->assertDontSee("['do', 'chat:hide']", false);
});

test('inside the app the crisp bubble starts hidden', function () {
    config(['services.crisp.website_id' => 'test-website-id']);

    $user = User::factory()->create();
    $workspace = Workspace::factory()->create(['user_id' => $user->id, 'account_id' => $user->account_id]);
    $workspace->members()->attach($user->id, membershipPivot('admin'));
    $user->update(['current_workspace_id' => $workspace->id]);

    $this->actingAs($user)
        ->get(route('app.dashboard'))
        ->assertOk()
        ->assertSee("['do', 'chat:hide']", false);
});
