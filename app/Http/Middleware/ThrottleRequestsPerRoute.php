<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;

/**
 * The `throttle:<max>,<minutes>` middleware, counted per route. Laravel keys a plain throttle
 * by the user (or the IP for guests) alone, so every route with one shares a single counter:
 * a few tour and prompt requests used up the six password changes a minute allows. Named
 * limiters (`throttle:mcp-oauth`) build their own keys and are unaffected.
 */
class ThrottleRequestsPerRoute extends ThrottleRequests
{
    /**
     * @param  Request  $request
     */
    protected function resolveRequestSignature($request): string
    {
        return sha1(parent::resolveRequestSignature($request).'|'.$this->routeIdentity($request));
    }

    /**
     * @param  Request  $request
     */
    private function routeIdentity($request): string
    {
        $route = $request->route();

        if ($route === null) {
            return '';
        }

        if (filled($route->getName())) {
            return (string) $route->getName();
        }

        return implode(',', $route->methods()).' '.$route->uri();
    }
}
