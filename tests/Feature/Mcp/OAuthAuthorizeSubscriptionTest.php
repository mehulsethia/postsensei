<?php

declare(strict_types=1);

use App\Models\Account;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    config(['trypost.self_hosted' => false]);

    $account = Account::factory()->create(['trial_ends_at' => null]);
    $this->owner = User::factory()->create(['account_id' => $account->id]);
    $account->update(['owner_id' => $this->owner->id]);

    $this->workspace = Workspace::factory()->create([
        'account_id' => $account->id,
        'user_id' => $this->owner->id,
        'name' => 'No Plan Workspace',
    ]);
    $this->workspace->members()->attach($this->owner->id, membershipPivot('admin'));
    $this->owner->update(['current_workspace_id' => $this->workspace->id]);

    $this->clientId = mcpOauthClient('Claude');
    DB::table('oauth_clients')->where('id', $this->clientId)->update([
        'redirect_uris' => json_encode(['https://client.example/callback']),
    ]);
});

test('the consent screen says when a workspace has no plan, and whether the user can subscribe', function () {
    $member = User::factory()->create(['account_id' => $this->owner->account_id]);
    $this->workspace->members()->attach($member->id, membershipPivot('member'));
    $member->update(['current_workspace_id' => $this->workspace->id]);

    $this->actingAs($this->owner)
        ->get(route('passport.authorizations.authorize', oauthAuthorizeQuery($this->clientId)))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('mcp/Authorize')
            ->where('billingUrl', route('app.billing.index'))
            ->where('workspaces.0.has_access', false)
            ->where('workspaces.0.can_subscribe', true));

    $this->actingAs($member)
        ->get(route('passport.authorizations.authorize', oauthAuthorizeQuery($this->clientId)))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('workspaces.0.has_access', false)
            ->where('workspaces.0.can_subscribe', false));
});

test('a workspace with a plan can be authorized as before', function () {
    subscribeAccount($this->owner->account);

    $this->actingAs($this->owner)
        ->get(route('passport.authorizations.authorize', oauthAuthorizeQuery($this->clientId)))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('workspaces.0.has_access', true));

    $this->actingAs($this->owner)
        ->post(route('passport.authorizations.approve'), [
            'state' => 'test-state',
            'client_id' => $this->clientId,
            'auth_token' => session('authToken'),
            'workspace_id' => $this->workspace->id,
        ])
        ->assertRedirect();

    expect(DB::table('oauth_auth_codes')->where('workspace_id', $this->workspace->id)->exists())->toBeTrue();
});

test('approving a workspace without a plan is refused, even when the form is sent anyway', function () {
    $this->actingAs($this->owner)
        ->get(route('passport.authorizations.authorize', oauthAuthorizeQuery($this->clientId)))
        ->assertOk();

    $response = $this->actingAs($this->owner)
        ->post(route('passport.authorizations.approve'), [
            'state' => 'test-state',
            'client_id' => $this->clientId,
            'auth_token' => session('authToken'),
            'workspace_id' => $this->workspace->id,
        ]);

    $response->assertUnauthorized()->assertJson(['error' => 'access_denied', 'hint' => 'Active subscription required.']);
    expect(DB::table('oauth_auth_codes')->where('workspace_id', $this->workspace->id)->exists())->toBeFalse();
});

test('a workspace on a trial without a card can be authorized', function () {
    $this->owner->account->update(['trial_ends_at' => now()->addDays(3)]);

    $this->actingAs($this->owner)
        ->get(route('passport.authorizations.authorize', oauthAuthorizeQuery($this->clientId)))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('workspaces.0.has_access', true));
});
