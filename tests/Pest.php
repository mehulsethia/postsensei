<?php

declare(strict_types=1);

use App\Enums\Carousel\Format;
use App\Enums\Plan\Slug;
use App\Enums\Post\Status as PostStatus;
use App\Enums\PostPlatform\ContentType;
use App\Enums\SocialAccount\GatedFeature;
use App\Enums\SocialAccount\Platform;
use App\Jobs\Analytics\BootstrapAccountAnalytics;
use App\Jobs\Analytics\CollectAccountDailySnapshot;
use App\Mcp\Servers\TryPostServer;
use App\Mcp\Tools\Post\UpdatePostTool;
use App\Models\AccessToken;
use App\Models\Account;
use App\Models\Plan;
use App\Models\Post;
use App\Models\SocialAccount;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Carousel\CarouselRenderer;
use App\Services\Http\HostResolver;
use App\Support\Billing\DodoWebhookSignature;
use App\Support\Carousel\CarouselDesign;
use App\Support\ChannelPermissions;
use App\Support\Social\PendingConnection;
use App\Support\Social\Poll;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Illuminate\Support\Uri;
use Illuminate\Testing\TestResponse;
use Laravel\Mcp\Server\Testing\TestResponse as McpTestResponse;
use Tests\BrowserTestCase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function (): void {
        Http::preventStrayRequests();
        fakePwnedPasswords();
        fakeChatGptEgressRanges();
        Queue::fake([BootstrapAccountAnalytics::class]);
    })
    ->in('Feature', 'Unit');

pest()->extend(BrowserTestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function (): void {
        fakePwnedPasswords();
        config(['trypost.tours.enabled' => false]);
    })
    ->in('Browser');

pest()->in('Feature/Social')
    ->beforeEach(fn () => Queue::fake([BootstrapAccountAnalytics::class, CollectAccountDailySnapshot::class]));

/*
|--------------------------------------------------------------------------
| Test Impact Analysis
|--------------------------------------------------------------------------
|
| Only re-run tests affected by local changes, replaying cached results for
| the rest. Scoped to local runs via "locally()" — automatically skipped on
| CI (or when the "--ci" flag is passed), which always runs the full suite.
|
*/

pest()->tia()->locally();

/*
|--------------------------------------------------------------------------
| Browser Timeout
|--------------------------------------------------------------------------
|
| CI runs the browser suite with four processes per runner, so an action can
| wait longer than the plugin's 5 seconds before its element is ready. This is
| the ceiling of each wait, not a delay.
|
*/

pest()->browser()->timeout(15000);

/*
|--------------------------------------------------------------------------
| Browser Traces
|--------------------------------------------------------------------------
|
| On CI each browser test records a Playwright trace, kept only when the test
| fails, in tests/Browser/Traces (uploaded with the screenshots). Open one
| with `npx playwright show-trace <file>.zip`. Set here and not with --trace,
| which does not reach the parallel workers.
|
*/

if (filled(getenv('CI'))) {
    pest()->browser()->trace(open: false);
}

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Issue a real Passport personal access token bound to a workspace and return
 * the plain JWT string. Use the returned token in `Authorization: Bearer ...`
 * to exercise the auth:api + workspace.token middleware stack.
 */
function strongPassword(): string
{
    return 'Tr7#pass-Word-2026';
}

function compromisedPassword(): string
{
    return 'Compromised#Pass-2026';
}

function fakePwnedPasswords(): void
{
    $hash = strtoupper(sha1(compromisedPassword()));

    Http::fake([
        'api.pwnedpasswords.com/range/*' => fn (HttpClientRequest $request) => Http::response(
            str_ends_with($request->url(), substr($hash, 0, 5)) ? substr($hash, 5).':42' : '',
        ),
    ]);
}

/**
 * OpenAI's published ChatGPT egress ranges, answered from the
 * testing.chatgpt_egress_ranges config so a test can change them after the
 * global fake is registered. null answers a failed read.
 *
 * @param  list<mixed>|null  $ranges
 */
function fakeChatGptEgressRanges(?array $ranges = []): void
{
    config(['testing.chatgpt_egress_ranges' => $ranges]);

    Http::fake([
        config('trypost.mcp_chatgpt_ip_ranges_url') => fn () => config('testing.chatgpt_egress_ranges') === null
            ? Http::response('', 500)
            : Http::response([
                'prefixes' => collect(config('testing.chatgpt_egress_ranges'))->map(fn (mixed $range): array => ['ipv4Prefix' => $range])->all(),
            ]),
    ]);
}

function passportToken(User $user, Workspace $workspace, array $scopes = []): string
{
    $result = $user->createToken('Test', $scopes);

    AccessToken::find($result->token->id)
        ->forceFill(['workspace_id' => $workspace->id])
        ->saveQuietly();

    return $result->accessToken;
}

/**
 * Create a workspace + owner + Passport token suitable for hitting the public
 * API. Drop-in replacement for the legacy `createXApiToken` helpers.
 *
 * @param  array{workspace?: Workspace}  $overrides
 * @return array{plain_token: string, workspace: Workspace, user: User}
 */
function createApiTestToken(array $overrides = []): array
{
    $workspace = data_get($overrides, 'workspace');

    if (! $workspace) {
        $user = User::factory()->create();
        $workspace = Workspace::factory()->create([
            'account_id' => $user->account_id,
            'user_id' => $user->id,
        ]);
        $workspace->members()->attach($user->id, membershipPivot('admin'));
        $user->update(['current_workspace_id' => $workspace->id]);
    } else {
        $user = $workspace->owner ?? User::factory()->create([
            'account_id' => $workspace->account_id,
        ]);

        if ($workspace->account && $workspace->account->owner_id !== $user->id) {
            $workspace->account->update(['owner_id' => $user->id]);
        }
    }

    return [
        'plain_token' => passportToken($user, $workspace),
        'workspace' => $workspace,
        'user' => $user,
    ];
}

/**
 * Pivot columns for a workspace membership: an admin, a member who publishes
 * directly, or a member whose posts need approval.
 *
 * @return array{is_admin: bool, requires_approval: bool}
 */
/**
 * Turns the Brand Brain on against a fake Intelligence service host, so tests fake its HTTP
 * with Http::fake([intelligenceUrl('/v1/...') => ...]) and never reach a real service.
 */
