<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Actions\Home\BuildHomePageProps;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Home: the page the app opens on. The schedule parts load with the page; the analytics parts
 * (this week, winners, best times) are deferred so the page shows at once.
 */
class HomeController extends Controller
{
    public function index(Request $request, BuildHomePageProps $props): Response
    {
        $user = $request->user();
        $workspace = $user->currentWorkspace;
        $timezone = (string) $user->timezone;

        return Inertia::render('home/Index', [
            'attention' => $props->attention($user, $workspace),
            'runway' => $props->runway($workspace, $timezone),
            'upcoming' => $props->upcoming($workspace, $timezone),
            'week' => Inertia::defer(fn (): array => $props->week($workspace, $timezone), 'analytics'),
            'winners' => Inertia::defer(fn (): array => $props->winners($workspace, $timezone), 'analytics'),
            'bestTimes' => Inertia::defer(fn (): array => $props->bestTimes($workspace, $timezone), 'analytics'),
            'canApprove' => $user->can('approvePosts', $workspace),
        ]);
    }
}
