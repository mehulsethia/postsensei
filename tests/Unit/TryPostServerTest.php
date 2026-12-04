<?php

declare(strict_types=1);

use App\Mcp\Servers\TryPostServer;
use Laravel\Mcp\Server\Attributes\Icon;

it('exposes the PostSensei mark as the mcp server icon', function () {
    $icons = (new ReflectionClass(TryPostServer::class))->getAttributes(Icon::class);

    expect($icons)->toHaveCount(1);

    $icon = $icons[0]->newInstance();

    expect($icon->src)->toBe('images/postsensei/icon.png')
        ->and($icon->mimeType)->toBe('image/png')
        ->and($icon->theme)->toBeNull();
});

it('ships the mcp server icon', function () {
    $icon = (new ReflectionClass(TryPostServer::class))->getAttributes(Icon::class)[0]->newInstance();

    expect(public_path($icon->src))->toBeFile();
});
