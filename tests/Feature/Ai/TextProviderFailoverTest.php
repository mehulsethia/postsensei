<?php

declare(strict_types=1);

use App\Ai\Agents\PostContentShortener;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config([
        'ai.default' => 'openai-compatible',
        'ai.providers.openai-compatible.url' => 'https://gateway.test/v1',
        'ai.providers.openai-compatible.key' => 'gateway-key',
        'ai.providers.openai-compatible.models.text.default' => 'free-model',
        'ai.providers.anthropic.key' => 'anthropic-key',
        'ai.providers.anthropic.url' => 'https://anthropic.test/v1',
        'ai.providers.anthropic.models.text.default' => 'paid-model',
    ]);
});

test('an agent uses the default text provider when no failover chain is set', function () {
    config(['ai.text_failover' => []]);

    expect((new PostContentShortener('X', 140))->provider())->toBe(['openai-compatible']);
});

test('an agent tries the configured providers in order', function () {
    config(['ai.text_failover' => ['openai-compatible', 'openai', 'anthropic']]);

    expect((new PostContentShortener('X', 140))->provider())->toBe(['openai-compatible', 'openai', 'anthropic']);
});

test('an agent moves on to the paid provider once the free gateway allowance is spent', function () {
    config(['ai.text_failover' => ['openai-compatible', 'anthropic']]);

    Http::fake([
        'gateway.test/*' => Http::response([
            'error' => ['type' => 'rate_limit_error', 'code' => 'free_limit_reached', 'message' => 'Free allowance used up'],
        ], 429),
        'anthropic.test/*' => Http::response([
            'id' => 'msg_1',
            'type' => 'message',
            'role' => 'assistant',
            'model' => 'paid-model',
            'content' => [['type' => 'text', 'text' => 'Short version.']],
            'stop_reason' => 'end_turn',
            'usage' => ['input_tokens' => 10, 'output_tokens' => 3],
        ]),
    ]);

    $response = (new PostContentShortener('X', 140))->prompt('A long post that needs shortening.');

    expect($response->text)->toBe('Short version.')
        ->and($response->meta->provider)->toBe('anthropic')
        ->and($response->meta->model)->toBe('paid-model');

    Http::assertSent(fn (Request $request): bool => str_starts_with($request->url(), 'https://anthropic.test/')
        && ! array_key_exists('temperature', $request->data()));
});
