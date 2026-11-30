<?php

declare(strict_types=1);

use App\Http\Controllers\App\LocalMediaController;
use Illuminate\Support\Facades\Route;

if (app()->environment(['local', 'testing']) && config('filesystems.default') === 'local') {
    Route::get('/storage/medias/{filename}', LocalMediaController::class)
        ->where('filename', '[A-Za-z0-9][A-Za-z0-9_.-]*')
        ->name('app.media.local-preview');
}

require __DIR__.'/docs.php';
require __DIR__.'/webhook.php';
require __DIR__.'/well-known.php';
require __DIR__.'/auth.php';
require __DIR__.'/app.php';
