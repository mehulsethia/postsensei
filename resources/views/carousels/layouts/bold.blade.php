<section @class(['slide', 'bold', 'cover' => $slide['isCover']])>
    @if ($slide['isCover'])
        @if ($theme->hasAuthor())<div class="kicker">{{ $theme->authorName }}</div>@endif
    @else
        <div class="number">{{ $slide['number'] }}</div>
    @endif
    <h1 class="heading" style="font-size: {{ $slide['headingSize'] }}px">{!! $slide['heading'] !!}</h1>
    @if (filled($slide['blocks']))
    <div class="body" style="font-size: {{ $slide['bodySize'] }}px">@include('carousels._body', ['blocks' => $slide['blocks']])</div>
    @endif
    @include('carousels._photo', ['slide' => $slide])
    <div class="footer">
        @include('carousels._author', ['theme' => $theme])
        @if ($slide['isCover'] && $theme->showSwipeHint)
        <div class="swipe">{{ __('carousels.render.swipe') }} <span>→</span></div>
        @elseif ($theme->showPageNumbers)
        <div class="swipe">{{ $slide['number'] }} / {{ $slide['total'] }}</div>
        @endif
    </div>
    @if ($theme->showPageNumbers)<div class="progress" style="width: {{ $slide['progress'] }}%"></div>@endif
</section>