function enableIntelligence(): void
{
    config([
        'intelligence.enabled' => true,
        'intelligence.url' => 'http://intelligence.test',
        'intelligence.assertion.secret' => str_repeat('s', 64),
        'intelligence.assertion.ttl' => 60,
    ]);
}

function intelligenceUrl(string $path = ''): string
{
    return config('intelligence.url').$path;
}

/**
 * A subscribed admin with a LinkedIn channel, for the browser tests of Brand Brain and Remix.
 */
function brandBrainBrowserUser(): User
{
    $user = User::factory()->create();
    $workspace = Workspace::factory()->create(['account_id' => $user->account_id, 'user_id' => $user->id]);
    $workspace->members()->attach($user->id, membershipPivot('admin'));
    $user->update(['current_workspace_id' => $workspace->id]);
    subscribeAccount($user->account);
    SocialAccount::factory()->linkedin()->create(['workspace_id' => $workspace->id]);

    return $user->fresh();
}

/**
 * Fakes the Intelligence service with one active brand, its pillar and a draft, for the
 * Brand Brain and Remix browser tests.
 */
function fakeBrandBrainForBrowser(string $brandId, string $userId): void
{
    $now = now()->toIso8601String();
    $brand = ['id' => $brandId, 'name' => 'Founder voice', 'description' => '', 'status' => 'active', 'created_by' => $userId, 'created_at' => $now, 'updated_at' => $now, 'entry_count' => 1];
    $pillar = ['id' => '0193a4b2-0000-7000-8000-0000000000e1', 'entry_id' => '0193a4b2-0000-7000-8000-0000000000e2', 'version' => 1, 'kind' => 'pillar', 'title' => 'Founder writing', 'body' => '', 'attributes' => [], 'status' => 'active', 'verification' => 'confirmed', 'sensitivity' => 'normal', 'source_type' => 'user_entered', 'source_reference' => null, 'supplied_by' => $userId, 'approved_by' => $userId, 'approved_at' => $now, 'change_reason' => null, 'supersedes_id' => null, 'created_at' => $now];
    $generation = [
        'id' => '0193a4b2-0000-7000-8000-0000000000f1', 'brand_id' => $brandId, 'status' => 'succeeded', 'task' => 'draft.generate', 'task_version' => '1.0.0',
        'prompt_hash' => str_repeat('a', 64), 'output_schema_version' => 'draft-output.v1', 'provider' => 'fixture', 'model' => 'fixture-draft-1',
        'output' => ['content' => "Ninety mornings of writing changed how I build.\n\nAsk me anything.", 'hook' => 'Ninety mornings.', 'call_to_action' => null, 'hashtags' => ['#FounderWriting'], 'used_entry_ids' => [$pillar['id']], 'rationale' => '', 'needs_more_context' => false, 'missing_context' => []],
        'context' => [['entry_version_id' => $pillar['id'], 'entry_id' => $pillar['entry_id'], 'version' => 1, 'kind' => 'pillar', 'title' => 'Founder writing']],
        'context_warnings' => [], 'usage' => ['input_tokens' => 10, 'output_tokens' => 5, 'estimated_cost_micros' => 30, 'actual_cost_micros' => null, 'price_version' => 'fixture-synthetic-2026-11'],
        'attempts' => 1, 'latency_ms' => 3, 'error_code' => null, 'created_at' => $now, 'replayed' => false,
    ];

    Http::fake([
        intelligenceUrl('/v1/generations') => Http::response(['data' => $generation], 201),
        intelligenceUrl('/v1/brands') => Http::response(['data' => [$brand]]),
        intelligenceUrl("/v1/brands/{$brandId}") => Http::response(['data' => [...$brand, 'entries' => [$pillar]]]),
        intelligenceUrl("/v1/brands/{$brandId}/changes") => Http::response(['data' => ['versions' => [$pillar], 'events' => []]]),
        intelligenceUrl("/v1/brands/{$brandId}/generations") => Http::response(['data' => []]),
        intelligenceUrl('/v1/usage') => Http::response(['data' => [
            'period' => ['starts_at' => $now, 'ends_at' => $now],
            'budget' => ['monthly_cost_limit_micros' => 5_000_000, 'monthly_request_limit' => 500, 'per_minute_request_limit' => 10, 'is_default' => true],
            'used' => ['requests' => 0, 'succeeded' => 0, 'failed' => 0, 'input_tokens' => 0, 'output_tokens' => 0, 'estimated_cost_micros' => 0, 'actual_cost_micros' => null],
            'by_model' => [],
        ]]),
    ]);
}

/**
 * The claims of the assertion a faked Intelligence request carried, after checking its
 * HS256 signature against the configured secret.
 *
 * @return array<string, mixed>
 */
function intelligenceAssertion(HttpClientRequest $request): array
{
    [$header, $payload, $signature] = explode('.', Str::after($request->header('Authorization')[0] ?? '', 'Bearer '));
    $expected = rtrim(strtr(base64_encode(hash_hmac('sha256', "{$header}.{$payload}", (string) config('intelligence.assertion.secret'), true)), '+/', '-_'), '=');

    expect(hash_equals($expected, $signature))->toBeTrue();

    return json_decode(base64_decode(strtr($payload, '-_', '+/')), true, flags: JSON_THROW_ON_ERROR);
}

/**
 * The JSON a faked Intelligence request put on the wire, decoded. Unlike `data()`, which returns
 * the PHP array as sent, this shows `{}` and `[]` as the service receives them.
 *
 * @return array<string, mixed>
 */
function intelligenceWireBody(HttpClientRequest $request): array
{
    return json_decode($request->body(), true, flags: JSON_THROW_ON_ERROR);
}

/**
 * A golden request body from the Intelligence service contract, which its own tests parse.
 *
 * @return array<string, mixed>
 */
function intelligenceFixture(string $name): array
{
    return json_decode((string) file_get_contents(base_path("services/intelligence/contracts/fixtures/{$name}.json")), true, flags: JSON_THROW_ON_ERROR);
}

function membershipPivot(string $access): array
{
    return match ($access) {
        'admin' => ['is_admin' => true, 'requires_approval' => false],
        'member' => ['is_admin' => false, 'requires_approval' => false],
        'approval' => ['is_admin' => false, 'requires_approval' => true],
    };
}

/**
 * A user on the workspace's account, attached with the given access and
 * switched to that workspace.
 *
 * @param  array<string, mixed>  $attributes
 */
