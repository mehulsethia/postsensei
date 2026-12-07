<section @class(['slide', 'minimal', 'cover' => $slide['isCover']])>
    <div class="top">
        @include('carousels._author', ['theme' => $theme])
    </div>
    <div class="content">
        <div class="rule"></div>
        <h1 class="heading" style="font-size: {{ $slide['headingSize'] }}px">{!! $slide['heading'] !!}</h1>
        @if (filled($slide['blocks']))
        <div class="body" style="font-size: {{ $slide['bodySize'] }}px">@include('carousels._body', ['blocks' => $slide['blocks']])</div>
        @endif
        @include('carousels._photo', ['slide' => $slide])
    </div>
    <div class="bottom">
        @if ($slide['isCover'] && $theme->showSwipeHint)<span>{{ __('carousels.render.swipe_more') }} →</span>@else<span></span>@endif
        @if ($theme->showPageNumbers)<span>{{ $slide['number'] }} / {{ $slide['total'] }}</span>@endif
    </div>
</section>
