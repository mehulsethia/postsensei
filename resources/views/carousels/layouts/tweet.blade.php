<section @class(['slide', 'tweet', 'cover' => $slide['isCover']])>
    <div class="tweet-post">
        @if ($theme->hasAuthor())
        <header class="tweet-author">
            @include('carousels._avatar', ['theme' => $theme])
            <div class="tweet-names">
                @if (filled($theme->authorName))<div class="name">{{ $theme->authorName }}@include('carousels._verified', ['theme' => $theme])</div>@endif
                @if (filled($theme->authorHandle))<div class="handle">{{ $theme->authorHandle }}</div>@endif
            </div>
        </header>
        @endif
        <div class="tweet-text" style="font-size: {{ $slide['tweetSize'] }}px">
            <p>{!! $slide['heading'] !!}</p>
            @if (filled($slide['blocks']))
            @include('carousels._body', ['blocks' => $slide['blocks']])
            @endif
        </div>
        @include('carousels._photo', ['slide' => $slide])
    </div>
    <div class="bottom">
        @if ($slide['isCover'] && $theme->showSwipeHint)<span>{{ __('carousels.render.swipe_more') }} →</span>@else<span></span>@endif
        @if ($theme->showPageNumbers)<span>{{ $slide['number'] }} / {{ $slide['total'] }}</span>@endif
    </div>
</section>