function workspaceMember(Workspace $workspace, string $access = 'member', array $attributes = []): User
{
    $user = User::factory()->create(['account_id' => $workspace->account_id, ...$attributes]);
    $workspace->members()->attach($user->id, membershipPivot($access));
    $user->update(['current_workspace_id' => $workspace->id]);

    return $user->fresh();
}

/**
 * A user on the workspace's account whose current workspace is this one but
 * who is not a member of it.
 */
function workspaceOutsider(Workspace $workspace): User
{
    $user = User::factory()->create(['account_id' => $workspace->account_id]);
    $user->update(['current_workspace_id' => $workspace->id]);

    return $user->fresh();
}

/**
 * An account on Socials with an active Dodo subscription to the given product
 * (`pdt_month` or `pdt_year`), plus N workspaces. Used by the billing tests.
 *
 * @param  array<string, mixed>  $subscriptionAttributes
 */
function billingAccount(string $product, array $subscriptionAttributes = [], int $workspaces = 1): Account
{
    $plan = Plan::where('slug', Slug::Socials)->firstOrFail();
    $plan->update([
        'dodo_monthly_product_id' => 'pdt_month',
        'dodo_yearly_product_id' => 'pdt_year',
    ]);

    $account = Account::factory()->create([
        'plan_id' => $plan->id,
        'trial_ends_at' => null,
    ]);

    Subscription::factory()->for($account)->create(['dodo_product_id' => $product, ...$subscriptionAttributes]);

    Workspace::factory()->count($workspaces)->create(['account_id' => $account->id]);

    return $account->refresh();
}

/**
 * The session a connect start route leaves behind: the network, the workspace,
 * the card being reconnected and where to return.
 */
function startSocialConnect(Workspace|string $workspace, Platform $platform, SocialAccount|string|null $reconnect = null, ?string $returnTo = null): PendingConnection
{
    $workspace = $workspace instanceof Workspace ? $workspace : (new Workspace)->forceFill(['id' => $workspace]);

    return PendingConnection::start($platform, $workspace, $reconnect instanceof SocialAccount ? $reconnect->id : $reconnect, $returnTo);
}

/**
 * "Finish connection" on the confirmation page, with every offered identity not
 * already connected unless a selection is given.
 *
 * @param  array<int, string>|null  $identities
 */
function finishSocialConnect(Platform $platform, ?array $identities = null): TestResponse
{
    return test()->post(route('app.social.connect.finish', $platform), [
        'identities' => $identities ?? array_values(array_diff(
            PendingConnection::current()?->identityKeys() ?? [],
            PendingConnection::current()?->lockedIdentityKeys() ?? [],
        )),
    ]);
}

/**
 * Finish always lands on the publish page of the channel it connected: the given
 * one, else any channel of the test workspace.
 */
function assertFinishedOnChannel(TestResponse $response, ?SocialAccount $channel = null): TestResponse
{
    if ($channel !== null) {
        return $response->assertRedirect(route('app.channels.publish', $channel));
    }

    $location = (string) $response->headers->get('Location');

    preg_match('#/channels/([^/]+)/publish$#', $location, $matches);

    expect(SocialAccount::query()->whereKey($matches[1] ?? '')->exists())->toBeTrue("Finish redirected to {$location}");

    return $response;
}

/**
 * Why the pending connection stopped, as the confirmation page reads it.
 */
function socialConnectFailure(): ?string
{
    return PendingConnection::current()?->failure();
}

/**
 * Every host name resolves to one public documentation address, so a fetch
 * through SafeHttpFetcher never depends on real DNS. IP literals are still
 * vetted by the guard itself.
 */
function fakePublicDns(string $address = '93.184.216.34'): void
{
    test()->mock(HostResolver::class)->shouldReceive('addresses')->andReturn([$address]);
}

/**
 * Attach an active Dodo subscription to the given account.
 */
function subscribeAccount(Account $account): void
{
    Subscription::factory()->for($account)->create();
}

/**
 * Answers Dodo Payments from memory for an account billed as customer `cus_fake` on
 * subscription `sub_fake`: the subscription with an optional discount, the customer's
 * cards (the subscription's card first, else the first), and N paid charges, one page.
 *
 * @param  array<string, mixed>|null  $discount  a Dodo discount, e.g. ['type' => 'percentage', 'amount' => 5000, 'subscription_cycles' => 3]
 */
function fakeDodoBilling(Account $account, ?array $discount = null, ?string $cardNetwork = null, int $paidInvoices = 0, ?string $secondCardNetwork = null, ?string $subscriptionCard = null, string $currency = 'USD'): void
{
    config(['services.dodo.api_key' => 'dodo_test_fake']);
    $account->forceFill(['dodo_customer_id' => 'cus_fake'])->save();
    Subscription::factory()->for($account)->create(['dodo_subscription_id' => 'sub_fake', 'dodo_product_id' => 'pdt_month']);

    $card = fn (string $id, string $network, string $last4, int $year): array => [
        'payment_method_id' => $id,
        'payment_method' => 'card',
        'card' => ['card_network' => $network, 'last4_digits' => $last4, 'expiry_month' => 4, 'expiry_year' => $year],
    ];

    $cards = array_values(array_filter([
        filled($cardNetwork) ? $card('pm_fake', $cardNetwork, '4242', 2044) : null,
        filled($secondCardNetwork) ? $card('pm_fake_second', $secondCardNetwork, '5454', 2055) : null,
    ]));

    $payments = collect(range(1, $paidInvoices))
        ->filter(fn (): bool => $paidInvoices > 0)
        ->map(fn (int $index): array => [
            'payment_id' => "pay_fake_{$index}",
            'created_at' => now()->subMonths($index)->toIso8601String(),
            'total_amount' => 1900,
            'currency' => 'USD',
            'status' => 'succeeded',
            'customer' => ['customer_id' => 'cus_fake'],
        ])
        ->values()
        ->all();

    $api = config('trypost.dodo.api');

    Http::fake([
        "{$api}/subscriptions/sub_fake" => Http::response(dodoSubscription('sub_fake', 'cus_fake', [
            'currency' => $currency,
            'payment_method_id' => $subscriptionCard,
            'discounts' => array_values(array_filter([$discount])),
        ])),
        "{$api}/customers/cus_fake/payment-methods*" => Http::response(['items' => $cards]),
        "{$api}/payments*" => function (HttpClientRequest $request) use ($payments) {
            $query = Uri::of($request->url())->query();
            $size = (int) $query->get('page_size', 10);
            $page = (int) $query->get('page_number', 0);

            return Http::response(['items' => array_slice($payments, $page * $size, $size)]);
        },
    ]);
}

