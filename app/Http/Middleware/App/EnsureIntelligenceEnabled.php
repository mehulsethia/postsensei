<?php

declare(strict_types=1);

namespace App\Http\Middleware\App;

use App\Services\Intelligence\IntelligenceClient;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** The Brand Brain routes exist only while the Intelligence service is enabled. */
class EnsureIntelligenceEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(IntelligenceClient::enabled(), Response::HTTP_NOT_FOUND);

        return $next($request);
    }
}
