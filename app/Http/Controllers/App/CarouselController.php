<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Actions\Carousel\BuildCarouselsPageProps;
use App\Models\CarouselTemplate;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CarouselController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', CarouselTemplate::class);

        $user = $request->user();

        return Inertia::render('create/Carousels', BuildCarouselsPageProps::execute($user, $user->currentWorkspace));
    }
}