/**
 * A Dodo subscription object as its API returns it.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function dodoSubscription(string $id, string $customerId, array $overrides = []): array
{
    return [
        'subscription_id' => $id,
        'product_id' => 'pdt_month',
        'status' => 'active',
        'created_at' => now()->toIso8601String(),
        'next_billing_date' => now()->addMonth()->toIso8601String(),
        'previous_billing_date' => now()->toIso8601String(),
        'trial_period_days' => 0,
        'cancel_at_next_billing_date' => false,
        'recurring_pre_tax_amount' => 1900,
        'currency' => 'USD',
        'customer' => ['customer_id' => $customerId, 'email' => 'owner@example.com', 'name' => 'Owner'],
        'metadata' => [],
        'discounts' => [],
        ...$overrides,
    ];
}

/**
 * A signed Dodo webhook delivery to the app, as Dodo sends it.
 *
 * @param  array<string, mixed>  $data
 */
function postDodoWebhook(string $type, array $data, ?string $id = null): TestResponse
{
    $secret = 'whsec_'.base64_encode('postsensei-test-webhook-secret');
    config(['services.dodo.webhook_secret' => $secret]);

    $id ??= 'msg_'.Str::random(16);
    $timestamp = now()->getTimestamp();
    $body = json_encode(['business_id' => 'bus_test', 'type' => $type, 'timestamp' => now()->toIso8601String(), 'data' => $data], JSON_THROW_ON_ERROR);

    return test()->call('POST', route('billing.dodo.webhook'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_WEBHOOK_ID' => $id,
        'HTTP_WEBHOOK_TIMESTAMP' => (string) $timestamp,
        'HTTP_WEBHOOK_SIGNATURE' => 'v1,'.DodoWebhookSignature::sign($secret, $id, $timestamp, $body),
    ], $body);
}

/**
 * Turns PostHog on for the test, as on an install with an API key.
 */
function enablePostHog(): void
{
    config(['services.posthog.enabled' => true, 'services.posthog.api_key' => 'phc_test_key']);
}

/**
 * Make dispatching the given job throw, as when the queue is down, while every
 * other job dispatches as usual. `$when` narrows the failure to the jobs it
 * accepts.
 *
 * @param  class-string  $jobClass
 * @param  (Closure(object): bool)|null  $when
 */
function failDispatchOf(string $jobClass, ?Closure $when = null): void
{
    $dispatcher = Bus::getFacadeRoot();
    $bus = Mockery::mock($dispatcher);
    $bus->shouldReceive('dispatch')
        ->with(Mockery::on(fn (mixed $job): bool => $job instanceof $jobClass && ($when === null || $when($job))))
        ->andThrow(new RuntimeException('Queue is down.'));
    $bus->shouldReceive('dispatch')->andReturnUsing(fn (mixed $job, mixed $handler = null): mixed => $dispatcher->dispatch($job, $handler));

    Bus::swap($bus);
}

/**
 * Insert an OAuth client suitable for MCP connection tests.
 */
