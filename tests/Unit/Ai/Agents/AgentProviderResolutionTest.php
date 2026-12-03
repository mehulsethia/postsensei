<?php

declare(strict_types=1);

use App\Ai\Concerns\FailsOverTextProviders;

test('agents never pick a model, and take their providers only from the failover chain config', function (string $agent) {
    expect(method_exists($agent, 'model'))->toBeFalse()
        ->and(in_array(FailsOverTextProviders::class, class_uses_recursive($agent), true))->toBeTrue();
})->with(fn (): array => collect(glob(dirname(__DIR__, 4).'/app/Ai/Agents/*.php'))
    ->map(fn (string $path): string => 'App\\Ai\\Agents\\'.basename($path, '.php'))
    ->all());
