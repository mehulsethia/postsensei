<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Actions\Post\Queue\BuildSharedQueue;
use App\Http\Requests\App\Post\ShowSharedQueueRequest;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Publish > Queue: every channel's upcoming posts and free posting times on one timeline.
 */
class SharedQueueController extends Controller
{
    public function __invoke(ShowSharedQueueRequest $request, BuildSharedQueue $queue): Response
    {
        $user = $request->user();
        $days = (int) $request->validated('days', BuildSharedQueue::MIN_DAYS);

        return Inertia::render('publish/Queue', [
            ...$queue->execute($user->currentWorkspace, $user, (string) $user->timezone, $days, (array) $request->validated('channels', [])),
            'days_shown' => $days,
            'max_days' => BuildSharedQueue::MAX_DAYS,
            'selected_channels' => (array) $request->validated('channels', []),
        ]);
    }
}