function mcpOauthClient(string $name = 'My Agent'): string
{
    $id = (string) Str::uuid();

    DB::table('oauth_clients')->insert([
        'id' => $id,
        'name' => $name,
        'secret' => null,
        'provider' => null,
        'redirect_uris' => '[]',
        'grant_types' => json_encode(['authorization_code', 'refresh_token']),
        'revoked' => false,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return $id;
}

/**
 * @return array<string, string>
 */
function oauthAuthorizeQuery(
    string $clientId,
    string $redirectUri = 'https://client.example/callback',
    string $prompt = 'consent',
): array {
    $verifier = Str::random(64);
    $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');

    return [
        'client_id' => $clientId,
        'redirect_uri' => $redirectUri,
        'response_type' => 'code',
        'scope' => 'mcp:use',
        'state' => 'test-state',
        'code_challenge' => $challenge,
        'code_challenge_method' => 'S256',
        'prompt' => $prompt,
    ];
}

/**
 * Create an active OAuth access token for MCP connection tests.
 *
 * @param  list<string>  $scopes
 */
function mcpAccessToken(
    User $user,
    string $clientId,
    ?Workspace $workspace = null,
    array $scopes = ['mcp:use'],
): AccessToken {
    $token = new AccessToken;
    $token->forceFill([
        'id' => Str::random(80),
        'user_id' => $user->id,
        'client_id' => $clientId,
        'workspace_id' => $workspace?->id,
        'name' => 'MCP',
        'scopes' => $scopes,
        'revoked' => false,
        'expires_at' => now()->addYear(),
    ])->save();

    return $token->refresh();
}

/**
 * Connects an AI to the user's current workspace, as connecting one through
 * MCP does, so the in-app invitation to connect one (`McpPromptTour`) is not
 * shown. A browser test whose page should not carry the card calls it.
 */
function connectAiTo(User $user): void
{
    mcpAccessToken($user, mcpOauthClient('Claude'), $user->currentWorkspace);
}

/**
 * Issue a Passport token, attach it to a dedicated MCP OAuth client, and bind
 * it to a workspace — the post-#222 shape used by middleware / MCP endpoint tests.
 *
 * @param  list<string>  $scopes
 * @return array{token: AccessToken, plain_token: string}
 */
function mcpBearerToken(User $user, Workspace $workspace, array $scopes = ['mcp:use'], string $clientName = 'My Agent'): array
{
    $result = $user->createToken('MCP', $scopes);
    $token = AccessToken::query()->findOrFail($result->token->id);

    // Reassign to a dedicated MCP client so we never mutate Passport's shared
    // personal-access client (which would poison PAT fixtures in the same run).
    $token->forceFill([
        'client_id' => mcpOauthClient($clientName),
        'workspace_id' => $workspace->id,
    ])->saveQuietly();

    return [
        'token' => $token->refresh(),
        'plain_token' => $result->accessToken,
    ];
}

/**
 * Move a member onto a shared account (stranded-member / invitee fixture).
 *
 * @return array{
 *     owner: User,
 *     member: User,
 *     shared_workspaces: list<Workspace>
 * }
 */
function strandedMemberOnSharedAccount(
    int $sharedWorkspaces = 0,
    bool $attachMember = true,
    bool $attachMemberToAll = true,
    bool $setMemberCurrent = false,
    ?User $owner = null,
    ?string $memberEmail = null,
): array {
    $owner ??= User::factory()->create();
    $member = User::factory()->create(array_filter([
        'email' => $memberEmail,
    ]));

    // Closed-account model: the member's empty signup shell is gone after
    // accepting the invite, so drop it here to match the real state.
    $member->account?->delete();

    $shared = [];

    for ($i = 0; $i < $sharedWorkspaces; $i++) {
        $workspace = Workspace::factory()->create([
            'account_id' => $owner->account_id,
            'user_id' => $owner->id,
        ]);

        $workspace->members()->syncWithoutDetaching([
            $owner->id => membershipPivot('admin'),
        ]);

        if ($attachMember && ($attachMemberToAll || $i === 0)) {
            $workspace->members()->attach($member->id, membershipPivot('member'));
        }

        $shared[] = $workspace;
    }

    $member->update([
        'account_id' => $owner->account_id,
        'current_workspace_id' => ($setMemberCurrent && $shared !== [])
            ? $shared[0]->id
            : null,
    ]);

    return [
        'owner' => $owner->fresh(),
        'member' => $member->fresh(),
        'shared_workspaces' => $shared,
    ];
}

/**
 * A workspace reachable both through a REST API token and as the MCP actor,
 * for tests that run one scenario through both surfaces.
 *
 * @return array{user: User, workspace: Workspace, token: string}
 */
function parityContext(): array
{
    $result = createApiTestToken();

    return [
        'user' => $result['user']->fresh(),
        'workspace' => $result['workspace'],
        'token' => $result['plain_token'],
    ];
}

/**
 * A post on a channel of a poll's network (X, Mastodon or Threads), owned by a
 * signed-in member, for the composer's browser tests. Every request to a
 * network answers empty.
 *
 * @param  array<string, mixed>  $attributes
 * @param  array<string, mixed>  $accountAttributes
 * @param  array<string, mixed>  $userAttributes
 */
function seedPollComposerPost(ContentType $type, array $attributes = [], array $accountAttributes = [], array $userAttributes = []): Post
{
    Http::fake(['*' => Http::response([], 200)]);

    $user = User::factory()->create($userAttributes);
    $workspace = Workspace::factory()->create(['user_id' => $user->id]);
    $workspace->members()->attach($user->id, membershipPivot('member'));
    $user->update(['current_workspace_id' => $workspace->id]);
    connectAiTo($user);

    $account = SocialAccount::factory()->{$type->platform()->value}()->create([
        'workspace_id' => $workspace->id,
        'username' => 'trypostit',
        'token_expires_at' => now()->addDays(20),
        ...$accountAttributes,
    ]);

    $post = Post::factory()->forAccount($account, $type)->create([
        'user_id' => $user->id,
        'content' => 'Which network brings you the most customers?',
        ...$attributes,
    ]);

    test()->actingAs($user);

    return $post;
}

/**
 * Opens a post in the composer, once its network's Poll type can be picked.
 */
function openPollComposer(Post $post): mixed
{
    $pollType = Poll::for($post->platform)::contentType()->value;
    $page = visit(route('app.posts.edit', $post))->resize(1280, 900);
    waitFor($page, "@composer-type-{$post->social_account_id}-{$pollType}");

    return $page;
}

/**
 * A draft of a poll's network (X, Mastodon or Threads) in the parity
 * context's workspace, asking 'Tabs or spaces?'.
 *
 * @param  array<string, mixed>  $meta
 * @param  array<string, mixed>  $accountMeta
 */
function pollParityPost(ContentType $type, array $meta = [], array $accountMeta = []): Post
{
    $account = SocialAccount::factory()->{$type->platform()->value}()->create(['workspace_id' => test()->workspace->id, 'meta' => $accountMeta]);

    return Post::factory()->forAccount($account, $type)->create([
        'user_id' => test()->user->id,
        'content' => 'Tabs or spaces?',
        'status' => PostStatus::Draft,
        'media' => [],
        'meta' => $meta,
    ]);
}

/**
 * Sends the same post update through one surface: the web composer, the REST
 * API or the MCP tool, and returns that surface's own response, which is why
 * the return type is a union.
 *
 * @param  array<string, mixed>  $changes
 */
function pollParityUpdate(string $surface, Post $post, array $changes): TestResponse|McpTestResponse
{
    $payload = [
        'content' => $post->content,
        'content_type' => $post->content_type->value,
        'status' => PostStatus::Draft->value,
        ...$changes,
    ];

    return match ($surface) {
        'web' => test()->actingAs(test()->user)->putJson(route('app.posts.update', $post), ['media' => [], ...$payload]),
        'api' => test()->withHeaders(parityApi(test()->token))->putJson(route('api.posts.update', $post), $payload),
        'mcp' => TryPostServer::actingAs(test()->user)->tool(UpdatePostTool::class, ['post_id' => $post->id, ...$payload]),
    };
}

/**
 * @return array<string, string>
 */
function parityApi(string $token): array
{
    return ['Authorization' => "Bearer {$token}", 'Accept' => 'application/json'];
}

/**
 * The structured content an MCP list tool returns for the same page as a paginated API list response.
 *
 * @return array<string, mixed>
 */
function parityMcpPage(string $key, TestResponse $api): array
{
    return [
        $key => $api->json('data'),
        'total' => $api->json('meta.total'),
        'per_page' => $api->json('meta.per_page'),
        'current_page' => $api->json('meta.current_page'),
        'last_page' => $api->json('meta.last_page'),
    ];
}

/**
 * Wait until the Inter web font is loaded, so layout assertions measure the
 * font users see instead of whichever fallback the operating system has.
 */
function waitForWebFonts(mixed $page): void
{
    // The app uses system fonts (Helvetica Neue stack), so there is no web font to
    // wait for by name; settle whatever faces the page declares, then fonts.ready.
    $page->script(<<<'JS'
        (async () => {
            await Promise.all([...document.fonts]
                .filter((face) => face.status !== 'unloaded')
                .map((face) => face.loaded.catch(() => null)));
            await document.fonts.ready;
        })();
    JS);
}

/**
 * Wait until a JavaScript expression is true in the page, for up to 30
 * seconds (longer for a slow import or a fallback that polls the server),
 * and fail the test when it never is: every wait is also an assertion.
 * Assertions do not wait for the SPA to paint, and a blocking sleep() would
 * starve the server that serves the page, so the page polls.
 */
function waitForCondition(mixed $page, string $condition, int $seconds = 30): void
{
    $attempts = $seconds * 20;

    $met = $page->script(<<<JS
        (async () => {
            for (let i = 0; i < {$attempts}; i++) {
                if ({$condition}) return true;
                await new Promise((resolve) => setTimeout(resolve, 50));
            }

            return false;
        })();
    JS);

    expect($met)->toBeTrue("Waited {$seconds}s for: {$condition}");
}

/**
 * Wait until a condition the test reads on the server (a row in the database)
 * holds, letting the page's own requests land between tries, and fail the
 * test when it never does.
 */
function waitForDatabase(mixed $page, Closure $condition): void
{
    for ($attempt = 0; $attempt < 50 && ! $condition(); $attempt++) {
        $page->script('new Promise((resolve) => setTimeout(resolve, 100))');
    }

    expect($condition())->toBeTrue('Waited 5s for a condition on the server.');
}

/**
 * Wait until the page's URL carries this query parameter value.
 */
function waitForQueryParameter(mixed $page, string $name, string $value): void
{
    $name = json_encode($name);
    $value = json_encode($value);

    waitForCondition($page, "new URLSearchParams(location.search).get({$name}) === {$value}");
}

/**
 * The selector as a JavaScript string, with `@name` standing for
 * `[data-testid="name"]` as in `$page->click('@name')`, anywhere in it:
 * `@channel-settings-rows [role="combobox"]`.
 */
function jsSelector(string $selector): string
{
    return json_encode(preg_replace('/@([\w-]+)/', '[data-testid="$1"]', $selector));
}

/**
 * Wait until the note editor matching the selector shows that text, trimmed.
 * The editor is a contenteditable, so it has no value to assert. When it never
 * does, the failure says what the editor shows instead and where the focus is.
 */
function waitForEditorText(mixed $page, string $selector, string $text): void
{
    $expected = json_encode($text, JSON_THROW_ON_ERROR);
    $element = 'document.querySelector('.jsSelector($selector).')';

    $result = $page->script(<<<JS
        (async () => {
            const read = () => {$element}?.innerText.trim() ?? null;

            for (let i = 0; i < 600; i++) {
                if (read() === {$expected}) return { met: true };
                await new Promise((resolve) => setTimeout(resolve, 50));
            }

            const focused = document.activeElement;

            return { met: false, shown: read(), focus: focused?.dataset?.testid ?? focused?.tagName ?? null };
        })();
    JS);

    $shown = json_encode(data_get($result, 'shown'), JSON_UNESCAPED_UNICODE);
    $focus = json_encode(data_get($result, 'focus'));

    expect(data_get($result, 'met'))->toBeTrue("Waited 30s for {$selector} to show {$expected}; it shows {$shown}, with the focus on {$focus}.");
}

/**
 * Wait until an element matching the selector exists and the expression,
 * written about `element`, is true: "element.getAttribute('aria-checked') === 'true'".
 */
function waitForState(mixed $page, string $selector, string $expression, int $seconds = 30): void
{
    $selector = jsSelector($selector);

    waitForCondition($page, "((element) => element && ({$expression}))(document.querySelector({$selector}))", $seconds);
}

/**
 * Keeps the element matching the selector as `window.__remembered[$name]`, so
 * a later wait can tell whether the page still shows that same element
 * (`element === window.__remembered.<name>`) or replaced it.
 */
function rememberElement(mixed $page, string $selector, string $name): void
{
    waitFor($page, $selector);

    $selector = jsSelector($selector);
    $name = json_encode($name);

    $page->script("(() => { window.__remembered = { ...window.__remembered, [{$name}]: document.querySelector({$selector}) }; })()");
}

/**
 * Presses the pointer down on the element matching the selector, the start of
 * a click: an open modal layer takes the pointer events of the page around
 * it, so a real click cannot reach that element, while the layer still hears
 * the press as one outside it.
 */
function pointerDownOn(mixed $page, string $selector): void
{
    waitFor($page, $selector);

    $selector = jsSelector($selector);

    $page->script("document.querySelector({$selector}).dispatchEvent(new PointerEvent('pointerdown', { bubbles: true }))");
}

/**
 * Wait until an element matching the selector is mounted and laid out.
 */
function waitFor(mixed $page, string $selector, int $seconds = 30): void
{
    waitForState($page, $selector, 'element.getBoundingClientRect().height > 0', $seconds);
}

/**
 * Wait until the element matching the selector is open (its `data-state`,
 * `open` by default) and has finished animating in, so a click or a
 * measurement lands where the user would see it.
 */
function waitForOpen(mixed $page, string $selector, string $state = 'open'): void
{
    $state = json_encode($state);

    waitForState($page, $selector, "element.getAttribute('data-state') === {$state} && element.getAnimations().every((animation) => animation.playState !== 'running')");
}

/**
 * Wait until no element matches the selector.
 */
function waitForGone(mixed $page, string $selector, int $seconds = 30): void
{
    $selector = jsSelector($selector);

    waitForCondition($page, "!document.querySelector({$selector})", $seconds);
}

/**
 * Wait until any element matching the selector contains the text.
 */
function waitForText(mixed $page, string $selector, string $text): void
{
    $selector = jsSelector($selector);
    $text = json_encode($text);

    waitForCondition($page, "[...document.querySelectorAll({$selector})].some((element) => element.textContent.includes({$text}))");
}

/**
 * Wait until the number of elements matching the selector compares to the
 * count: exactly (`===`, the default) or with another operator (`>=`, `>`).
 */
function waitForCount(mixed $page, string $selector, int $count, string $operator = '==='): void
{
    $selector = jsSelector($selector);

    waitForCondition($page, "document.querySelectorAll({$selector}).length {$operator} {$count}");
}

/**
 * Wait until one element is gone or another is shown, whichever happens
 * first, so the assertion after it fails at once on the other outcome
 * instead of waiting out the timeout.
 */
function waitForGoneOrShown(mixed $page, string $gone, string $shown): void
{
    $gone = jsSelector($gone);
    $shown = jsSelector($shown);

    waitForCondition($page, "!document.querySelector({$gone}) || document.querySelector({$shown})");
}

/**
 * Wait until the page is at this path.
 */
function waitForPath(mixed $page, string $path): void
{
    $path = json_encode($path);

    waitForCondition($page, "location.pathname === {$path}");
}

/**
 * The JS expression that reads one item of a user's browser storage
 * (`trypost:<user id>`, see `resources/js/lib/browserStorage.ts`): from `user`,
 * or from one workspace's block when `$workspaceId` is given.
 */
function browserStorageItemJs(User $user, string $item, ?string $workspaceId = null): string
{
    $scope = filled($workspaceId) ? "workspaces?.['{$workspaceId}']" : 'user';

    return "JSON.parse(localStorage.getItem('trypost:{$user->id}') ?? 'null')?.{$scope}?.['{$item}'] ?? null";
}

function browserStorageItem(mixed $page, User $user, string $item, ?string $workspaceId = null): mixed
{
    return $page->script(browserStorageItemJs($user, $item, $workspaceId));
}

/**
 * The whole value of a user's browser storage key (`trypost:<user id>`), as
 * the page keeps it, or null when it holds none or no JSON.
 */
function browserStorage(mixed $page, User $user): mixed
{
    $key = json_encode("trypost:{$user->id}");

    return $page->script("(() => { try { return JSON.parse(localStorage.getItem({$key})); } catch { return null; } })()");
}

/**
 * Every key the page keeps in its localStorage.
 *
 * @return list<string>
 */
function localStorageKeys(mixed $page): array
{
    return $page->script('Object.keys(localStorage)');
}

/**
 * Writes a raw text as a user's browser storage value, for the values the app
 * must read past (not JSON, another version, a wrong shape); a well-formed
 * item goes through `setBrowserStorageItem()`.
 */
function setRawBrowserStorage(mixed $page, User $user, string $raw): void
{
    $key = json_encode("trypost:{$user->id}");
    $raw = json_encode($raw);

    $page->script("localStorage.setItem({$key}, {$raw})");
}

/**
 * Makes the page's browser refuse its storage from now on, as a private
 * window or blocked site data does, and fails when it still allows it.
 */
function refuseBrowserStorage(mixed $page): void
{
    $page->script(<<<'JS'
        (() => {
            const refuse = () => { throw new DOMException('denied', 'SecurityError'); };
            Storage.prototype.getItem = refuse;
            Storage.prototype.setItem = refuse;
        })()
    JS);

    expect($page->script("(() => { try { localStorage.getItem('x'); return 'allowed'; } catch { return 'refused'; } })()"))->toBe('refused');
}

/**
 * The value of an expression about `element` for every element matching the
 * selector, in page order.
 *
 * @return list<mixed>
 */
function elementsMap(mixed $page, string $selector, string $expression): array
{
    $selector = jsSelector($selector);

    return $page->script("[...document.querySelectorAll({$selector})].map((element) => ({$expression}))");
}

/**
 * Changes the element the selector matches the way the browser or the user
 * would (scrolling it, resizing what holds it), with `element` in scope.
 */
function onElement(mixed $page, string $selector, string $statement): void
{
    $selector = jsSelector($selector);

    $page->script("((element) => { {$statement}; })(document.querySelector({$selector}))");
}

/**
 * Lets the page run for a while without waiting on anything, to show that
 * something stays as it is (a dialog left open across polls). Never a
 * PHP `sleep()`, which would stop the page's own requests.
 */
function letPageRun(mixed $page, int $milliseconds): void
{
    $page->script("new Promise((resolve) => setTimeout(resolve, {$milliseconds}))");
}

/**
 * Fires a click on the element matching the selector without moving the
 * pointer there, for an element an open modal layer keeps out of the
 * pointer's reach (a click through `$page->click()` would never land).
 */
function clickWithoutPointer(mixed $page, string $selector): void
{
    waitFor($page, $selector);

    $selector = jsSelector($selector);

    $page->script("document.querySelector({$selector}).click()");
}

/**
 * Plays a broadcast on the page as if Reverb delivered it: the event reaches
 * the `useEcho` listeners of that private channel through the Pusher client
 * Echo connects with (pusher-js keeps every client in `Pusher.instances`).
 * Browser tests broadcast with the null driver, so a server event never
 * arrives on its own. `$channel` is the name the app listens on
 * (`workspace.{id}`), `$event` the event's `broadcastAs()` name.
 *
 * @param  array<string, mixed>  $payload
 */
function broadcastToPage(mixed $page, string $channel, string $event, array $payload): void
{
    $name = json_encode("private-{$channel}");
    $eventName = json_encode($event);
    $data = json_encode($payload);

    waitForCondition($page, "Boolean(window.Pusher.instances[0]?.channel({$name}))");
    $page->script("window.Pusher.instances[0].channel({$name}).emit({$eventName}, {$data})");
}

/**
 * Plays the page's socket dropping and connecting again on the Pusher client
 * Echo connects with, which Echo reports to `useConnectionStatus()`
 * listeners. Each change is its own script, so the page sees the drop
 * before the reconnection.
 */
function reconnectPageSocket(mixed $page): void
{
    foreach (['disconnected', 'connected'] as $state) {
        $page->script("const connection = window.Pusher.instances[0].connection; connection.state = '{$state}'; connection.emit('state_change', { current: '{$state}' });");
        waitForCondition($page, "window.Pusher.instances[0].connection.state === '{$state}'");
    }
}

/**
 * Tells the page that the user's browser storage changed in another tab, as
 * the browser does with a `storage` event: seed the change with
 * `setBrowserStorageItem()` first.
 */
function announceBrowserStorageFromAnotherTab(mixed $page, User $user): void
{
    $key = json_encode("trypost:{$user->id}");

    $page->script("window.dispatchEvent(new StorageEvent('storage', { key: {$key}, newValue: localStorage.getItem({$key}) }))");
}

/**
 * Saves one item of a user's browser storage the way the app does, keeping
 * every other item.
 */
function setBrowserStorageItem(mixed $page, User $user, string $item, mixed $value, ?string $workspaceId = null): void
{
    $key = json_encode("trypost:{$user->id}");
    $name = json_encode($item);
    $json = json_encode($value);
    $workspace = json_encode(filled($workspaceId) ? $workspaceId : null);

    $page->script(<<<JS
        (() => {
            const storage = JSON.parse(localStorage.getItem({$key}) ?? 'null') ?? { version: 1, user: {}, workspaces: {} };
            const workspaceId = {$workspace};

            if (workspaceId === null) {
                storage.user[{$name}] = {$json};
            } else {
                storage.workspaces[workspaceId] = { ...storage.workspaces[workspaceId], [{$name}]: {$json} };
            }

            localStorage.setItem({$key}, JSON.stringify(storage));
        })()
    JS);
}

/**
 * Records what every canvas on the page draws from now on: each text with
 * its direction, place, width, alignment and font (`window.__drawn`), each image's address
 * (`window.__images`) and how many patterns it fills with (`window.__patterns`,
 * the share card's hatch for a previous period). A canvas cannot be read back
 * as text, so a test of a painted card reads these instead.
 */
function recordCanvasDrawing(mixed $page): void
{
    $page->script(<<<'JS'
        (() => {
            if (window.__drawn) {
                return;
            }

            window.__drawn = [];
            window.__images = [];
            window.__patterns = 0;
            window.__paths = [];
            const NativePath2D = window.Path2D;
            window.Path2D = class extends NativePath2D {
                constructor(path) {
                    super(path);

                    if (typeof path === 'string') {
                        window.__paths.push(path);
                    }
                }
            };
            const createPattern = CanvasRenderingContext2D.prototype.createPattern;
            const fillText = CanvasRenderingContext2D.prototype.fillText;
            const drawImage = CanvasRenderingContext2D.prototype.drawImage;
            CanvasRenderingContext2D.prototype.fillText = function (text, ...rest) {
                window.__drawn.push({ text: String(text), direction: this.direction, x: rest[0], y: rest[1], width: this.measureText(String(text)).width, align: this.textAlign, font: this.font });

                return fillText.call(this, text, ...rest);
            };
            CanvasRenderingContext2D.prototype.createPattern = function (...args) {
                window.__patterns += 1;

                return createPattern.apply(this, args);
            };
            CanvasRenderingContext2D.prototype.drawImage = function (image, ...rest) {
                window.__images.push(image.src ?? '');

                return drawImage.call(this, image, ...rest);
            };
        })();
    JS);
}

/**
 * Loads config/trypost.php again with the given environment, the way the
 * framework reads it at boot and when it builds the config cache, then puts
 * every variable back as it was.
 *
 * @param  array<string, string>  $environment
 * @return array<string, mixed>
 */
function trypostConfigWith(array $environment): array
{
    $previous = collect($environment)->map(fn (string $value, string $key): array => [getenv($key), $_ENV[$key] ?? null, $_SERVER[$key] ?? null]);

    foreach ($environment as $key => $value) {
        putenv("{$key}={$value}");
        $_ENV[$key] = $_SERVER[$key] = $value;
    }

    try {
        return require config_path('trypost.php');
    } finally {
        foreach ($previous as $key => [$env, $envArray, $server]) {
            putenv($env === false ? $key : "{$key}={$env}");

            if ($envArray === null) {
                unset($_ENV[$key]);
            } else {
                $_ENV[$key] = $envArray;
            }

            if ($server === null) {
                unset($_SERVER[$key]);
            } else {
                $_SERVER[$key] = $server;
            }
        }
    }
}

/**
 * Puts a feature behind scopes on a network for a test: its `permissions`
 * entry (with optional copy keys), and those scopes added to the scopes the
 * network's connect asks for, so the feature is on and only the channel's
 * grant decides (`ChannelPermissions`).
 *
 * @param  list<string>  $scopes
 * @param  array{message?: string, member_message?: string}  $copy
 */
function gateFeature(Platform $platform, GatedFeature $feature, array $scopes, array $copy = []): void
{
    config([
        "trypost.platforms.{$platform->value}.permissions.{$feature->value}" => ['scopes' => $scopes, ...$copy],
        "trypost.platforms.{$platform->value}.scopes" => [...ChannelPermissions::requestedScopes($platform), ...$scopes],
    ]);
}

/**
 * Swaps the Chrome renderer for one that writes a real PNG per slide (or a tiny PDF), so tests
 * exercise storage and attachment without a browser. Records each call.
 */
function fakeCarouselRenderer(): object
{
    $fake = new class extends CarouselRenderer
    {
        /** @var list<array{design: CarouselDesign, slides: int, format: Format}> */
        public array $calls = [];

        public function render(string $directory, CarouselDesign $design, array $slides, Format $format): array
        {
            $this->calls[] = ['design' => $design, 'slides' => count($slides), 'format' => $format];

            if ($format === Format::Pdf) {
                File::put("{$directory}/carousel.pdf", "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");

                return ["{$directory}/carousel.pdf"];
            }

            return array_map(function (int $index) use ($directory, $design): string {
                $image = new Imagick;
                $image->newImage($design->size->width(), $design->size->height(), $design->theme->background, 'png');
                $path = "{$directory}/slide-{$index}.png";
                $image->writeImage($path);

                return $path;
            }, array_keys($slides));
        }
    };

    app()->instance(CarouselRenderer::class, $fake);

    return $fake;
}

/**
 * The bytes of a small real JPEG, for carousel photo tests.
 */
function carouselTestJpeg(int $width = 40, int $height = 30): string
{
    $image = new Imagick;
    $image->newImage($width, $height, '#3366CC', 'jpeg');
    $bytes = $image->getImageBlob();
    $image->clear();

    return $bytes;
}

/**
 * @return list<array{heading: string, body: string}>
 */
function carouselSlides(int $count = 3): array
{
    return array_map(fn (int $index): array => ['heading' => "Slide {$index}", 'body' => "Body {$index}"], range(1, $count));
}

/**
 * @return array<string, mixed>
 */
function carouselTemplatePayload(array $theme = []): array
{
    return [
        'name' => 'Founder bold',
        'layout' => 'bold',
        'size' => 'portrait',
        'theme' => [
            'background' => '#FAF9F6',
            'text' => '#161616',
            'accent' => '#D4F53C',
            'font' => 'sans',
            'author_name' => 'Mehul Sethia',
            'author_handle' => '@mehul',
            'show_author' => true,
            'show_page_numbers' => true,
            'show_swipe_hint' => true,
            ...$theme,
        ],
    ];
}
