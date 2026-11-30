<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Actions\Analytics\BuildWhatWorks;
use App\Http\Requests\App\Insights\ShowWhatWorksRequest;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Insights > What works: which formats, openings, lengths, labels, hashtags and days do best.
 */
class WhatWorksController extends Controller
{
    public function __invoke(ShowWhatWorksRequest $request, BuildWhatWorks $whatWorks): Response
    {
        $user = $request->user();
        $period = (int) $request->validated('period', BuildWhatWorks::DEFAULT_PERIOD);

        return Inertia::render('insights/WhatWorks', [
            'report' => $whatWorks->execute($user->currentWorkspace, (string) $user->timezone, $period),
            'periods' => BuildWhatWorks::PERIODS,
        ]);
    }
}
