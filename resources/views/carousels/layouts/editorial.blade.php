<section @class(['slide', 'editorial', 'cover' => $slide['isCover']])>
    <div class="masthead">
        <span>{{ $theme->authorName }}</span>
        @if ($theme->showPageNumbers)<span>{{ str_pad((string) $slide['number'], 2, '0', STR_PAD_LEFT) }} / {{ str_pad((string) $slide['total'], 2, '0', STR_PAD_LEFT) }}</span>@endif
    </div>
    @if (! $slide['isCover'])
    <div class="index">{{ str_pad((string) ($slide['number'] - 1), 2, '0', STR_PAD_LEFT) }}</div>
    @endif
    <h1 class="heading" style="font-size: {{ $slide['headingSize'] }}px">{!! $slide['heading'] !!}</h1>
    @if (filled($slide['blocks']))
    <div class="body" style="font-size: {{ $slide['bodySize'] }}px">@include('carousels._body', ['blocks' => $slide['blocks']])</div>
    @endif
    @include('carousels._photo', ['slide' => $slide])
    <div class="colophon">
        @include('carousels._author', ['theme' => $theme])
        @if ($slide['isCover'] && $theme->showSwipeHint)<span>{{ __('carousels.render.swipe') }} →</span>@endif
    </div>
</section>
