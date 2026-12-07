<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Http\Requests\App\Carousel\StoreCarouselTemplateRequest;
use App\Http\Requests\App\Carousel\UpdateCarouselTemplateRequest;
use App\Models\CarouselTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CarouselTemplateController extends Controller
{
    public function store(StoreCarouselTemplateRequest $request): RedirectResponse
    {
        $request->user()->currentWorkspace->carouselTemplates()->create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
        ]);

        return back()->with('flash.success', __('carousels.flash.template_saved'));
    }

    public function update(UpdateCarouselTemplateRequest $request, CarouselTemplate $carouselTemplate): RedirectResponse
    {
        $carouselTemplate->update($request->validated());

        return back()->with('flash.success', __('carousels.flash.template_saved'));
    }

    public function destroy(Request $request, CarouselTemplate $carouselTemplate): RedirectResponse
    {
        $this->authorize('delete', $carouselTemplate);

        $carouselTemplate->delete();

        return back()->with('flash.success', __('carousels.flash.template_deleted'));
    }
}
