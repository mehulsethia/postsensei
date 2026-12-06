<?php

declare(strict_types=1);

use App\Models\Account;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;

/**
 * The MCP consent screen for a workspace whose account has no plan or trial: no Authorize,
 * and a way to subscribe for the owner.
 */
test('an owner without a plan is asked to subscribe instead of authorizing', function () {
    config(['trypost.self_hosted' => false]);

    $account = Account::factory()->create(['trial_ends_at' => null]);
    $owner = User::factory()->create(['account_id' => $account->id]);
    $account->update(['owner_id' => $owner->id]);
    $workspace = Workspace::factory()->create(['account_id' => $account->id, 'user_id' => $owner->id]);
    $workspace->members()->attach($owner->id, membershipPivot('admin'));
    $owner->update(['current_workspace_id' => $workspace->id]);

    $clientId = mcpOauthClient('Claude');
    DB::table('oauth_clients')->where('id', $clientId)->update([
        'redirect_uris' => json_encode(['https://client.example/callback']),
    ]);

    $this->actingAs($owner);
    $page = visit(route('passport.authorizations.authorize', oauthAuthorizeQuery($clientId)));

    waitFor($page, '@mcp-authorize-no-plan');
    $page->assertSeeIn('@mcp-authorize-no-plan', 'To connect Claude, subscribe to PostSensei.')
        ->assertAttribute('@mcp-authorize-subscribe', 'href', route('app.billing.index'))
        ->assertMissing('@mcp-authorize-approve')
        ->assertPresent('@mcp-authorize-cancel')
        ->assertNoJavaScriptErrors();
});
