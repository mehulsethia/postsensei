<?php

declare(strict_types=1);

use App\Http\Controllers\DocsController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Uri;

// Registered before every other web route, so the docs host never reaches the app's pages.
Route::domain(Uri::of((string) config('docs.url'))->host())->group(function (): void {
    Route::get('/{page?}', DocsController::class)
        ->where('page', '[a-z0-9-]+(/[a-z0-9-]+)*')
        ->name('docs.show');
});
