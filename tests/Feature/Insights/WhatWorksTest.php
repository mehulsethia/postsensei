<?php

declare(strict_types=1);

use App\Enums\Analytics\PublicationContentType;
use App\Enums\Insights\HookStyle;
use App\Mcp\Servers\TryPostServer;
use App\Mcp\Tools\Insights\GetWhatWorksTool;
use App\Models\AnalyticsPublication;
use App\Models\AnalyticsPublicationDailySnapshot;
use App\Models\Post;
use App\Models\SocialAccount;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceLabel;
use App\Support\Hashtags;
use Illuminate\Testing\Fluent\AssertableJson;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->user = User::factory()->create(['timezone' => 'UTC']);
    $this->workspace = Workspace::factory()->create(['user_id' => $this->user->id, 'account_id' => $this->user->account_id]);
    $this->workspace->members()->attach($this->user->id, membershipPivot('admin'));
    $this->user->update(['current_workspace_id' => $this->workspace->id]);
    $this->channel = SocialAccount::factory()->threads()->create(['workspace_id' => $this->workspace->id]);
});

function publishedWithNumbers(object $test, string $text, int $engagement, PublicationContentType $type = PublicationContentType::Text, ?WorkspaceLabel $label = null): void
{
    $post = Post::factory()->forAccount($test->channel)->published()->create(['workspace_id' => $test->workspace->id, 'user_id' => $test->user->id, 'content' => "<p>{$text}</p>"]);

    if ($label !== null) {
        $post->labels()->attach($label);
    }

    $publication = AnalyticsPublication::factory()->create([
        'workspace_id' => $test->workspace->id,
        'social_account_id' => $test->channel->id,
        'social_account_key' => $test->channel->id,
        'platform' => $test->channel->platform,
        'network' => $test->channel->platform->network(),
        'post_id' => $post->id,
        'content_type' => $type,
        'provider_published_at' => now()->subDays(3),
    ]);

    AnalyticsPublicationDailySnapshot::factory()->create(['publication_id' => $publication->id, 'engagement_count' => $engagement, 'exposure_count' => $engagement * 10]);
}

test('openings are classified from the first line', function (string $line, HookStyle $style) {
    expect(HookStyle::of($line))->toBe($style);
})->with([
    ['Why do founders hate hiring?', HookStyle::Question],
    ['How we hired 20 engineers', HookStyle::HowTo],
    ['7 lessons from a year of building', HookStyle::Number],
    ['Unpopular opinion: daily standups are overrated', HookStyle::Contrarian],
    ['I quit my job in 2019.', HookStyle::Story],
    ['Shipping beats planning.', HookStyle::Statement],
]);

test('hashtags are extracted once, lowercased', function () {
    expect(Hashtags::extract('Ship it #BuildInPublic and #buildinpublic, then #AI'))->toBe(['buildinpublic', 'ai']);
});

test('What works ranks groups against the average and names the winners', function () {
    $pillar = WorkspaceLabel::factory()->create(['workspace_id' => $this->workspace->id, 'name' => 'Hiring']);

    publishedWithNumbers($this, 'Why is hiring so hard? #hiring', 90, label: $pillar);
    publishedWithNumbers($this, 'What makes a great first hire? #hiring', 70, label: $pillar);
    publishedWithNumbers($this, 'Shipping beats planning.', 10);
    publishedWithNumbers($this, 'Planning is a trap.', 10, PublicationContentType::Image);

    $this->actingAs($this->user)->get(route('app.insights.what-works'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('insights/WhatWorks')
            ->where('report.posts', 4)
            ->where('report.average_engagement', 45)
            ->where('report.groups.hook.0.name', HookStyle::Question->label())
            ->where('report.groups.hook.0.lift', 1.78)
            ->where('report.groups.label.0.name', 'Hiring')
            ->where('report.groups.hashtag.0.name', '#hiring')
            ->where('report.findings', fn ($findings): bool => collect($findings)->contains(fn (string $finding): bool => str_contains($finding, 'Opens with a question'))));
});

test('Claude reads the same report', function () {
    publishedWithNumbers($this, 'Why is hiring so hard?', 30);

    TryPostServer::actingAs($this->user)->tool(GetWhatWorksTool::class, ['period' => 30])
        ->assertOk()
        ->assertStructuredContent(fn (AssertableJson $json) => $json->where('period', 30)->where('posts', 1)->etc());
});

test('another workspace never counts, and an unknown period is refused', function () {
    $other = AnalyticsPublication::factory()->create(['provider_published_at' => now()->subDay()]);
    AnalyticsPublicationDailySnapshot::factory()->create(['publication_id' => $other->id, 'engagement_count' => 500]);

    $this->actingAs($this->user)->get(route('app.insights.what-works'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('report.posts', 0)->where('report.findings', []));

    $this->actingAs($this->user)->get(route('app.insights.what-works', ['period' => 7]))->assertSessionHasErrors('period');
});
